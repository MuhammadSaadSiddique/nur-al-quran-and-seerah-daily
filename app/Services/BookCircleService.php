<?php

namespace App\Services;

use App\Exceptions\BookCircleException;
use App\Models\Book;
use App\Models\BookBookmark;
use App\Models\BookMembership;
use App\Models\BookNote;
use App\Models\BookReadingDay;
use App\Models\BookReview;
use App\Models\BookUrlReport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookCircleService
{
    public function __construct(private BookCopyrightGuard $copyright) {}

    public function catalog(): Collection
    {
        return Book::query()
            ->where('is_active', true)
            ->withCount([
                'memberships as reading_count' => fn ($query) => $query->where('status', BookMembership::STATUS_READING),
                'memberships as awaiting_count' => fn ($query) => $query->where('status', BookMembership::STATUS_AWAITING_REVIEW),
                'memberships as finished_count' => fn ($query) => $query->where('status', BookMembership::STATUS_COMPLETED),
            ])
            ->orderBy('title')
            ->get();
    }

    public function classify(string $url): string
    {
        $url = $this->canonicalUrl($url);
        $host = $this->hostOf($url);
        $path = strtolower((string) (parse_url($url, PHP_URL_PATH) ?? ''));
        $isPdf = str_ends_with($path, '.pdf');

        return $isPdf && $this->hostAllowed($host) ? Book::KIND_PDF : Book::KIND_WEB;
    }

    public function addByReader(User $user, array $attributes, ?UploadedFile $cover = null): Book
    {
        $url = $this->canonicalUrl((string) $attributes['source_url']);
        $title = trim((string) $attributes['title']);
        $existing = Book::query()
            ->where(function ($query) use ($url, $title) {
                $query->where('source_url', $url)
                    ->orWhereRaw('lower(title) = ?', [mb_strtolower($title)]);
            })
            ->first();

        if ($existing) {
            if (! $existing->is_active) {
                throw new BookCircleException('This book is already known. An admin handles it when the link is not available.');
            }

            throw new BookCircleException('This book is already in the catalog.', 409, $existing);
        }

        return $this->saveBook([
            'title' => $title,
            'authors' => $attributes['authors'] ?? null,
            'author' => $attributes['author'] ?? null,
            'description' => $attributes['description'] ?? null,
            'total_pages' => $attributes['total_pages'],
            'published_year' => $attributes['published_year'] ?? null,
            'rights_basis' => $attributes['rights_basis'] ?? null,
            'rights_note' => $attributes['rights_note'] ?? null,
            'source_url' => $url,
            'is_active' => true,
            'added_by_user_id' => $user->id,
        ], null, $cover);
    }

    public function saveBook(array $attributes, ?Book $book = null, ?UploadedFile $cover = null): Book
    {
        $url = $this->canonicalUrl((string) ($attributes['source_url'] ?? ''));
        $kind = $this->classify($url);
        $this->copyright->assertAllowed($attributes + [
            'title' => $attributes['title'] ?? $book?->title,
            'author' => $attributes['author'] ?? $book?->author,
            'authors' => $attributes['authors'] ?? $book?->authorNames() ?? [],
            'description' => $attributes['description'] ?? $book?->description,
        ], $url, $kind);
        $book ??= new Book;
        $book->fill([
            'title' => trim((string) $attributes['title']),
            'description' => trim((string) ($attributes['description'] ?? '')) ?: null,
            'total_pages' => (int) $attributes['total_pages'],
            'published_year' => (int) $attributes['published_year'],
            'rights_basis' => (string) $attributes['rights_basis'],
            'rights_note' => trim((string) ($attributes['rights_note'] ?? '')) ?: null,
            'source_url' => $url,
            'source_kind' => $kind,
            'is_active' => (bool) ($attributes['is_active'] ?? true),
        ]);
        $this->applyAuthors($book, $attributes);
        if (array_key_exists('added_by_user_id', $attributes)) {
            $book->added_by_user_id = $attributes['added_by_user_id'];
        }
        $book->save();
        if ($cover) {
            $this->storeCover($book, $cover);
        }
        $this->syncPageCount($book);

        return $book;
    }

    public function membership(User $user, Book $book): ?BookMembership
    {
        return BookMembership::query()
            ->where('book_id', $book->id)
            ->where('user_id', $user->id)
            ->first();
    }

    public function join(User $user, Book $book, int $pagesPerDay): BookMembership
    {
        $this->assertActive($book);
        if ($pagesPerDay < 1 || $pagesPerDay > 500) {
            throw new BookCircleException('Choose between 1 and 500 pages a day.');
        }
        if ($this->membership($user, $book)) {
            throw new BookCircleException('You already joined this book.');
        }

        return BookMembership::query()->create([
            'book_id' => $book->id,
            'user_id' => $user->id,
            'pages_per_day' => $pagesPerDay,
            'current_page' => 0,
            'furthest_page' => 0,
            'status' => BookMembership::STATUS_READING,
            'completion_source' => BookMembership::SOURCE_READ_HERE,
        ]);
    }

    public function updateGoal(User $user, Book $book, int $pagesPerDay): BookMembership
    {
        $membership = $this->requireReadingMember($user, $book);
        if ($membership->wasAlreadyRead() || $membership->isFinished()) {
            throw new BookCircleException('This book is already finished.');
        }
        if ($pagesPerDay < 1 || $pagesPerDay > 500) {
            throw new BookCircleException('Choose between 1 and 500 pages a day.');
        }
        $membership->pages_per_day = $pagesPerDay;
        $membership->save();

        return $membership;
    }

    public function alreadyRead(User $user, Book $book, int $rating, string $body): BookMembership
    {
        $this->assertActive($book);
        if ($this->membership($user, $book)) {
            throw new BookCircleException('You already joined this book. Finish it by reaching the last page, then review it.');
        }
        $this->assertReview($rating, $body);

        return DB::transaction(function () use ($user, $book, $rating, $body) {
            $membership = BookMembership::query()->create([
                'book_id' => $book->id,
                'user_id' => $user->id,
                'pages_per_day' => null,
                'current_page' => $book->total_pages,
                'furthest_page' => $book->total_pages,
                'status' => BookMembership::STATUS_COMPLETED,
                'completion_source' => BookMembership::SOURCE_ALREADY_READ,
                'completed_at' => now(),
            ]);
            $this->storeReview($user, $book, $rating, $body);

            return $membership;
        });
    }

    public function leave(User $user, Book $book): void
    {
        $membership = $this->requireMember($user, $book);
        if ($membership->isFinished()) {
            throw new BookCircleException('A finished book stays on your profile.');
        }
        $membership->delete();
    }

    public function recordPage(User $user, Book $book, int $page): BookMembership
    {
        $membership = $this->requireMember($user, $book);
        $this->assertPage($book, $page);

        return DB::transaction(function () use ($membership, $book, $page) {
            $locked = BookMembership::query()->whereKey($membership->id)->lockForUpdate()->first();
            $locked->current_page = $page;
            $locked->last_read_at = now();

            $countsToday = $locked->completion_source === BookMembership::SOURCE_READ_HERE
                && $locked->status !== BookMembership::STATUS_COMPLETED;

            if ($countsToday && $page > $locked->furthest_page) {
                $delta = $page - $locked->furthest_page;
                $locked->furthest_page = $page;
                $this->addDailyPages($locked, $delta);
            }

            if ($countsToday && $locked->furthest_page >= $book->total_pages && $locked->status === BookMembership::STATUS_READING) {
                $locked->status = BookMembership::STATUS_AWAITING_REVIEW;
            }

            $locked->save();

            return $locked;
        });
    }

    public function bookmark(User $user, Book $book, int $page, ?string $label = null): BookMembership
    {
        $membership = $this->recordPage($user, $book, $page);
        BookBookmark::query()->create([
            'book_membership_id' => $membership->id,
            'page' => $page,
            'label' => $label !== null && trim($label) !== '' ? trim($label) : null,
        ]);

        return $membership->fresh();
    }

    public function review(User $user, Book $book, int $rating, string $body): BookMembership
    {
        $membership = $this->requireMember($user, $book);
        $this->assertReview($rating, $body);

        if (! $membership->isFinished() && $membership->furthest_page < $book->total_pages) {
            throw new BookCircleException('Finish the last page before reviewing.');
        }

        return DB::transaction(function () use ($user, $book, $membership, $rating, $body) {
            $this->storeReview($user, $book, $rating, $body);
            if (! $membership->isFinished()) {
                $membership->status = BookMembership::STATUS_COMPLETED;
                $membership->completed_at = now();
                $membership->current_page = max($membership->current_page, $book->total_pages);
                $membership->furthest_page = $book->total_pages;
                $membership->save();
            }

            return $membership->fresh();
        });
    }

    public function addNote(User $user, Book $book, array $input): BookNote
    {
        $this->requireMember($user, $book);
        $body = trim((string) ($input['body'] ?? ''));
        if ($body === '' || mb_strlen($body) > 1000) {
            throw new BookCircleException('Write a note of up to 1000 characters.');
        }

        $parentId = isset($input['parent_id']) ? (int) $input['parent_id'] : 0;
        if ($parentId > 0) {
            $parent = BookNote::query()->where('book_id', $book->id)->whereKey($parentId)->first();
            if (! $parent || $parent->kind !== BookNote::KIND_HELP || $parent->isHidden()) {
                throw new BookCircleException('That help note is not available.');
            }

            return BookNote::query()->create([
                'book_id' => $book->id,
                'user_id' => $user->id,
                'page' => $parent->page,
                'word' => null,
                'body' => $body,
                'visibility' => BookNote::VISIBILITY_SHARED,
                'kind' => BookNote::KIND_HELP,
                'parent_id' => $parent->id,
            ]);
        }

        $page = (int) ($input['page'] ?? 0);
        $this->assertPage($book, $page);
        $kind = ($input['kind'] ?? BookNote::KIND_NOTE) === BookNote::KIND_HELP
            ? BookNote::KIND_HELP
            : BookNote::KIND_NOTE;
        $visibility = ($input['visibility'] ?? BookNote::VISIBILITY_PRIVATE) === BookNote::VISIBILITY_SHARED
            ? BookNote::VISIBILITY_SHARED
            : BookNote::VISIBILITY_PRIVATE;
        if ($kind === BookNote::KIND_HELP) {
            $visibility = BookNote::VISIBILITY_SHARED;
        }
        $word = trim((string) ($input['word'] ?? ''));

        return BookNote::query()->create([
            'book_id' => $book->id,
            'user_id' => $user->id,
            'page' => $page,
            'word' => $word !== '' ? mb_substr($word, 0, 80) : null,
            'body' => $body,
            'visibility' => $visibility,
            'kind' => $kind,
        ]);
    }

    public function reportNote(User $user, Book $book, BookNote $note): void
    {
        $this->requireMember($user, $book);
        if ((int) $note->book_id !== (int) $book->id) {
            throw new BookCircleException('That note is not on this book.', 404);
        }
        if ($note->reported_at === null) {
            $note->reported_at = now();
            $note->save();
        }
    }

    public function hideNote(BookNote $note): void
    {
        $note->hidden_at = now();
        $note->save();
    }

    public function reportUrl(User $user, Book $book, ?string $suggestedUrl): BookUrlReport
    {
        $this->assertActive($book);
        $suggested = trim((string) $suggestedUrl);
        if ($suggested !== '') {
            $this->hostOf($suggested);
        }

        return BookUrlReport::query()->create([
            'book_id' => $book->id,
            'user_id' => $user->id,
            'suggested_url' => $suggested !== '' ? $suggested : null,
            'status' => BookUrlReport::STATUS_PENDING,
        ]);
    }

    public function acceptReport(BookUrlReport $report, ?string $replacementUrl = null): Book
    {
        $url = trim((string) ($replacementUrl ?: $report->suggested_url));
        if ($url === '') {
            throw new BookCircleException('Enter a replacement link for this book.');
        }
        $url = $this->canonicalUrl($url);
        $book = $report->book;
        $kind = $this->classify($url);
        $this->copyright->assertAllowed([
            'title' => $book->title,
            'author' => $book->author,
            'authors' => $book->authorNames(),
            'description' => $book->description,
            'published_year' => $book->published_year,
            'rights_basis' => $book->rights_basis,
            'rights_note' => $book->rights_note,
        ], $url, $kind);
        $book->source_url = $url;
        $book->source_kind = $kind;
        $book->save();
        $report->status = BookUrlReport::STATUS_ACCEPTED;
        $report->save();

        return $book;
    }

    public function dismissReport(BookUrlReport $report): void
    {
        $report->status = BookUrlReport::STATUS_DISMISSED;
        $report->save();
    }

    public function notesFor(User $user, Book $book, ?int $page = null): array
    {
        $this->requireMember($user, $book);
        $query = BookNote::query()
            ->with('user')
            ->where('book_id', $book->id)
            ->whereNull('hidden_at')
            ->where(function ($inner) use ($user) {
                $inner->where('visibility', BookNote::VISIBILITY_SHARED)
                    ->orWhere('user_id', $user->id);
            })
            ->orderBy('id');

        if ($page !== null) {
            $this->assertPage($book, $page);
            $query->where('page', $page);
        }

        return $this->threadNotes($query->get(), $user);
    }

    public function summary(Book $book): array
    {
        $counts = BookMembership::query()
            ->where('book_id', $book->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $reading = (int) ($counts[BookMembership::STATUS_READING] ?? 0);
        $waiting = (int) ($counts[BookMembership::STATUS_AWAITING_REVIEW] ?? 0);
        $finished = (int) ($counts[BookMembership::STATUS_COMPLETED] ?? 0);
        $joined = $reading + $waiting + $finished;

        return [
            'reading' => $reading,
            'awaiting_review' => $waiting,
            'finished' => $finished,
            'joined' => $joined,
            'completion_ratio' => $joined > 0 ? round($finished / $joined, 4) : 0,
        ];
    }

    public function board(Book $book): array
    {
        $today = today()->toDateString();
        $memberships = BookMembership::query()
            ->with(['user', 'readingDays' => fn ($query) => $query->where('read_on', $today)])
            ->withCount([
                'readingDays as days_goal_met' => fn ($query) => $query
                    ->where('pages_goal', '>', 0)
                    ->whereColumn('pages_advanced', '>=', 'pages_goal'),
            ])
            ->where('book_id', $book->id)
            ->orderByDesc('furthest_page')
            ->orderBy('id')
            ->get();

        return $memberships->map(fn (BookMembership $membership) => $this->presentMember($membership, $book))->values()->all();
    }

    public function presentBook(Book $book, ?User $user, bool $withBoard = true): array
    {
        $membership = $user ? $this->membership($user, $book) : null;

        return [
            'id' => (int) $book->id,
            'title' => $book->title,
            'author' => $book->authorLabel(),
            'authors' => $book->authorNames(),
            'cover_url' => $book->coverUrl(),
            'description' => $book->description,
            'total_pages' => (int) $book->total_pages,
            'source_url' => $membership ? $book->source_url : null,
            'source_kind' => $book->source_kind,
            'open_outside' => ! $book->opensInApp(),
            'summary' => $this->summary($book),
            'membership' => $membership ? $this->presentMembership($membership, $book) : null,
            'board' => $withBoard ? $this->board($book) : [],
        ];
    }

    public function presentMembership(BookMembership $membership, Book $book): array
    {
        $membership->loadMissing([
            'readingDays' => fn ($query) => $query->where('read_on', today()->toDateString()),
        ]);
        if (! isset($membership->days_goal_met)) {
            $membership->loadCount([
                'readingDays as days_goal_met' => fn ($query) => $query
                    ->where('pages_goal', '>', 0)
                    ->whereColumn('pages_advanced', '>=', 'pages_goal'),
            ]);
        }

        return $this->presentMember($membership, $book);
    }

    public function completedFor(User $user): Collection
    {
        $memberships = BookMembership::query()
            ->with('book')
            ->where('user_id', $user->id)
            ->where('status', BookMembership::STATUS_COMPLETED)
            ->orderByDesc('completed_at')
            ->get();

        $reviews = BookReview::query()
            ->where('user_id', $user->id)
            ->whereIn('book_id', $memberships->pluck('book_id'))
            ->get()
            ->keyBy('book_id');

        return $memberships->map(function (BookMembership $membership) use ($reviews) {
            $review = $reviews->get($membership->book_id);

            return [
                'book_id' => (int) $membership->book_id,
                'title' => $membership->book?->title,
                'author' => $membership->book?->author,
                'completed_at' => optional($membership->completed_at)->toDateString(),
                'completion_source' => $membership->completion_source,
                'rating' => $review ? (int) $review->rating : null,
                'review' => $review?->body,
            ];
        });
    }

    public function stream(User $user, Book $book): StreamedResponse
    {
        $this->assertActive($book);
        $this->requireMember($user, $book);
        if (! $book->opensInApp()) {
            throw new BookCircleException('This book opens on its website.', 404);
        }
        $this->hostOf($book->source_url);
        if (! $this->hostAllowed($this->hostOf($book->source_url))) {
            throw new BookCircleException('This book opens on its website.', 404);
        }

        $remote = $this->fetchPdf($book->source_url);

        return response()->stream(function () use ($remote) {
            $body = $remote->toPsrResponse()->getBody();
            while (! $body->eof()) {
                echo $body->read(8192);
                if (function_exists('flush')) {
                    flush();
                }
            }
        }, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="book.pdf"',
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function pagesToday(BookMembership $membership): int
    {
        $day = $membership->relationLoaded('readingDays')
            ? $membership->readingDays->first()
            : $membership->readingDays()->where('read_on', today()->toDateString())->first();

        return (int) ($day->pages_advanced ?? 0);
    }

    private function presentMember(BookMembership $membership, Book $book): array
    {
        $total = max(1, (int) $book->total_pages);
        $user = $membership->user;

        return [
            'user_id' => (int) $membership->user_id,
            'name' => $user?->publicLabel() ?? 'Reader',
            'is_child' => (bool) $user?->isChild(),
            'status' => $membership->status,
            'completion_source' => $membership->completion_source,
            'current_page' => (int) $membership->current_page,
            'furthest_page' => (int) $membership->furthest_page,
            'total_pages' => (int) $book->total_pages,
            'percent' => (int) min(100, round(((int) $membership->furthest_page / $total) * 100)),
            'pages_per_day' => $membership->pages_per_day ? (int) $membership->pages_per_day : null,
            'pages_today' => $membership->wasAlreadyRead() ? 0 : $this->pagesToday($membership),
            'days_goal_met' => (int) ($membership->days_goal_met ?? 0),
        ];
    }

    private function threadNotes(Collection $notes, User $viewer): array
    {
        $byParent = $notes->groupBy(fn (BookNote $note) => (int) ($note->parent_id ?? 0));

        return $notes
            ->filter(fn (BookNote $note) => $note->parent_id === null)
            ->map(fn (BookNote $note) => $this->presentNote($note, $byParent, $viewer))
            ->values()
            ->all();
    }

    private function presentNote(BookNote $note, Collection $byParent, User $viewer): array
    {
        $replies = ($byParent->get((int) $note->id) ?? collect())
            ->map(fn (BookNote $reply) => $this->presentNote($reply, $byParent, $viewer))
            ->values()
            ->all();

        return [
            'id' => (int) $note->id,
            'page' => (int) $note->page,
            'word' => $note->word,
            'body' => $note->body,
            'visibility' => $note->visibility,
            'kind' => $note->kind,
            'mine' => (int) $note->user_id === (int) $viewer->id,
            'name' => $note->user?->publicLabel() ?? 'Reader',
            'replies' => $replies,
        ];
    }

    private function addDailyPages(BookMembership $membership, int $delta): void
    {
        if ($delta < 1) {
            return;
        }

        $day = BookReadingDay::query()->firstOrCreate(
            [
                'book_membership_id' => $membership->id,
                'read_on' => today()->toDateString(),
            ],
            [
                'pages_advanced' => 0,
                'pages_goal' => (int) ($membership->pages_per_day ?? 0),
            ]
        );
        $day->pages_advanced += $delta;
        $day->save();
    }

    private function storeReview(User $user, Book $book, int $rating, string $body): BookReview
    {
        return BookReview::query()->updateOrCreate(
            ['book_id' => $book->id, 'user_id' => $user->id],
            ['rating' => $rating, 'body' => trim($body)]
        );
    }

    private function syncPageCount(Book $book): void
    {
        BookMembership::query()
            ->where('book_id', $book->id)
            ->where('completion_source', BookMembership::SOURCE_ALREADY_READ)
            ->update([
                'current_page' => $book->total_pages,
                'furthest_page' => $book->total_pages,
            ]);

        BookMembership::query()
            ->where('book_id', $book->id)
            ->where('completion_source', BookMembership::SOURCE_READ_HERE)
            ->where('status', '!=', BookMembership::STATUS_COMPLETED)
            ->where('furthest_page', '>=', $book->total_pages)
            ->update(['status' => BookMembership::STATUS_AWAITING_REVIEW]);

        BookMembership::query()
            ->where('book_id', $book->id)
            ->where('completion_source', BookMembership::SOURCE_READ_HERE)
            ->where('status', BookMembership::STATUS_AWAITING_REVIEW)
            ->where('furthest_page', '<', $book->total_pages)
            ->update(['status' => BookMembership::STATUS_READING]);
    }

    private function assertActive(Book $book): void
    {
        if (! $book->is_active) {
            throw new BookCircleException('This book is not available.', 404);
        }
    }

    private function assertPage(Book $book, int $page): void
    {
        if ($page < 1 || $page > (int) $book->total_pages) {
            throw new BookCircleException('That page is outside this book.');
        }
    }

    private function assertReview(int $rating, string $body): void
    {
        $text = trim($body);
        if ($rating < 1 || $rating > 5 || mb_strlen($text) < 20 || mb_strlen($text) > 2000) {
            throw new BookCircleException('Add a rating from 1 to 5 and a review of at least 20 characters.');
        }
    }

    private function requireMember(User $user, Book $book): BookMembership
    {
        $this->assertActive($book);
        $membership = $this->membership($user, $book);
        if (! $membership) {
            throw new BookCircleException('Join this book before using it.', 403);
        }

        return $membership;
    }

    private function requireReadingMember(User $user, Book $book): BookMembership
    {
        return $this->requireMember($user, $book);
    }

    private function canonicalUrl(string $url): string
    {
        $host = $this->hostOf($url);
        $parts = parse_url(trim($url));
        $path = (string) ($parts['path'] ?? '');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }
        $query = isset($parts['query']) && $parts['query'] !== '' ? '?'.$parts['query'] : '';

        return 'https://'.$host.$path.$query;
    }

    private function fetchPdf(string $url): \Illuminate\Http\Client\Response
    {
        $remote = null;

        for ($hop = 0; $hop < 5; $hop++) {
            $remote = Http::withOptions([
                'allow_redirects' => false,
                'stream' => true,
                'timeout' => 60,
                'connect_timeout' => 15,
            ])->withHeaders([
                'Accept' => 'application/pdf,*/*',
                'User-Agent' => 'EternalEchoBookReader',
            ])->get($url);

            if (! in_array($remote->status(), [301, 302, 303, 307, 308], true)) {
                break;
            }

            $location = trim((string) $remote->header('Location'));
            $remote->toPsrResponse()->getBody()->close();
            if ($hop === 4 || $location === '') {
                throw new BookCircleException('The book file could not be opened. Report the link so an admin can replace it.', 502);
            }
            $url = $this->nextPdfUrl($url, $location);
        }

        if ($remote === null || ! $remote->successful()) {
            throw new BookCircleException('The book file could not be opened. Report the link so an admin can replace it.', 502);
        }

        $type = strtolower((string) $remote->header('Content-Type'));
        if ($type !== '' && ! str_contains($type, 'pdf') && ! str_contains($type, 'octet-stream')) {
            $remote->toPsrResponse()->getBody()->close();
            throw new BookCircleException('The book file could not be opened. Report the link so an admin can replace it.', 502);
        }

        return $remote;
    }

    private function nextPdfUrl(string $current, string $location): string
    {
        if (str_starts_with($location, '//')) {
            $location = 'https:'.$location;
        } elseif (! preg_match('#^https://#i', $location)) {
            $base = parse_url($current);
            $origin = 'https://'.strtolower((string) ($base['host'] ?? ''));
            if (str_starts_with($location, '/')) {
                $location = $origin.$location;
            } else {
                $directory = rtrim(str_replace('\\', '/', dirname((string) ($base['path'] ?? '/'))), '/');
                $location = $origin.$directory.'/'.$location;
            }
        }

        if (! $this->hostAllowed($this->hostOf($location))) {
            throw new BookCircleException('The book file could not be opened. Report the link so an admin can replace it.', 502);
        }

        return $location;
    }

    private function applyAuthors(Book $book, array $attributes): void
    {
        if (! array_key_exists('authors', $attributes) && ! array_key_exists('author', $attributes)) {
            return;
        }

        $names = $this->authorList($attributes);
        $book->authors = $names;
        $label = implode(', ', $names);
        $book->author = $label === '' ? null : mb_substr($label, 0, 255);
    }

    private function authorList(array $attributes): array
    {
        $raw = $attributes['authors'] ?? null;
        if (! is_array($raw) || $raw === []) {
            $single = trim((string) ($attributes['author'] ?? ''));
            $raw = $single === '' ? [] : preg_split('/\s*,\s*/', $single);
        }

        $names = [];
        foreach ($raw as $name) {
            $name = trim((string) $name);
            if ($name === '') {
                continue;
            }
            $key = mb_strtolower($name);
            if (! isset($names[$key])) {
                $names[$key] = mb_substr($name, 0, 120);
            }
        }

        return array_values($names);
    }

    private function storeCover(Book $book, UploadedFile $cover): void
    {
        if ($book->cover_path) {
            Storage::disk('public')->delete($book->cover_path);
        }

        $extension = $cover->guessExtension() ?: 'jpg';
        $book->cover_path = $cover->storeAs('book-covers', $book->id.'.'.$extension, 'public');
        $book->save();
    }

    private function hostOf(string $url): string
    {
        $parts = parse_url(trim($url));
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($scheme !== 'https' || $host === '') {
            throw new BookCircleException('The book link must be an https address.');
        }

        return $host;
    }

    private function hostAllowed(string $host): bool
    {
        foreach (config('books.pdf_hosts', []) as $allowed) {
            $allowed = strtolower((string) $allowed);
            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                return true;
            }
        }

        return false;
    }
}
