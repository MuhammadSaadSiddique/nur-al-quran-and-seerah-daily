<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\KidsGames;
use Tests\TestCase;

class KidsGamesTest extends TestCase
{
    public function test_shelf_lists_every_game(): void
    {
        $games = KidsGames::all();

        $this->assertCount(31, $games);
        $this->assertSame(array_unique(array_column($games, 'slug')), array_column($games, 'slug'));

        $this->get(route('kids.index'))
            ->assertOk()
            ->assertSee('Islamic games for kids')
            ->assertSee('Kids games')
            ->assertSee('games for kids');

        $this->get(route('lens.landing'))
            ->assertOk()
            ->assertSee('Islamic games for kids')
            ->assertSee(route('kids.index'), false);

        $this->get(route('llms'))
            ->assertOk()
            ->assertSee('Islamic games for kids')
            ->assertSee('games for kids');

        $response = $this->actingAs($this->child())->get(route('kids.index'));
        $response->assertOk();
        $response->assertSee('Kids games');

        foreach ($games as $game) {
            $response->assertSee($game['title']);
            $response->assertSee('/kids/'.$game['slug'], false);
        }
    }

    public function test_each_game_opens(): void
    {
        foreach (KidsGames::all() as $game) {
            $this->actingAs($this->child())->get(route('kids.play', $game['slug']))
                ->assertOk()
                ->assertSee($game['title'])
                ->assertSee($game['blurb'])
                ->assertSee('kidsPlay', false);
        }
    }

    public function test_unknown_game_is_not_found(): void
    {
        $this->get('/kids/not-a-game')->assertNotFound();
        $this->actingAs($this->child())->get('/kids/not-a-game')->assertNotFound();
    }

    private function child(): User
    {
        return User::factory()->make(['account_kind' => 'child']);
    }

