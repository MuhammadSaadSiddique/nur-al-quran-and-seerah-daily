<?php

namespace Tests\Feature;

use App\Models\GeneratedQuestion;
use App\Models\Lecture;
use Database\Seeders\LectureCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SeoCanonicalTest extends TestCase
{
    use RefreshDatabase;

    public function test_ayah_lens_canonical_strips_query_parameters(): void
    {
        Http::fake([
            'api.quran.com/*' => Http::response(['verses' => []]),
        ]);

        $surahId = DB::table('surahs')->insertGetId([
            'number' => 1,
            'name_arabic' => 'الفاتحة',
            'name_transliteration' => 'Al-Fatihah',
            'name_english' => 'The Opening',
            'revelation_type' => 'Meccan',
            'verse_count' => 7,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('verses')->insert([
            'surah_id' => $surahId,
            'verse_number' => 1,
            'text_arabic' => 'بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ',
            'juz' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $expectedCanonical = route('lens.verse', [1, 1]);

        $this->get(route('lens.verse', [1, 1]).'?science_page=2&utm_source=google')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.$expectedCanonical.'">', false)
            ->assertSee('<meta name="robots" content="index, follow">', false);
    }

    public function test_quran_research_videos_pagination_is_self_canonical_and_guest_gated_tabs_are_noindex(): void
    {
        $this->get(route('welcome', ['tab' => 'videos', 'page' => 2]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.e(route('welcome', ['tab' => 'videos', 'page' => 2])).'">', false)
            ->assertSee('<meta name="robots" content="index, follow">', false);

        $this->get(route('welcome', ['tab' => 'videos', 'page' => 1]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.e(route('welcome', ['tab' => 'videos'])).'">', false);

        $this->get(route('welcome', ['tab' => 'science']))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false);

        $this->get(route('welcome', ['search' => 'light']))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_public_paginated_listings_use_self_referencing_canonicals(): void
    {
        foreach ([1, 2] as $index) {
            GeneratedQuestion::create([
                'question_id' => 'q-seerah-seo-'.$index,
                'type' => 'SEERAH_INSIGHT',
                'source_info' => 'Seerah Insight',
                'difficulty' => 'Medium',
                'insight_title' => 'Seerah Title '.$index,
                'insight_content' => 'Seerah Content '.$index,
                'text' => 'Question '.$index.'?',
                'options' => ['A', 'B', 'C', 'D'],
                'correct_answer_index' => 0,
                'explanation' => 'Explanation',
            ]);

            GeneratedQuestion::create([
                'question_id' => 'q-history-seo-'.$index,
                'type' => 'QURAN_HISTORY',
                'source_info' => 'Quran History',
                'difficulty' => 'Medium',
                'insight_title' => 'History Title '.$index,
                'insight_content' => 'History Content '.$index,
                'text' => 'History Question '.$index.'?',
                'options' => ['A', 'B', 'C', 'D'],
                'correct_answer_index' => 0,
                'explanation' => 'Explanation',
            ]);
        }

        $this->get(route('duas.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.e(route('duas.index', ['page' => 2])).'">', false);

        $this->get(route('duas.index', ['page' => 1]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.e(route('duas.index')).'">', false);

        $this->get(route('lectures.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.e(route('lectures.index', ['page' => 2])).'">', false);

        $this->get(route('lectures.index', ['q' => 'tafsir']))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, follow">', false);

        $this->get(route('seerah', ['page' => 2]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.e(route('seerah', ['page' => 2])).'">', false);

        $this->get(route('quran.history', ['page' => 2]))
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.e(route('quran.history', ['page' => 2])).'">', false);
    }

    public function test_lectures_pages_output_structured_data_and_seo_tags(): void
    {
        $this->seed(LectureCatalogSeeder::class);

        $lecture = Lecture::query()->published()->with('speaker')->firstOrFail();

        $showResponse = $this->get(route('lectures.show', $lecture->slug));
        $showResponse->assertOk()
            ->assertSee('<meta property="og:type" content="video.other">', false)
            ->assertSee('<link rel="canonical" href="'.e(route('lectures.show', $lecture->slug)).'">', false);

        preg_match_all('/<script type="application\/ld\+json">\s*(.*?)\s*<\/script>/s', $showResponse->getContent(), $matches);
        $decoded = array_map(fn (string $json) => json_decode($json, true), $matches[1]);
        $video = collect($decoded)->firstWhere('@type', 'VideoObject');
        $this->assertNotNull($video);
        $this->assertSame($lecture->title, $video['name']);
        $this->assertSame($lecture->embedUrl(), $video['embedUrl']);

        $speakerResponse = $this->get(route('lectures.speaker', $lecture->speaker));
        $speakerResponse->assertOk()
            ->assertSee('"@type":"Person"', false);

        $this->get(route('lectures.index', ['topic' => 'tafsir']))
            ->assertOk()
            ->assertSee('Tafsir Islamic Lectures — The Eternal Echo', false)
            ->assertSee('"@type":"CollectionPage"', false);
    }
}
