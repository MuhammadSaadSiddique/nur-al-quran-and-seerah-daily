<?php

namespace App\Http\Controllers;

use App\Exceptions\BookCircleException;
use App\Models\Book;
use App\Models\BookMembership;
use App\Models\BookNote;
use App\Services\BookCircleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookController extends Controller
{
    public function index(BookCircleService $books): View
    {
        return view('books.index', [
            'books' => $books->catalog(),
        ]);
    }

    public function store(Request $request, BookCircleService $books): RedirectResponse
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

        try {
            $book = $books->addByReader($request->user(), $data, $request->file('cover'));
        } catch (BookCircleException $e) {
            if ($e->existing) {
                return redirect()->route('books.show', $e->existing)->with('success', $e->getMessage());
            }

            return back()->withErrors(['book' => $e->getMessage()])->withInput();
        }

        return redirect()->route('books.show', $book)->with('success', 'The book is in the catalog. Set your pages a day to join it.');
    }

    public function show(Request $request, Book $book, BookCircleService $books): View
    {
        $this->visible($book);
        $user = $request->user();
        $membership = $user ? $books->membership($user, $book) : null;

        return view('books.show', [
            'book' => $book,
            'summary' => $books->summary($book),
            'board' => $books->board($book),
            'membership' => $membership,
            'notes' => $membership ? $books->notesFor($user, $book) : [],
        ]);
    }

    public function read(Request $request, Book $book, BookCircleService $books): View
    {
        $membership = $this->memberOrFail($request, $book, $books);

        return view('books.read', [
            'book' => $book,
            'membership' => $membership,
            'page' => max(1, (int) $request->query('page', $membership->current_page ?: 1)),
        ]);
    }

    public function join(Request $request, Book $book, BookCircleService $books): RedirectResponse
    {
        return $this->redirect(function () use ($request, $book, $books) {
            $books->join($request->user(), $book, (int) $request->input('pages_per_day'));
        }, 'You joined this book circle.');
    }

    public function goal(Request $request, Book $book, BookCircleService $books): RedirectResponse
    {
        return $this->redirect(function () use ($request, $book, $books) {
            $books->updateGoal($request->user(), $book, (int) $request->input('pages_per_day'));
        }, 'Your daily pages were updated.');
    }

    public function alreadyRead(Request $request, Book $book, BookCircleService $books): RedirectResponse
    {
        return $this->redirect(function () use ($request, $book, $books) {
            $books->alreadyRead(
                $request->user(),
                $book,
                (int) $request->input('rating'),
                (string) $request->input('body')
            );
        }, 'This book is on your profile.');
    }

    public function leave(Request $request, Book $book, BookCircleService $books): RedirectResponse
    {
        return $this->redirect(function () use ($request, $book, $books) {
            $books->leave($request->user(), $book);
        }, 'You left this book circle.');
    }

    public function progress(Request $request, Book $book, BookCircleService $books): JsonResponse|RedirectResponse
    {
        return $this->respond($request, function () use ($request, $book, $books) {
            $membership = $books->recordPage($request->user(), $book, (int) $request->input('page'));

            return $books->presentMembership($membership, $book);
        }, 'Page saved.');
    }

    public function bookmark(Request $request, Book $book, BookCircleService $books): JsonResponse|RedirectResponse
    {
        return $this->respond($request, function () use ($request, $book, $books) {
            $membership = $books->bookmark(
                $request->user(),
                $book,
                (int) $request->input('page'),
                $request->input('label')
            );

            return $books->presentMembership($membership, $book);
        }, 'Bookmark saved.');
    }

    public function review(Request $request, Book $book, BookCircleService $books): RedirectResponse
    {
        return $this->redirect(function () use ($request, $book, $books) {
            $books->review(
                $request->user(),
                $book,
                (int) $request->input('rating'),
                (string) $request->input('body')
            );
        }, 'Your review is saved. This book is on your profile.');
    }

    public function storeNote(Request $request, Book $book, BookCircleService $books): RedirectResponse
    {
        return $this->redirect(function () use ($request, $book, $books) {
            $books->addNote($request->user(), $book, $request->only(['page', 'word', 'body', 'visibility', 'kind', 'parent_id']));
        }, 'Note saved.');
    }

    public function reportNote(Request $request, Book $book, BookNote $note, BookCircleService $books): RedirectResponse
    {
        return $this->redirect(function () use ($request, $book, $note, $books) {
            $books->reportNote($request->user(), $book, $note);
        }, 'Report sent.');
    }

    public function reportUrl(Request $request, Book $book, BookCircleService $books): RedirectResponse
    {
        return $this->redirect(function () use ($request, $book, $books) {
            $books->reportUrl($request->user(), $book, $request->input('suggested_url'));
        }, 'Thanks. An admin will check this link.');
    }

    public function file(Request $request, Book $book, BookCircleService $books): StreamedResponse
    {
        return $books->stream($request->user(), $book);
    }

    private function visible(Book $book): void
    {
        if (! $book->is_active) {
            abort(404);
        }
    }

    private function memberOrFail(Request $request, Book $book, BookCircleService $books): BookMembership
    {
        try {
            $this->visible($book);

            return $books->membership($request->user(), $book)
                ?? throw new BookCircleException('Join this book before using it.', 403);
        } catch (BookCircleException $e) {
            abort($e->status, $e->getMessage());
        }
    }

    private function redirect(callable $action, string $success): RedirectResponse
    {
        try {
            $action();

            return back()->with('success', $success);
        } catch (BookCircleException $e) {
            return back()->withErrors(['book' => $e->getMessage()])->withInput();
        }
    }

    private function respond(Request $request, callable $action, string $success): JsonResponse|RedirectResponse
    {
        try {
            $data = $action();
            if ($request->expectsJson()) {
                return response()->json(['status' => 'success', 'data' => $data]);
            }

            return back()->with('success', $success);
        } catch (BookCircleException $e) {
            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $e->getMessage()], $e->status);
            }

            return back()->withErrors(['book' => $e->getMessage()])->withInput();
        }
    }
}