    public function test_letter_qaida_and_order_banks_stay_accurate(): void
    {
        $letters = KidsGames::letters();
        $this->assertCount(28, $letters);
        $this->assertSame('Alif', $letters[0]['name']);
        $this->assertSame('Ya', $letters[array_key_last($letters)]['name']);

        $names = array_column($letters, 'name');
        $this->assertLessThan(array_search('Heh', $names, true), array_search('Waw', $names, true));

        $heavy = array_values(array_map(
            fn ($letter) => $letter['name'],
            array_filter($letters, fn ($letter) => $letter['heavy'] === true)
        ));
        $this->assertSame(['Kha', 'Sad', 'Dad', 'Taw', 'Zaw', 'Ghain', 'Qaf'], $heavy);
        $this->assertNull($letters[array_search('Ra', $names, true)]['heavy']);
        $this->assertNull($letters[array_search('Lam', $names, true)]['heavy']);

        $this->assertSame(
            ['Wash the hands', 'Rinse the mouth', 'Rinse the nose', 'Wash the face', 'Wash the arms', 'Wipe the head', 'Wash the feet'],
            array_column(KidsGames::wudu(), 'name')
        );
        $salah = array_column(KidsGames::salah(), 'name');
        $this->assertSame('Takbir', $salah[0]);
        $this->assertSame('Salam', $salah[array_key_last($salah)]);

        $numbers = array_column(KidsGames::surahs(), 'number');
        $sorted = $numbers;
        sort($sorted);
        $this->assertSame($sorted, $numbers);
        $this->assertSame(105, $numbers[0]);
        $this->assertSame(114, $numbers[array_key_last($numbers)]);

        $this->assertSame(
            ['Muharram', 'Safar', 'Rabi al-Awwal', 'Rabi al-Thani', 'Jumada al-Ula', 'Jumada al-Akhirah', 'Rajab', "Sha'ban", 'Ramadan', 'Shawwal', "Dhul Qa'dah", 'Dhul Hijjah'],
            array_column(KidsGames::months(), 'name')
        );

        $joins = KidsGames::payload('join-the-letters')['bank']['joins'];
        $this->assertNotEmpty($joins);
        foreach ($joins as $row) {
            $this->assertGreaterThanOrEqual(2, count($row['parts']));
            $this->assertNotContains($row['joined'], $row['decoys']);
        }

        $race = KidsGames::payload('quiz-race')['bank']['items'];
        $this->assertNotEmpty(array_filter($race, fn ($item) => $item['answer'] === true));
        $this->assertNotEmpty(array_filter($race, fn ($item) => $item['answer'] === false));

        $prophets = KidsGames::payload('prophet-stories')['bank']['items'];
        $muhammad = array_values(array_filter($prophets, fn ($item) => $item['id'] === 'muhammad'))[0];
        $this->assertStringContainsString('blessings', $muhammad['honorific']);

        $this->assertSame(
            ['Fajr', 'Zuhr', 'Asr', 'Maghrib', 'Isha'],
            array_column(KidsGames::prayers(), 'name')
        );
        $this->assertSame(
            ['Shahadah', 'Salah', 'Zakat', 'Sawm', 'Hajj'],
            array_column(KidsGames::pillars(), 'name')
        );
        $steps = KidsGames::seerahSteps();
        $this->assertSame('Born in Makkah', $steps[0][0]['name']);
        $this->assertSame('Entered Madinah', $steps[1][2]['name']);

        $madd = KidsGames::payload('long-or-short')['bank']['madd'];
        $this->assertNotEmpty(array_filter($madd, fn ($row) => $row['long'] === true));
        $this->assertNotEmpty(array_filter($madd, fn ($row) => $row['long'] === false));

        $bouncers = array_values(array_map(
            fn ($row) => $row['name'],
            array_filter(KidsGames::payload('bounce-letters')['bank']['qalqalah'], fn ($row) => $row['bounce'] === true)
        ));
        sort($bouncers);
        $this->assertSame(['Ba', 'Dal', 'Jeem', 'Qaf', 'Taw'], $bouncers);

        $this->assertSame(['An', 'In', 'Un'], array_column(KidsGames::payload('an-in-un')['bank']['tanween'], 'name'));
        $numbers = KidsGames::payload('arabic-numbers')['bank']['numbers'];
        $this->assertSame(['١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '١٠'], array_column($numbers, 'glyph'));

        $letterIds = array_column($letters, 'id');
        foreach (KidsGames::payload('lookalike-family')['bank']['families'] as $family) {
            $this->assertGreaterThanOrEqual(2, count($family['ids']));
            $this->assertSame($family['ids'], array_values(array_unique($family['ids'])));
            foreach ($family['ids'] as $id) {
                $this->assertContains($id, $letterIds);
            }
        }

        $manners = KidsGames::payload('manners-race')['bank']['items'];
        $this->assertNotEmpty(array_filter($manners, fn ($item) => $item['answer'] === true));
        $this->assertNotEmpty(array_filter($manners, fn ($item) => $item['answer'] === false));

        $fil = array_values(array_filter(KidsGames::payload('surah-meanings')['bank']['items'], fn ($item) => $item['id'] === 'fil'))[0];
        $this->assertSame('The Elephant', $fil['english']);

        $seerah = KidsGames::payload('seerah-path')['bank']['items'];
        foreach ($seerah as $item) {
            $this->assertStringContainsString('peace and blessings be upon him', $item['why']);
        }

        foreach (KidsGames::all() as $game) {
            $payload = KidsGames::payload($game['slug']);
            if ($game['type'] === 'sequence' && $game['style'] !== 'train') {
                $this->assertCount($game['rounds'], $payload['bank']['sequences'], $game['slug']);
            }
            if (in_array($game['type'], ['choice', 'race'], true)) {
                $this->assertGreaterThanOrEqual($game['rounds'], count($payload['bank']['items']), $game['slug']);
            }
        }
    }
}
