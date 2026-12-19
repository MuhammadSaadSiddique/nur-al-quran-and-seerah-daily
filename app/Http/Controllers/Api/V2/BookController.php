<?php

namespace App\Http\Controllers\Api\V2;

use App\Exceptions\BookCircleException;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookNote;
use App\Services\BookCircleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookController extends Controller
{
    public function store(Request $request, BookCircleService $books): JsonResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:180',
            'author' => 'nullable|string|max:500',
            'authors' => 'nullable|array|max:12',
            'authors.*' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:2000',
            'total_pages' => 'required|integer|min:1|max:20000',
            'source_url' => 'required|string|max:2000',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ] + app(\App\Services\BookCopyrightGuard::class)->rules());

        return $this->attempt(function () use ($request, $books, $data) {
            $book = $books->addByReader($request->user(), $data, $request->file('cover'));

            return $books->presentBook($book, $request->user(), false);
        });
    }

    public function index(BookCircleService $books): JsonResponse
    {
        $items = $books->catalog()->map(fn (Book $book) => [
            'id' => (int) $book->id,
            'title' => $book->title,
            'author' => $book->authorLabel(),
            'authors' => $book->authorNames(),
            'cover_url' => $book->coverUrl(),
            'description' => $book->description,
            'total_pages' => (int) $book->total_pages,
            'source_kind' => $book->source_kind,
            'open_outside' => ! $book->opensInApp(),
            'reading' => (int) $book->reading_count,
            'awaiting_review' => (int) $book->awaiting_count,
            'finished' => (int) $book->finished_count,
        ])->values();

        return $this->ok(['books' => $items]);
    }

    public function completed(Request $request, BookCircleService $books): JsonResponse
    {
        return $this->ok(['books' => $books->completedFor($request->user())->values()]);
    }

    public function show(Request $request, Book $book, BookCircleService $books): JsonResponse
    {
        return $this->attempt(function () use ($request, $book, $books) {
            $this->visible($book);

            return $books->presentBook($book, $request->user() ?: $request->user('sanctum'));
        });
    }

    public function join(Request $request, Book $book, BookCircleService $books): JsonResponse
    {
        $data = $request->validate(['pages_per_day' => 'required|integer|min:1|max:500']);

        return $this->attempt(function () use ($request, $book, $books, $data) {
            $membership = $books->join($request->user(), $book, (int) $data['pages_per_day']);

            return $books->presentMembership($membership, $book);
        });
    }

    public function goal(Request $request, Book $book, BookCircleService $books): JsonResponse
    {
        $data = $request->validate(['pages_per_day' => 'required|integer|min:1|max:500']);

        return $this->attempt(function () use ($request, $book, $books, $data) {
            $membership = $books->updateGoal($request->user(), $book, (int) $data['pages_per_day']);

            return $books->presentMembership($membership, $book);
        });
    }

    public function alreadyRead(Request $request, Book $book, BookCircleService $books): JsonResponse
    {
        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'body' => 'required|string|min:20|max:2000',
        ]);

        return $this->attempt(function () use ($request, $book, $books, $data) {
            $membership = $books->alreadyRead($request->user(), $book, (int) $data['rating'], $data['body']);

            return $books->presentMembership($membership, $book);
        });
    }

    public function leave(Request $request, Book $book, BookCircleService $books): JsonResponse
    {
        return $this->attempt(function () use ($request, $book, $books) {
            $books->leave($request->user(), $book);

            return ['left' => true];
        });
    }

    public function progress(Request $request, Book $book, BookCircleService $books): JsonResponse
    {
        $data = $request->validate(['page' => 'required|integer|min:1']);

        return $this->attempt(function () use ($request, $book, $books, $data) {
            $membership = $books->recordPage($request->user(), $book, (int) $data['page']);

            return $books->presentMembership($membership, $book);
        });
    }

    public function bookmark(Request $request, Book $book, BookCircleService $books): JsonResponse
    {
        $data = $request->validate([
            'page' => 'required|integer|min:1',
            'label' => 'nullable|string|max:80',
        ]);

        return $this->attempt(function () use ($request, $book, $books, $data) {
            $membership = $books->bookmark($request->user(), $book, (int) $data['page'], $data['label'] ?? null);

            return $books->presentMembership($membership, $book);
        });
    }

    public function review(Request $request, Book $book, BookCircleService $books): JsonResponse
    {
        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'body' => 'required|string|min:20|max:2000',
        ]);

        return $this->attempt(function () use ($request, $book, $books, $data) {
            $membership = $books->review($request->user(), $book, (int) $data['rating'], $data['body']);

            return $books->presentMembership($membership, $book);
        });
    }

    public function notes(Request $request, Book $book, BookCircleService $books): JsonResponse
    {
        return $this->attempt(function () use ($request, $book, $books) {
            $page = $request->query('page');

            return ['notes' => $books->notesFor($request->user(), $book, $page !== null ? (int) $page : null)];
        });
    }

    public function storeNote(Request $request, Book $book, BookCircleService $books): JsonResponse
    {
        $request->validate([
            'body' => 'required|string|max:1000',
            'page' => 'nullable|integer|min:1',
            'word' => 'nullable|string|max:80',
            'visibility' => 'nullable|in:private,shared',
            'kind' => 'nullable|in:note,help',
            'parent_id' => 'nullable|integer',
        ]);

        return $this->attempt(function () use ($request, $book, $books) {
            $note = $books->addNote($request->user(), $book, $request->only(['page', 'word', 'body', 'visibility', 'kind', 'parent_id']));

            return ['id' => (int) $note->id];
        });
    }

    public function reportNote(Request $request, Book $book, BookNote $note, BookCircleService $books): JsonResponse
    {
        return $this->attempt(function () use ($request, $book, $note, $books) {
            $books->reportNote($request->user(), $book, $note);

            return ['reported' => true];
        });
    }

    public function reportUrl(Request $request, Book $book, BookCircleService $books): JsonResponse
    {
        $data = $request->validate([
            'suggested_url' => 'nullable|string|max:2000',
        ]);

        return $this->attempt(function () use ($request, $book, $books, $data) {
            $report = $books->reportUrl($request->user(), $book, $data['suggested_url'] ?? null);

            return ['id' => (int) $report->id];
        });
    }

    public function file(Request $request, Book $book, BookCircleService $books): StreamedResponse
    {
        return $books->stream($request->user(), $book);
    }

    private function visible(Book $book): void
    {
        if (! $book->is_active) {
            throw new BookCircleException('This book is not available.', 404);
        }
    }

    private function attempt(callable $action): JsonResponse
    {
        try {
            return $this->ok($action());
        } catch (BookCircleException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'data' => $e->existing ? ['book_id' => (int) $e->existing->id] : null,
            ], $e->status);
        }
    }

    private function ok(mixed $data): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }
}
