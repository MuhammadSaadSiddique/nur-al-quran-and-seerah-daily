<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BookCircleException;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookNote;
use App\Models\BookUrlReport;
use App\Services\BookCircleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.books.index', [
            'books' => Book::query()->orderBy('title')->get(),
            'reports' => BookUrlReport::query()->with(['book', 'user'])->where('status', BookUrlReport::STATUS_PENDING)->latest()->get(),
            'notes' => BookNote::query()->with(['book', 'user'])->whereNotNull('reported_at')->whereNull('hidden_at')->latest('reported_at')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.books.form', ['book' => new Book(['is_active' => true, 'total_pages' => 1])]);
    }

    public function store(Request $request, BookCircleService $books): RedirectResponse
    {
        $data = $this->validated($request);

        try {
            $books->saveBook($data, null, $request->file('cover'));
        } catch (BookCircleException $e) {
            return back()->withErrors(['source_url' => $e->getMessage()])->withInput();
        }

        return redirect()->route('admin.books.index')->with('success', 'Book added to the catalog.');
    }

    public function edit(Book $book): View
    {
        return view('admin.books.form', ['book' => $book]);
    }

    public function update(Request $request, Book $book, BookCircleService $books): RedirectResponse
    {
        $data = $this->validated($request);

        try {
            $books->saveBook($data, $book, $request->file('cover'));
        } catch (BookCircleException $e) {
            return back()->withErrors(['source_url' => $e->getMessage()])->withInput();
        }

        return redirect()->route('admin.books.index')->with('success', 'Book updated.');
    }

    public function acceptReport(Request $request, BookUrlReport $report, BookCircleService $books): RedirectResponse
    {
        try {
            $books->acceptReport($report, $request->input('source_url'));
        } catch (BookCircleException $e) {
            return back()->withErrors(['source_url' => $e->getMessage()]);
        }

        return back()->with('success', 'The book link was replaced.');
    }

    public function dismissReport(BookUrlReport $report, BookCircleService $books): RedirectResponse
    {
        $books->dismissReport($report);

        return back()->with('success', 'Report dismissed.');
    }

    public function hideNote(BookNote $note, BookCircleService $books): RedirectResponse
    {
        $books->hideNote($note);

        return back()->with('success', 'Note hidden.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:180',
            'author' => 'nullable|string|max:500',
            'authors' => 'nullable|array|max:12',
            'authors.*' => 'nullable|string|max:120',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'description' => 'nullable|string|max:2000',
            'total_pages' => 'required|integer|min:1|max:20000',
            'source_url' => 'required|string|max:2000',
            'is_active' => 'nullable|boolean',
        ] + app(\App\Services\BookCopyrightGuard::class)->rules()) + ['is_active' => $request->boolean('is_active')];
    }
}
