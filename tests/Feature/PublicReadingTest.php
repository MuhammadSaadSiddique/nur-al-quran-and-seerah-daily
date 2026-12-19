<?php

namespace Tests\Feature;

use App\Models\Dua;
use App\Models\User;
use Database\Seeders\DuaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicReadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_pages_stay_public(): void
    {
        $this->get(route('lens.landing'))->assertOk();
        $this->get(route('welcome'))->assertOk();
        $this->get(route('duas.index'))->assertOk();
        $this->get(route('daily.dua'))->assertRedirect(route('duas.index'));
        $this->get(route('prayer'))->assertOk();
        $this->get(route('seerah', ['difficulty' => 'Easy']))->assertOk();
        $this->get(route('kids.index'))->assertOk();
        $this->get(route('kids.play', 'balloon-pop'))->assertOk();
        $this->get(route('lectures.index'))->assertOk();

        $this->get(route('duas.create'))->assertOk();
    }

    public function test_guests_are_asked_to_create_an_account_for_full_reading_data(): void
    {
        $this->seed(DuaSeeder::class);
        $dua = Dua::where('slug', 'sayyid-al-istighfar')->first();
        $this->assertNotNull($dua);

        Http::fake([
            'api.quran.com/*' => Http::response(['verses' => []]),
        ]);

        $surahId = DB::table('surahs')->insertGetId([
            'number' => 1,
            'name_arabic' => 'الفاتحة',
            'name_transliteration' => 'Al-Fatihah',
            'name_english' => 'The Opening',
            'revelation_type' => 'Meccan',
            'verse_count' => 1,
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

        $this->get(route('lens.verse', [1, 1]))
            ->assertOk()
            ->assertSee('Create an account to read the full verse data')
            ->assertDontSee('Word-by-Word Analysis');

        $this->get(route('duas.show', $dua->slug))
            ->assertOk()
            ->assertSee('Create an account to read the full dua')
            ->assertDontSee('Interactive Word-by-Word Lexical Breakdown');

        $this->get(route('duas.index'))
            ->assertOk()
            ->assertSee('create a free account')
            ->assertDontSee('Show Word-by-Word breakdown')
            ->assertDontSee('Deep Meaning & Spiritual Nuances')
            ->assertDontSee($dua->meaning_explanation);

        $this->get(route('seerah', ['difficulty' => 'Easy']))
            ->assertOk()
            ->assertSee('Create an account to read the full Seerah')
            ->assertDontSee('Knowledge Check');

        $this->get(route('quran.history', ['difficulty' => 'Easy']))
            ->assertOk()
            ->assertSee('Create an account to read the full history')
            ->assertDontSee('Knowledge Check');

        $this->get(route('welcome', ['tab' => 'science']))
            ->assertOk()
            ->assertSee('Create an account to read the full verse data');
    }

    public function test_signed_in_readers_see_the_full_verse_analysis(): void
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
            'verse_count' => 1,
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

        $reader = User::factory()->create();
        $this->actingAs($reader)
            ->get(route('lens.verse', [1, 1]))
            ->assertOk()
            ->assertSee('Word-by-Word Analysis')
            ->assertDontSee('Create an account to read the full verse data');
    }

    public function test_saving_quizzing_books_and_circles_still_require_login(): void
    {
        $this->post(route('duas.store'), [])->assertRedirect(route('login'));
        $this->post(route('quiz.para'), [])->assertRedirect(route('login'));
        $this->get(route('home'))->assertRedirect(route('login'));
        $this->get(route('books.index'))->assertOk();
        $this->get(route('lectures.index'))->assertOk();
        $this->get(route('circles.index'))->assertRedirect(route('login'));
        $this->get(route('profile'))->assertRedirect(route('login'));
    }

    public function test_login_returns_the_reader_to_the_page_they_wanted(): void
    {
        $this->seed(DuaSeeder::class);
        $dua = Dua::where('slug', 'sayyid-al-istighfar')->first();
        $this->assertNotNull($dua);

        $this->get(route('duas.show', $dua->slug))->assertOk();

        User::factory()->create([
            'email' => 'reader@example.com',
            'password' => bcrypt('secret123'),
        ]);

        $this->postJson(route('login.password'), [
            'email' => 'reader@example.com',
            'password' => 'secret123',
        ])
            ->assertOk()
            ->assertJsonPath('redirect', route('duas.show', $dua->slug));
    }
}
