<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lecture;
use App\Models\LectureSpeaker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LectureAdminController extends Controller
{
    public function index(): View
    {
        return view('admin.lectures.index', [
            'lectures' => Lecture::query()->with('speaker')->orderBy('sort_order')->orderBy('title')->get(),
            'speakers' => LectureSpeaker::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.lectures.form', [
            'lecture' => new Lecture(['status' => Lecture::STATUS_DRAFT, 'language' => 'en', 'topic' => 'education']),
            'speakers' => LectureSpeaker::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Lecture::query()->create($this->validated($request));

        return redirect()->route('admin.lectures.index')->with('success', 'Lecture saved.');
    }

    public function edit(Lecture $lecture): View
    {
        return view('admin.lectures.form', [
            'lecture' => $lecture,
            'speakers' => LectureSpeaker::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Lecture $lecture): RedirectResponse
    {
        $lecture->update($this->validated($request, $lecture));

        return redirect()->route('admin.lectures.index')->with('success', 'Lecture updated.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Lecture $lecture = null): array
    {
        $data = $request->validate([
            'lecture_speaker_id' => 'required|exists:lecture_speakers,id',
            'title' => 'required|string|max:180',
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('lectures', 'slug')->ignore($lecture?->id)],
            'description' => 'nullable|string|max:4000',
            'topic' => ['required', Rule::in(Lecture::TOPICS)],
            'language' => ['required', Rule::in(Lecture::LANGUAGES)],
            'youtube_url' => 'required|string|max:500',
            'channel_name' => 'nullable|string|max:180',
            'surah_number' => 'nullable|integer|min:1|max:114',
            'verse_number' => 'nullable|integer|min:1|max:286',
            'status' => ['required', Rule::in([Lecture::STATUS_PUBLISHED, Lecture::STATUS_HIDDEN, Lecture::STATUS_DRAFT])],
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ]);

        $youtubeId = Lecture::youtubeIdFromUrl($data['youtube_url']);
        if (! $youtubeId) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'youtube_url' => 'Enter a valid YouTube lecture URL.',
            ]);
        }

        $data['youtube_id'] = $youtubeId;
        $data['youtube_url'] = 'https://www.youtube.com/watch?v='.$youtubeId;
        $data['slug'] = Str::slug(($data['slug'] ?? '') ?: $data['title']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['surah_number'] = ($data['surah_number'] ?? null) ?: null;
        $data['verse_number'] = ($data['verse_number'] ?? null) ?: null;
        if (! $data['surah_number']) {
            $data['verse_number'] = null;
        }

        return $data;
    }
}
