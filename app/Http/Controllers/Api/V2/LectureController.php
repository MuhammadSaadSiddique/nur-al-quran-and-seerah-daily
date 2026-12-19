<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Lecture;
use App\Services\LectureCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LectureController extends Controller
{
    public function index(Request $request, LectureCatalog $catalog): JsonResponse
    {
        $lectures = $catalog->publishedQuery($request)->get()
            ->map(fn (Lecture $lecture) => $catalog->present($lecture))
            ->values();

        $speakers = $catalog->speakers()->map(fn ($speaker) => [
            'id' => (int) $speaker->id,
            'name' => $speaker->name,
            'slug' => $speaker->slug,
            'language' => $speaker->language,
            'role' => $speaker->role,
            'lecture_count' => (int) $speaker->published_lectures_count,
        ])->values();

        return response()->json([
            'status' => 'success',
            'data' => [
                'lectures' => $lectures,
                'speakers' => $speakers,
            ],
        ]);
    }

    public function show(Lecture $lecture, LectureCatalog $catalog): JsonResponse
    {
        if (! $lecture->isPublished()) {
            return response()->json([
                'status' => 'error',
                'message' => 'This lecture is not available.',
                'data' => null,
            ], 404);
        }

        $related = Lecture::query()
            ->published()
            ->with('speaker')
            ->where('id', '!=', $lecture->id)
            ->where('lecture_speaker_id', $lecture->lecture_speaker_id)
            ->orderBy('sort_order')
            ->limit(6)
            ->get()
            ->map(fn (Lecture $item) => $catalog->present($item))
            ->values();

        return response()->json([
            'status' => 'success',
            'data' => $catalog->present($lecture) + ['related' => $related],
        ]);
    }
}
