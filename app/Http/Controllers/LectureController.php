<?php

namespace App\Http\Controllers;

use App\Models\Lecture;
use App\Models\LectureSpeaker;
use App\Services\LectureCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LectureController extends Controller
{
    public function index(Request $request, LectureCatalog $catalog): View
    {
        return view('lectures.index', [
            'lectures' => $catalog->publishedQuery($request)->paginate(18)->withQueryString(),
            'speakers' => $catalog->speakers(),
            'filters' => [
                'speaker' => (string) $request->query('speaker', ''),
                'topic' => (string) $request->query('topic', ''),
                'language' => (string) $request->query('language', ''),
                'q' => (string) $request->query('q', ''),
            ],
        ]);
    }

    public function speaker(LectureSpeaker $speaker): View
    {
        return view('lectures.speaker', [
            'speaker' => $speaker,
            'lectures' => $speaker->publishedLectures()->paginate(18),
        ]);
    }

    public function show(string $slug): View
    {
        $lecture = Lecture::query()
            ->published()
            ->with('speaker')
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Lecture::query()
            ->published()
            ->with('speaker')
            ->where('id', '!=', $lecture->id)
            ->where(function ($query) use ($lecture) {
                $query->where('lecture_speaker_id', $lecture->lecture_speaker_id)
                    ->orWhere('topic', $lecture->topic);
            })
            ->orderByRaw('lecture_speaker_id = ? desc', [$lecture->lecture_speaker_id])
            ->orderBy('sort_order')
            ->limit(6)
            ->get();

        return view('lectures.show', [
            'lecture' => $lecture,
            'related' => $related,
        ]);
    }
}
