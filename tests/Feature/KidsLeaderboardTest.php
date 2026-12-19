<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\KidsGames;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KidsLeaderboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_child_profile_and_fastest_time_join_the_leaderboard(): void
    {
        $this->postJson('/api/kids/player', [])->assertStatus(422);

        $created = $this->postJson('/api/kids/player', [
            'name' => 'Aisha',
            'age' => 7,
            'class_name' => '3',
        ])->assertOk();

        $token = $created->json('token');
        $this->assertSame(48, strlen($token));
        $this->assertSame('Class 3', $created->json('class_label'));

        $this->postJson('/api/kids/player', [
            'name' => 'Ali 2',
            'age' => 8,
            'class_name' => 'Family',
        ])->assertOk()->assertJsonPath('name', 'Ali 2');

        $this->postJson('/api/kids/score', [
            'token' => $token,
            'game' => 'balloon-pop',
            'time_ms' => 20000,
            'stars' => 3,
            'score' => 5,
        ])->assertOk()->assertJson(['saved' => true, 'best' => true, 'rank' => 1]);

        $this->postJson('/api/kids/score', [
            'token' => $token,
            'game' => 'balloon-pop',
            'time_ms' => 30000,
            'stars' => 3,
            'score' => 5,
        ])->assertOk()->assertJson(['saved' => true, 'best' => false, 'rank' => 1, 'time_ms' => 20000]);

        $this->postJson('/api/kids/score', [
            'token' => $token,
            'game' => 'balloon-pop',
            'time_ms' => 500,
            'stars' => 3,
            'score' => 5,
        ])->assertStatus(422);

        $this->postJson('/api/kids/score', [
            'token' => $token,
            'game' => 'balloon-pop',
            'time_ms' => 8000,
            'stars' => 0,
            'score' => 0,
        ])->assertOk()->assertJson(['saved' => false]);

        $this->actingAs($this->child())->get(route('kids.leaderboard', ['game' => 'balloon-pop']))
            ->assertOk()
            ->assertSee('Aisha')
            ->assertSee('Class 3')
            ->assertSee(KidsGames::formatTime(20000));

        $this->getJson('/api/kids/leaderboard?game=balloon-pop')
            ->assertOk()
            ->assertJsonPath('rows.0.name', 'Aisha')
            ->assertJsonPath('rows.0.time_ms', 20000);
    }

    public function test_kids_pages_ask_for_the_child_and_offer_a_picture(): void
    {
        $this->actingAs($this->child())->get(route('kids.index'))
            ->assertOk()
            ->assertSee('Playing as')
            ->assertSee('Fastest times');

        $this->actingAs($this->child())->get(route('kids.play', 'balloon-pop'))
            ->assertOk()
            ->assertSee('Save picture')
            ->assertSee('Share')
            ->assertSee('Fastest times');
    }

    private function child(): User
    {
        return User::factory()->create([
            'account_kind' => 'child',
            'password' => Hash::make('1234'),
        ]);
    }
}
