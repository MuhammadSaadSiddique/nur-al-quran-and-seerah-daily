<?php

namespace Tests\Feature;

use App\Models\Lecture;
use App\Models\LectureSpeaker;
use App\Models\User;
use Database\Seeders\LectureCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LectureLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_open_the_catalog_and_a_published_lecture(): void
    {
        $this->seed(LectureCatalogSeeder::class);

        $lecture = Lecture::query()->published()->first();
        $this->assertNotNull($lecture);

        $this->get(route('lectures.index'))
            ->assertOk()
            ->assertSee('Lectures')
            ->assertSee($lecture->title)
            ->assertSee('Wisdom seekers');

        $wisdomSeekers = LectureSpeaker::query()->where('slug', 'wisdom-seekers')->first();
        $this->assertNotNull($wisdomSeekers);
        $this->get(route('lectures.speaker', $wisdomSeekers))
            ->assertOk()
            ->assertSee('Wisdom seekers')
            ->assertSee('Healing Hearts with the Sunnah');

        $this->get(route('lectures.show', $lecture->slug))
            ->assertOk()
            ->assertSee($lecture->title)
            ->assertSee('youtube.com/embed/'.$lecture->youtube_id, false);

        $this->get(route('lectures.speaker', $lecture->speaker))
            ->assertOk()
            ->assertSee($lecture->speaker->name);

        $this->getJson('/api/v2/lectures')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonFragment(['slug' => $lecture->slug]);

        $this->getJson('/api/v2/lectures/'.$lecture->id)
            ->assertOk()
            ->assertJsonPath('data.youtube_id', $lecture->youtube_id);
    }

    public function test_unpublished_lectures_stay_hidden(): void
    {
        $speaker = LectureSpeaker::query()->create([
            'name' => 'Test Speaker',
            'slug' => 'test-speaker',
            'language' => 'en',
            'role' => 'scholar',
        ]);
        $hidden = Lecture::query()->create([
            'lecture_speaker_id' => $speaker->id,
            'title' => 'Hidden Lecture Title',
            'slug' => 'hidden-lecture-title',
            'topic' => 'education',
            'language' => 'en',
            'youtube_url' => 'https://www.youtube.com/watch?v=VOUp3ZZ9t3A',
            'youtube_id' => 'VOUp3ZZ9t3A',
            'status' => Lecture::STATUS_HIDDEN,
        ]);

        $this->get(route('lectures.index'))->assertOk()->assertDontSee('Hidden Lecture Title');
        $this->get(route('lectures.show', $hidden->slug))->assertNotFound();
        $this->getJson('/api/v2/lectures/'.$hidden->id)->assertNotFound();
    }

    public function test_admin_can_create_and_publish_a_lecture(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $speaker = LectureSpeaker::query()->create([
            'name' => 'Admin Speaker',
            'slug' => 'admin-speaker',
            'language' => 'en',
            'role' => 'scholar',
        ]);

        $this->actingAs($admin)->post(route('admin.lectures.store'), [
            'lecture_speaker_id' => $speaker->id,
            'title' => 'Admin Published Lecture',
            'topic' => 'seerah',
            'language' => 'en',
            'youtube_url' => 'https://www.youtube.com/watch?v=VOUp3ZZ9t3A',
            'status' => Lecture::STATUS_PUBLISHED,
        ])->assertRedirect(route('admin.lectures.index'));

        $lecture = Lecture::query()->where('title', 'Admin Published Lecture')->first();
        $this->assertNotNull($lecture);
        $this->assertSame(Lecture::STATUS_PUBLISHED, $lecture->status);

        $this->get(route('lectures.show', $lecture->slug))
            ->assertOk()
            ->assertSee('Admin Published Lecture');
    }

    public function test_guest_cannot_open_admin_lectures(): void
    {
        $this->get(route('admin.lectures.index'))->assertRedirect();
    }

    public function test_surah_linked_lectures_appear_in_the_videos_tab_and_api(): void
    {
        $this->seed(LectureCatalogSeeder::class);

        $anfal = Lecture::query()->where('slug', 'wisdom-seekers-surah-al-anfal-juz-9')->first();
        $this->assertNotNull($anfal);
        $this->assertSame(8, $anfal->surah_number);

        $this->get(route('welcome', ['tab' => 'videos']))
            ->assertOk()
            ->assertSee('Official lectures linked to the Quran')
            ->assertSee($anfal->title)
            ->assertSee('Surah 8 (Full Surah)');

        $this->get(route('welcome', ['tab' => 'videos', 'surah_number' => 8]))
            ->assertOk()
            ->assertSee($anfal->title)
            ->assertDontSee('Healing Hearts with the Sunnah');

        $this->getJson('/api/v2/lectures?surah_number=8')
            ->assertOk()
            ->assertJsonFragment(['slug' => $anfal->slug])
            ->assertJsonMissing(['slug' => 'wisdom-seekers-healing-hearts-with-the-sunnah']);

        $this->getJson('/api/v2/lectures?linked=1')
            ->assertOk()
            ->assertJsonFragment(['scope_label' => 'Surah 8 (Full Surah)']);
    }

    public function test_ayah_tagged_lectures_match_that_ayah_and_full_surah_lectures_match_every_ayah(): void
    {
        $speaker = LectureSpeaker::query()->create([
            'name' => 'Linked Speaker',
            'slug' => 'linked-speaker',
            'language' => 'en',
            'role' => 'scholar',
        ]);

        Lecture::query()->create([
            'lecture_speaker_id' => $speaker->id,
            'title' => 'Full Surah Linked Lecture',
            'slug' => 'full-surah-linked-lecture',
            'topic' => 'tafsir',
            'language' => 'en',
            'youtube_url' => 'https://www.youtube.com/watch?v=VOUp3ZZ9t3A',
            'youtube_id' => 'VOUp3ZZ9t3A',
            'surah_number' => 8,
            'status' => Lecture::STATUS_PUBLISHED,
        ]);
        Lecture::query()->create([
            'lecture_speaker_id' => $speaker->id,
            'title' => 'Ayah Two Linked Lecture',
            'slug' => 'ayah-two-linked-lecture',
            'topic' => 'tafsir',
            'language' => 'en',
            'youtube_url' => 'https://www.youtube.com/watch?v=VOUp3ZZ9t3A',
            'youtube_id' => 'VOUp3ZZ9t3A',
            'surah_number' => 8,
            'verse_number' => 2,
            'status' => Lecture::STATUS_PUBLISHED,
        ]);

        $this->getJson('/api/v2/lectures?surah_number=8&verse_number=1')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'full-surah-linked-lecture'])
            ->assertJsonMissing(['slug' => 'ayah-two-linked-lecture']);

        $this->getJson('/api/v2/lectures?surah_number=8&verse_number=2')
            ->assertOk()
            ->assertJsonFragment(['slug' => 'full-surah-linked-lecture'])
            ->assertJsonFragment(['slug' => 'ayah-two-linked-lecture'])
            ->assertJsonFragment(['scope_label' => 'Surah 8:2']);

        $this->get(route('welcome', ['tab' => 'videos', 'surah_number' => 8, 'verse_number' => 1]))
            ->assertOk()
            ->assertSee('Full Surah Linked Lecture')
            ->assertDontSee('Ayah Two Linked Lecture');
    }

    public function test_verse_page_shows_full_surah_lectures_to_guests(): void
    {
        $this->seed(LectureCatalogSeeder::class);

        \Illuminate\Support\Facades\Http::fake([
            'api.quran.com/*' => \Illuminate\Support\Facades\Http::response(['verses' => []]),
        ]);

        $surahId = \Illuminate\Support\Facades\DB::table('surahs')->insertGetId([
            'number' => 8,
            'name_arabic' => 'الأنفال',
            'name_transliteration' => 'Al-Anfal',
            'name_english' => 'The Spoils of War',
            'revelation_type' => 'Medinan',
            'verse_count' => 75,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        \Illuminate\Support\Facades\DB::table('verses')->insert([
            'surah_id' => $surahId,
            'verse_number' => 1,
            'text_arabic' => 'يَسْأَلُونَكَ عَنِ الْأَنفَالِ',
            'juz' => 9,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get(route('lens.verse', [8, 1]))
            ->assertOk()
            ->assertSee('Linked lectures')
            ->assertSee('Why Surah Al-Anfal Was Revealed')
            ->assertSee('Create an account to read the full verse data');
    }

    public function test_admin_can_tag_a_lecture_to_a_surah_and_ayah(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $speaker = LectureSpeaker::query()->create([
            'name' => 'Admin Speaker',
            'slug' => 'admin-speaker',
            'language' => 'en',
            'role' => 'scholar',
        ]);

        $this->actingAs($admin)->post(route('admin.lectures.store'), [
            'lecture_speaker_id' => $speaker->id,
            'title' => 'Tagged Ayah Lecture',
            'topic' => 'tafsir',
            'language' => 'en',
            'youtube_url' => 'https://www.youtube.com/watch?v=VOUp3ZZ9t3A',
            'surah_number' => 12,
            'verse_number' => 4,
            'status' => Lecture::STATUS_PUBLISHED,
        ])->assertRedirect(route('admin.lectures.index'));

        $lecture = Lecture::query()->where('title', 'Tagged Ayah Lecture')->first();
        $this->assertNotNull($lecture);
        $this->assertSame(12, $lecture->surah_number);
        $this->assertSame(4, $lecture->verse_number);
    }
}
