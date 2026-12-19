<?php

namespace App\Services;

use App\Models\Lecture;
use App\Models\LectureSpeaker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class LectureCatalog
{
    public function speakers(): Collection
    {
        return LectureSpeaker::query()
            ->withCount(['lectures as published_lectures_count' => fn (Builder $query) => $query->published()])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function publishedQuery(Request $request): Builder
    {
        $query = Lecture::query()
            ->published()
            ->with('speaker')
            ->orderBy('sort_order')
            ->orderBy('title');

        if ($speaker = trim((string) $request->query('speaker', ''))) {
            $query->whereHas('speaker', fn (Builder $speakerQuery) => $speakerQuery->where('slug', $speaker));
        }

        if ($topic = trim((string) $request->query('topic', ''))) {
            if (in_array($topic, Lecture::TOPICS, true)) {
                $query->where('topic', $topic);
            }
        }

        if ($language = trim((string) $request->query('language', ''))) {
            if (in_array($language, Lecture::LANGUAGES, true)) {
                $query->where('language', $language);
            }
        }

        $surah = $request->query('surah', $request->query('surah_number'));
        $verse = $request->query('verse', $request->query('verse_number'));
        if (is_numeric($surah) || $request->boolean('linked')) {
            $surahNumber = is_numeric($surah) ? (int) $surah : null;
            $query->linkedTo(
                $surahNumber,
                $surahNumber && is_numeric($verse) ? (int) $verse : null
            );
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function (Builder $searchQuery) use ($search) {
                $searchQuery->where('title', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%')
                    ->orWhereHas('speaker', fn (Builder $speakerQuery) => $speakerQuery->where('name', 'like', '%'.$search.'%'));
            });
        }

        return $query;
    }

    public function present(Lecture $lecture): array
    {
        $lecture->loadMissing('speaker');

        return [
            'id' => (int) $lecture->id,
            'title' => $lecture->title,
            'slug' => $lecture->slug,
            'description' => $lecture->description,
            'topic' => $lecture->topic,
            'topic_label' => $lecture->topicLabel(),
            'language' => $lecture->language,
            'language_label' => $lecture->languageLabel(),
            'youtube_id' => $lecture->youtube_id,
            'youtube_url' => $lecture->watchUrl(),
            'embed_url' => $lecture->embedUrl(),
            'thumbnail_url' => $lecture->thumbnailUrl(),
            'channel_name' => $lecture->channel_name,
            'surah_number' => $lecture->surah_number,
            'verse_number' => $lecture->verse_number,
            'scope_label' => $lecture->scopeLabel(),
            'speaker' => $lecture->speaker ? [
                'id' => (int) $lecture->speaker->id,
                'name' => $lecture->speaker->name,
                'slug' => $lecture->speaker->slug,
                'bio' => $lecture->speaker->bio,
                'language' => $lecture->speaker->language,
                'role' => $lecture->speaker->role,
                'official_channel_url' => $lecture->speaker->official_channel_url,
            ] : null,
        ];
    }
}
