<?php

namespace App\Exceptions;

use App\Models\Book;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class BookCircleException extends RuntimeException
{
    public function __construct(string $message, public int $status = 422, public ?Book $existing = null)
    {
        parent::__construct($message);
    }

    public function render(Request $request): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'status' => 'error',
                'message' => $this->getMessage(),
                'data' => $this->existing ? ['book_id' => (int) $this->existing->id] : null,
            ], $this->status);
        }

        if ($this->existing) {
            return redirect()->route('books.show', $this->existing)->with('success', $this->getMessage());
        }

        if (in_array($this->status, [403, 404, 502], true)) {
            return response($this->getMessage(), $this->status);
        }

        return back()->withErrors(['book' => $this->getMessage()])->withInput();
    }
}
