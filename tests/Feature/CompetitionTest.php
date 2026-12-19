<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\CompetitionPointAward;
use App\Models\QuranResearchContribution;
use App\Models\User;
use App\Services\CompetitionScoringService;
use App\Services\MosqueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CompetitionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_seeded_competitions_are_listed_for_guests(): void
    {
        $this->get(route('competitions.index'))
            ->assertOk()
            ->assertSee('New Year 2027 Competition')
            ->assertSee('Ramadan 1448 Competition');

        $this->get(route('competitions.show', 'new-year-2027'))
            ->assertOk()
            ->assertSee('How to earn points')
            ->assertSee('Quran video contribution')
            ->assertSee(route('research.contributions.index', ['tab' => 'pending']), false)
            ->assertSee('feedback=1', false)
            ->assertSee('category=video', false)
            ->assertSee('category=other', false)
            ->assertSee('next=', false)
            ->assertSee('Starts in')
            ->assertSee('Tasks completed before then do not add season points.')
            ->assertDontSee('SECRETCODE');
    }

    public function test_hub_shows_winners_after_a_season_ends(): void
    {
        Carbon::setTestNow(Carbon::parse('2027-01-16 10:00:00'));
        $winner = User::factory()->create(['name' => 'Season Winner']);
        $competition = Competition::where('slug', 'new-year-2027')->firstOrFail();
        CompetitionPointAward::create([
            'competition_id' => $competition->id,
            'user_id' => $winner->id,
            'action' => 'app_feedback',
            'points' => 80,
            'source' => 'ended_winner:'.$winner->id,
        ]);
        CompetitionPointAward::where('source', 'ended_winner:'.$winner->id)->update([
            'created_at' => '2026-12-22 10:00:00',
            'updated_at' => '2026-12-22 10:00:00',
        ]);

        $this->get(route('competitions.index'))
            ->assertOk()
            ->assertSee('New Year 2027 Competition winners')
            ->assertSee('Season Winner')
            ->assertSee('Ramadan 1448 Competition');
    }

    public function test_mosque_video_feedback_and_review_award_competition_points_during_live_window(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00'));

        $author = User::factory()->create(['created_at' => now()->subDays(3)]);
        $reviewer = User::factory()->create(['created_at' => now()->subDays(3)]);
        $scoring = app(CompetitionScoringService::class);
        $competition = Competition::where('slug', 'new-year-2027')->firstOrFail();

        $added = app(MosqueService::class)->create($author, [
            'name' => 'Masjid Competition',
            'latitude' => 24.9204,
            'longitude' => 67.0932,
            'fajr_time' => '05:10',
        ]);
        $this->assertFalse($added['duplicate']);

        $this->actingAs($author)->post(route('research.contributions.store'), [
            'title' => 'Competition video',
            'surah_number' => 1,
            'verse_number' => 1,
            'category' => 'video',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'description' => 'A short tafsir clip.',
        ])->assertRedirect();

        $this->actingAs($author)->post(route('research.contributions.store'), [
            'title' => 'Competition note',
            'surah_number' => 1,
            'verse_number' => 2,
            'category' => 'tafsir',
            'description' => 'A written connection for this verse.',
        ])->assertRedirect();

        $this->actingAs($reviewer)->postJson(route('app-feedback.store'), [
            'rating' => 5,
            'message' => 'The competition page is clear and useful.',
        ])->assertOk();

        $contribution = QuranResearchContribution::where('title', 'Competition video')->firstOrFail();
        $this->actingAs($reviewer)->post(route('research.contributions.review', $contribution->id), [
            'vote' => 'approve',
            'feedback' => 'This video is accurate and well sourced.',
        ])->assertRedirect();

        $this->assertGreaterThanOrEqual(
            CompetitionScoringService::MOSQUE_ADDED_POINTS
                + CompetitionScoringService::QURAN_VIDEO_POINTS
                + CompetitionScoringService::QURAN_CONNECTION_POINTS,
            $scoring->pointsFor($author->fresh(), $competition)
        );
        $this->assertTrue(
            CompetitionPointAward::where('competition_id', $competition->id)
                ->where('user_id', $author->id)
                ->where('action', CompetitionScoringService::QURAN_VIDEO)
                ->where('points', CompetitionScoringService::QURAN_VIDEO_POINTS)
                ->exists()
        );
        $this->assertSame(
            CompetitionScoringService::APP_FEEDBACK_POINTS
                + CompetitionScoringService::QURAN_REVIEW_FEEDBACK_POINTS,
            $scoring->pointsFor($reviewer->fresh(), $competition)
        );
        $this->assertGreaterThan(
            CompetitionScoringService::QURAN_CONNECTION_POINTS,
            CompetitionScoringService::QURAN_VIDEO_POINTS
        );
    }

    public function test_actions_outside_the_live_window_do_not_award_competition_points(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 10:00:00'));
        $user = User::factory()->create();
        $competition = Competition::where('slug', 'new-year-2027')->firstOrFail();

        app(MosqueService::class)->create($user, [
            'name' => 'Masjid Before Season',
            'latitude' => 24.8607,
            'longitude' => 67.0011,
        ]);

        $this->assertSame(0, app(CompetitionScoringService::class)->pointsFor($user->fresh(), $competition));
        $this->assertSame(0, app(CompetitionScoringService::class)->forAppFeedback($user->fresh(), 'perfect'));

        CompetitionPointAward::create([
            'competition_id' => $competition->id,
            'user_id' => $user->id,
            'action' => 'mosque_added',
            'points' => 25,
            'source' => 'before_start:'.$user->id,
        ]);
        CompetitionPointAward::where('source', 'before_start:'.$user->id)->update([
            'created_at' => '2026-12-19 10:00:00',
            'updated_at' => '2026-12-19 10:00:00',
        ]);

        $this->assertSame(0, app(CompetitionScoringService::class)->pointsFor($user->fresh(), $competition));
        $this->assertCount(0, app(CompetitionScoringService::class)->leaderboard($competition, 10));
    }

    public function test_points_taken_on_the_start_date_count_for_the_competition(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-20 00:30:00'));
        $user = User::factory()->create();
        $competition = Competition::where('slug', 'new-year-2027')->firstOrFail();

        app(MosqueService::class)->create($user, [
            'name' => 'Masjid On Start Date',
            'latitude' => 24.8607,
            'longitude' => 67.0011,
        ]);

        $this->assertGreaterThanOrEqual(
            CompetitionScoringService::MOSQUE_ADDED_POINTS,
            app(CompetitionScoringService::class)->pointsFor($user->fresh(), $competition)
        );
        $this->assertTrue($competition->fresh()->isLive());
        $this->assertSame(
            CompetitionScoringService::APP_FEEDBACK_POINTS,
            app(CompetitionScoringService::class)->forAppFeedback($user->fresh(), 'perfect')
        );
    }

    public function test_streak_checked_in_before_start_scores_once_the_season_is_live(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-19 09:00:00'));
        $user = User::factory()->create();
        $competition = Competition::where('slug', 'new-year-2027')->firstOrFail();

        app(\App\Services\DailyEngagementService::class)
            ->record($user->fresh(), \App\Models\UserDailyEngagement::ACTIVITY_QUIZ);

        $this->assertSame(0, app(CompetitionScoringService::class)->pointsFor($user->fresh(), $competition));

        $competition->update(['starts_at' => '2026-12-19 00:00:00']);
        $progress = app(CompetitionScoringService::class)->progressFor($user->fresh(), $competition->fresh());

        $this->assertGreaterThanOrEqual(5, $progress['points']);
        $this->assertSame(1, $progress['streak_days']);
        $this->assertTrue(
            CompetitionPointAward::where('competition_id', $competition->id)
                ->where('source', 'daily_streak:'.$user->id.':2026-12-19')
                ->exists()
        );
    }

    public function test_streak_awards_daily_points_and_seven_day_bonus(): void
    {
        $user = User::factory()->create();
        $scoring = app(CompetitionScoringService::class);
        $competition = Competition::where('slug', 'new-year-2027')->firstOrFail();

        foreach (range(0, 6) as $offset) {
            $day = Carbon::parse('2026-12-20')->addDays($offset);
            Carbon::setTestNow($day->copy()->setTime(9, 0));
            app(\App\Services\DailyEngagementService::class)
                ->record($user->fresh(), \App\Models\UserDailyEngagement::ACTIVITY_QUIZ);
        }

        $user->refresh();
        $this->assertSame(7, $scoring->competitionStreakDays($user, $competition));
        $this->assertGreaterThanOrEqual(
            CompetitionScoringService::STREAK_MILESTONE_7_POINTS,
            $scoring->pointsFor($user, $competition)
        );
        $this->assertTrue(
            CompetitionPointAward::where('competition_id', $competition->id)
                ->where('source', 'streak_milestone_7:'.$user->id)
                ->exists()
        );
    }

    public function test_planner_unlocks_at_250_points_and_seven_day_streak_and_hides_promo_until_then(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-26 12:00:00'));
        $competition = Competition::where('slug', 'new-year-2027')->firstOrFail();
        $competition->update([
            'reward_url' => 'https://example.com/new-year-planner',
            'reward_promo_code' => 'SECRETCODE',
        ]);

        $user = User::factory()->create([
            'streak_count' => 7,
            'longest_streak' => 7,
            'last_streak_date' => '2026-12-26',
            'streak_history' => [
                '2026-12-20', '2026-12-21', '2026-12-22', '2026-12-23',
                '2026-12-24', '2026-12-25', '2026-12-26',
            ],
        ]);

        $this->actingAs($user)
            ->get(route('competitions.show', $competition->slug))
            ->assertOk()
            ->assertDontSee('SECRETCODE')
            ->assertSee('Reach 250 points');

        CompetitionPointAward::create([
            'competition_id' => $competition->id,
            'user_id' => $user->id,
            'action' => 'app_feedback',
            'points' => 250,
            'source' => 'test_unlock:'.$user->id,
        ]);

        $this->actingAs($user)
            ->get(route('competitions.show', $competition->slug))
            ->assertOk()
            ->assertSee('SECRETCODE')
            ->assertSee('https://example.com/new-year-planner');
    }

    public function test_child_accounts_do_not_earn_or_rank(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00'));
        $child = User::factory()->create(['account_kind' => 'child']);
        $adult = User::factory()->create();
        $competition = Competition::where('slug', 'new-year-2027')->firstOrFail();
        $scoring = app(CompetitionScoringService::class);

        $this->assertSame(0, $scoring->forAppFeedback($child, 'This is a long enough feedback note.'));

        CompetitionPointAward::create([
            'competition_id' => $competition->id,
            'user_id' => $adult->id,
            'action' => 'mosque_added',
            'points' => 25,
            'source' => 'adult_rank:'.$adult->id,
        ]);
        CompetitionPointAward::create([
            'competition_id' => $competition->id,
            'user_id' => $child->id,
            'action' => 'mosque_added',
            'points' => 99,
            'source' => 'child_rank:'.$child->id,
        ]);

        $board = $scoring->leaderboard($competition, 10);
        $this->assertCount(1, $board);
        $this->assertSame($adult->id, $board[0]['user_id']);
    }

    public function test_admin_can_update_dates_reward_and_thresholds(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $competition = Competition::where('slug', 'ramadan-1448')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.competitions.update', $competition), [
                'title' => 'Ramadan 1448 Competition',
                'starts_at' => '2027-02-09 00:00:00',
                'ends_at' => '2027-03-10 23:59:59',
                'is_active' => '1',
                'reward_title' => 'Ramadan planner',
                'reward_url' => 'https://example.com/ramadan-planner',
                'reward_promo_code' => 'RAMADAN27',
                'unlock_points' => 250,
                'unlock_streak_days' => 7,
            ])
            ->assertRedirect();

        $competition->refresh();
        $this->assertSame('2027-02-09', $competition->starts_at->toDateString());
        $this->assertSame('RAMADAN27', $competition->reward_promo_code);
        $this->assertSame('https://example.com/ramadan-planner', $competition->reward_url);
    }

    public function test_leaderboard_orders_by_competition_points(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 10:00:00'));
        $competition = Competition::where('slug', 'new-year-2027')->firstOrFail();
        $first = User::factory()->create(['name' => 'First Place']);
        $second = User::factory()->create(['name' => 'Second Place']);

        CompetitionPointAward::create([
            'competition_id' => $competition->id,
            'user_id' => $second->id,
            'action' => 'quran_video',
            'points' => 30,
            'source' => 'board_second',
        ]);
        CompetitionPointAward::create([
            'competition_id' => $competition->id,
            'user_id' => $first->id,
            'action' => 'app_feedback',
            'points' => 80,
            'source' => 'board_first',
        ]);

        $board = app(CompetitionScoringService::class)->leaderboard($competition, 10);
        $this->assertSame($first->id, $board[0]['user_id']);
        $this->assertSame($second->id, $board[1]['user_id']);

        $this->get(route('competitions.show', $competition->slug))
            ->assertOk()
            ->assertSee('First Place')
            ->assertSee('Second Place');
    }

    public function test_signed_in_scoring_tasks_open_matching_activities(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('competitions.show', 'new-year-2027'))
            ->assertOk()
            ->assertSee(route('home'), false)
            ->assertSee('#invite-friends', false)
            ->assertSee(route('research.contributions.create', ['category' => 'video']), false)
            ->assertSee(route('research.contributions.create', ['category' => 'other']), false);
    }

    public function test_guest_review_and_contribute_tasks_return_after_login(): void
    {
        $this->get(route('research.contributions.index', ['tab' => 'pending']))
            ->assertRedirect(route('login'));
        $this->assertStringContainsString('tab=pending', (string) session('url.intended'));

        $this->get(route('research.contributions.create', ['category' => 'video']))
            ->assertRedirect(route('login'));
        $this->assertStringContainsString('category=video', (string) session('url.intended'));

        $this->get(route('login', ['next' => '/competitions/new-year-2027#invite-friends']))
            ->assertOk();
        $this->assertStringContainsString('/competitions/new-year-2027', (string) session('url.intended'));
    }
}
