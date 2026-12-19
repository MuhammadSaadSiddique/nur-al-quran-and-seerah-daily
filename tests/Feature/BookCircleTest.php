<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookMembership;
use App\Models\BookReadingDay;
use App\Models\BookUrlReport;
use App\Models\Circle;
use App\Models\User;
use App\Services\BookCircleService;
use App\Services\CircleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookCircleTest extends TestCase
{
    use RefreshDatabase;

    public function test_progress_review_and_circle_completion(): void
    {
        $reader = User::factory()->create(['display_name' => 'ReaderAmina']);
        $book = $this->book();

        $this->actingAs($reader)->post(route('books.join', $book), ['pages_per_day' => 10])
            ->assertRedirect();

        $this->actingAs($reader)->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('Leave')
            ->assertSee('Update goal');

        $this->actingAs($reader, 'sanctum')
            ->postJson('/api/v2/books/'.$book->id.'/progress', ['page' => 4])
            ->assertOk()
            ->assertJsonPath('data.furthest_page', 4)
            ->assertJsonPath('data.pages_today', 4);

        $this->actingAs($reader, 'sanctum')
            ->postJson('/api/v2/books/'.$book->id.'/progress', ['page' => 2])
            ->assertOk()
            ->assertJsonPath('data.furthest_page', 4)
            ->assertJsonPath('data.current_page', 2)
            ->assertJsonPath('data.pages_today', 4);

        $this->actingAs($reader, 'sanctum')
            ->postJson('/api/v2/books/'.$book->id.'/bookmarks', ['page' => 8, 'label' => 'sabr'])
            ->assertOk()
            ->assertJsonPath('data.furthest_page', 8)
            ->assertJsonPath('data.pages_today', 8);

        $this->actingAs($reader, 'sanctum')
            ->postJson('/api/v2/books/'.$book->id.'/progress', ['page' => 20])
            ->assertOk()
            ->assertJsonPath('data.status', BookMembership::STATUS_AWAITING_REVIEW)
            ->assertJsonPath('data.days_goal_met', 1);

        $this->actingAs($reader)->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('1 day on pace')
            ->assertDontSee('1 days on pace');

        $this->actingAs($reader)->get(route('profile'))
            ->assertOk()
            ->assertDontSee('Finished in the circle');

        $this->actingAs($reader)->post(route('books.review', $book), [
            'rating' => 5,
            'body' => 'A clear account that I will return to.',
        ])->assertRedirect();

        $this->assertSame(1, app(BookCircleService::class)->summary($book->fresh())['finished']);

        $this->actingAs($reader)->get(route('profile'))
            ->assertOk()
            ->assertSee('Stories of the Prophets')
            ->assertSee('Finished in the circle')
            ->assertSee('A clear account that I will return to.');

        $this->actingAs($reader)->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('ReaderAmina')
            ->assertSee('Finished');
    }

    public function test_already_read_requires_a_review_and_skips_today(): void
    {
        $reader = User::factory()->create(['display_name' => 'ReaderYusuf']);
        $book = $this->book();

        $this->actingAs($reader, 'sanctum')
            ->postJson('/api/v2/books/'.$book->id.'/already-read', [
                'rating' => 4,
                'body' => 'Too short',
            ])->assertStatus(422);

        $this->assertSame(0, BookMembership::query()->count());

        $this->actingAs($reader)->post(route('books.already-read', $book), [
            'rating' => 4,
            'body' => 'I finished this before the circle opened.',
        ])->assertRedirect();

        $this->assertSame(0, BookReadingDay::query()->count());
        $this->assertSame(1, app(BookCircleService::class)->summary($book)['finished']);

        $this->actingAs($reader)->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('Already read')
            ->assertDontSee('of 10');

        $this->actingAs($reader)->get(route('profile'))
            ->assertOk()
            ->assertSee('Already read');

        $this->actingAs($reader)->post(route('books.already-read', $book), [
            'rating' => 4,
            'body' => 'I finished this before the circle opened.',
        ])->assertSessionHasErrors('book');
    }

    public function test_already_read_is_refused_while_a_reading_membership_exists(): void
    {
        $reader = User::factory()->create();
        $book = $this->book();
        app(BookCircleService::class)->join($reader, $book, 5);

        $this->actingAs($reader)->post(route('books.already-read', $book), [
            'rating' => 5,
            'body' => 'I want to skip the pages I have not read.',
        ])->assertSessionHasErrors('book');

        $this->assertSame(BookMembership::STATUS_READING, BookMembership::query()->first()->status);
        $this->actingAs($reader)->get(route('profile'))->assertDontSee('Stories of the Prophets');
    }

    public function test_leaving_early_does_not_add_the_book_to_the_profile(): void
    {
        $reader = User::factory()->create();
        $book = $this->book();
        app(BookCircleService::class)->join($reader, $book, 5);
        app(BookCircleService::class)->recordPage($reader, $book, 3);

        $this->actingAs($reader)->post(route('books.leave', $book))->assertRedirect();

        $this->assertSame(0, BookMembership::query()->count());
        $this->actingAs($reader)->get(route('profile'))->assertDontSee('Stories of the Prophets');
    }

    public function test_a_suggested_url_replaces_the_link_and_does_not_create_a_book(): void
    {
        $reader = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $book = $this->book();

        $this->actingAs($reader)->post(route('books.report-url', $book), [
            'suggested_url' => 'https://archive.org/download/stories/stories.pdf',
        ])->assertRedirect();

        $this->assertSame(1, Book::query()->count());
        $report = BookUrlReport::query()->first();
        $this->assertNotNull($report);

        Http::fake([
            'https://archive.org/*' => Http::response("%PDF-1.4\npublic domain copy\n", 200, ['Content-Type' => 'application/pdf']),
        ]);

        $this->actingAs($admin)->post(route('admin.books.reports.accept', $report))
            ->assertRedirect();

        $this->assertSame(1, Book::query()->count());
        $book->refresh();
        $this->assertSame('https://archive.org/download/stories/stories.pdf', $book->source_url);
        $this->assertSame(Book::KIND_PDF, $book->source_kind);
        $this->assertSame(BookUrlReport::STATUS_ACCEPTED, $report->fresh()->status);
    }

    public function test_a_child_can_join_and_a_stranger_cannot_post_help(): void
    {
        $parent = User::factory()->create();
        $circle = app(CircleService::class)->create($parent, 'Home', Circle::KIND_FAMILY);
        $child = app(CircleService::class)->addChild($parent, $circle, 'ChildMaryam', '1234', 8);
        $stranger = User::factory()->create(['display_name' => 'StrangerOmar']);
        $book = $this->book();

        $this->actingAs($child)->get(route('books.index'))->assertOk()->assertSee('Stories of the Prophets');
        $this->actingAs($child)->post(route('books.join', $book), ['pages_per_day' => 2])->assertRedirect();
        $this->actingAs($child, 'sanctum')
            ->postJson('/api/v2/books/'.$book->id.'/progress', ['page' => 1])
            ->assertOk()
            ->assertJsonPath('data.furthest_page', 1);

        $this->actingAs($stranger, 'sanctum')
            ->postJson('/api/v2/books/'.$book->id.'/notes', [
                'page' => 1,
                'kind' => 'help',
                'body' => 'What does sabr mean here?',
            ])->assertForbidden();

        $this->actingAs($child, 'sanctum')
            ->postJson('/api/v2/books/'.$book->id.'/notes', [
                'page' => 1,
                'kind' => 'help',
                'body' => 'What does sabr mean here?',
            ])->assertOk();
    }

    public function test_a_reader_adds_a_missing_book_and_a_duplicate_opens_the_existing_one(): void
    {
        $reader = User::factory()->create();
        Http::fake([
            'https://archive.org/*' => Http::response("%PDF-1.4\npublic domain copy\n", 200, ['Content-Type' => 'application/pdf']),
        ]);

        $this->actingAs($reader)->post(route('books.store'), $this->rights([
            'title' => 'Adab al-Mufrad',
            'author' => 'Imam al-Bukhari',
            'total_pages' => 300,
            'published_year' => 870,
            'source_url' => 'https://archive.org/download/adab-mufrad/adab.pdf',
        ]))->assertRedirect();

        $book = Book::query()->where('title', 'Adab al-Mufrad')->first();
        $this->assertNotNull($book);
        $this->assertSame($reader->id, (int) $book->added_by_user_id);
        $this->assertSame(Book::KIND_PDF, $book->source_kind);
        $this->assertTrue($book->is_active);

        $this->actingAs($reader)->get(route('books.index'))
            ->assertOk()
            ->assertSee('Adab al-Mufrad')
            ->assertSee('Add book')
            ->assertSee('Add a book that is not listed');

        $this->actingAs($reader)->post(route('books.store'), $this->rights([
            'title' => 'A different name',
            'total_pages' => 12,
            'published_year' => 870,
            'source_url' => 'https://archive.org/download/adab-mufrad/adab.pdf/',
        ]))->assertRedirect(route('books.show', $book));

        $this->actingAs($reader)->post(route('books.store'), $this->rights([
            'title' => 'adab al-mufrad',
            'total_pages' => 12,
            'published_year' => 870,
            'source_url' => 'https://example.com/another-book',
        ]))->assertRedirect(route('books.show', $book));

        $this->assertSame(1, Book::query()->where('title', 'Adab al-Mufrad')->count());
        $this->assertSame(1, Book::query()->count());

        Storage::fake('public');
        $this->actingAs($reader)->post(route('books.store'), $this->rights([
            'title' => 'Stories of the Prophets',
            'authors' => ['Ibn Kathir', 'Ibn Kathir', 'A later editor'],
            'total_pages' => 420,
            'published_year' => 1350,
            'source_url' => 'https://archive.org/download/stories-prophets/stories.pdf',
            'cover' => UploadedFile::fake()->createWithContent('cover.jpg', base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wCEAAkGBxISEhUQEhIVFhUVFRUYFRUVFRUYFRUYFRcVFRUYHSggGBolGxUVITEhJSkrLi4uFx8zODMtNygtLisBCgoKDg0OGxAQGy0lICUtLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLf/AABEIAQAAwAMBIgACEQEDEQH/xAAbAAABBQEBAAAAAAAAAAAAAAAEAAIDBQYBB//EABUBAQEAAAAAAAAAAAAAAAAAAAAB/8QAFQEBAQAAAAAAAAAAAAAAAAAAAAX/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIRAxEAPwD5gAA//9k=')),
        ]))->assertRedirect();

        $covered = Book::query()->where('title', 'Stories of the Prophets')->first();
        $this->assertNotNull($covered);
        $this->assertSame(['Ibn Kathir', 'A later editor'], $covered->authorNames());
        $this->assertNotNull($covered->cover_path);
        Storage::disk('public')->assertExists($covered->cover_path);
    }

    public function test_pdf_stream_is_limited_to_members_and_allow_listed_hosts(): void
    {
        Http::fake([
            'https://raw.githubusercontent.com/*' => Http::response('%PDF-1.4 hello', 200, ['Content-Type' => 'application/pdf']),
        ]);

        $member = User::factory()->create();
        $stranger = User::factory()->create();
        $book = $this->book();
        app(BookCircleService::class)->join($member, $book, 3);

        $this->actingAs($stranger)->get(route('books.file', $book))->assertForbidden();

        $this->actingAs($member)->get(route('books.read', $book))
            ->assertOk()
            ->assertSee('id="book-canvas"', false)
            ->assertSee('vendor/pdfjs/pdf.min.js', false)
            ->assertSee('pdf.worker.min.js', false);

        $response = $this->actingAs($member)->get(route('books.file', $book));
        $response->assertOk();
        $this->assertStringContainsString('%PDF-1.4', $response->streamedContent());
    }

    public function test_pdf_stream_follows_allow_listed_redirects_and_stops_elsewhere(): void
    {
        Http::fake([
            'https://archive.org/*' => Http::response('', 302, ['Location' => 'https://dn.archive.org/items/book.pdf']),
            'https://dn.archive.org/*' => Http::response('%PDF-1.4 redirected', 200, ['Content-Type' => 'application/pdf']),
            'https://evil.example/*' => Http::response('%PDF-1.4 no', 200, ['Content-Type' => 'application/pdf']),
        ]);

        $member = User::factory()->create();
        $book = Book::query()->create([
            'title' => 'Redirected Book',
            'author' => 'Archive',
            'description' => 'A circle book.',
            'total_pages' => 8,
            'published_year' => 1900,
            'rights_basis' => 'public_domain',
            'source_url' => 'https://archive.org/download/example/book.pdf',
            'source_kind' => Book::KIND_PDF,
            'is_active' => true,
        ]);
        app(BookCircleService::class)->join($member, $book, 2);

        $response = $this->actingAs($member)->get(route('books.file', $book));
        $response->assertOk();
        $this->assertStringContainsString('%PDF-1.4 redirected', $response->streamedContent());
    }

    public function test_pdf_stream_refuses_a_redirect_outside_the_allow_list(): void
    {
        Http::fake([
            'https://archive.org/*' => Http::response('', 302, ['Location' => 'https://evil.example/book.pdf']),
            'https://evil.example/*' => Http::response('%PDF-1.4 no', 200, ['Content-Type' => 'application/pdf']),
        ]);

        $member = User::factory()->create();
        $book = Book::query()->create([
            'title' => 'Blocked Redirect',
            'author' => 'Archive',
            'description' => 'A circle book.',
            'total_pages' => 8,
            'published_year' => 1900,
            'rights_basis' => 'public_domain',
            'source_url' => 'https://archive.org/download/example/blocked.pdf',
            'source_kind' => Book::KIND_PDF,
            'is_active' => true,
        ]);
        app(BookCircleService::class)->join($member, $book, 2);

        $this->actingAs($member)->get(route('books.file', $book))->assertStatus(502);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'evil.example'));
    }

    public function test_guests_can_browse_books_but_not_read_or_download(): void
    {
        $book = $this->book();

        $this->get(route('books.index'))
            ->assertOk()
            ->assertSee('Stories of the Prophets')
            ->assertSee('Log in to add a book')
            ->assertDontSee($book->source_url, false);

        $this->get(route('books.show', $book))
            ->assertOk()
            ->assertSee('Stories of the Prophets')
            ->assertSee('Create an account to read')
            ->assertDontSee($book->source_url, false)
            ->assertDontSee('Join this book', false);

        $this->get(route('books.read', $book))->assertRedirect(route('login'));
        $this->get(route('books.file', $book))->assertRedirect(route('login'));

        $this->getJson('/api/v2/books')
            ->assertOk()
            ->assertJsonPath('data.books.0.title', 'Stories of the Prophets')
            ->assertJsonMissingPath('data.books.0.source_url');

        $this->getJson('/api/v2/books/'.$book->id)
            ->assertOk()
            ->assertJsonPath('data.title', 'Stories of the Prophets')
            ->assertJsonPath('data.source_url', null);

        $this->getJson('/api/v2/books/'.$book->id.'/file')->assertUnauthorized();

        $member = User::factory()->create();
        app(BookCircleService::class)->join($member, $book, 4);
        $this->actingAs($member, 'sanctum')
            ->getJson('/api/v2/books/'.$book->id)
            ->assertOk()
            ->assertJsonPath('data.source_url', $book->source_url);
    }

    public function test_copyrighted_books_are_refused(): void
    {
        $reader = User::factory()->create();
        Http::fake(function ($request) {
            $body = str_contains($request->url(), 'modern-scan')
                ? "%PDF-1.4\nCopyright 2020 All rights reserved\n"
                : "%PDF-1.4\npublic domain copy\n";

            return Http::response($body, 200, ['Content-Type' => 'application/pdf']);
        });

        $this->actingAs($reader)->post(route('books.store'), $this->rights([
            'title' => 'Secrets of Divine Love',
            'author' => 'A. Helwa',
            'total_pages' => 400,
            'published_year' => 1920,
            'source_url' => 'https://archive.org/download/public-copy/public.pdf',
        ]))->assertSessionHasErrors('book');

        $this->actingAs($reader)->post(route('books.store'), $this->rights([
            'title' => 'A later commentary',
            'author' => 'A living writer',
            'total_pages' => 120,
            'published_year' => 2020,
            'source_url' => 'https://archive.org/download/later-commentary/later.pdf',
        ]))->assertSessionHasErrors('book');

        $this->actingAs($reader)->post(route('books.store'), $this->rights([
            'title' => 'A scanned modern edition',
            'author' => 'A translator',
            'total_pages' => 80,
            'published_year' => 1910,
            'source_url' => 'https://archive.org/download/modern-scan/scan.pdf',
        ]))->assertSessionHasErrors('book');

        $this->assertSame(0, Book::query()->count());
    }

    private function rights(array $fields): array
    {
        return $fields + [
            'published_year' => 1300,
            'rights_basis' => 'public_domain',
        ];
    }

    private function book(): Book
    {
        return Book::query()->create([
            'title' => 'Stories of the Prophets',
            'author' => 'Ibn Kathir',
            'description' => 'A circle book.',
            'total_pages' => 20,
            'published_year' => 1350,
            'rights_basis' => 'public_domain',
            'source_url' => 'https://raw.githubusercontent.com/example/books/main/stories.pdf',
            'source_kind' => Book::KIND_PDF,
            'is_active' => true,
        ]);
    }
}
