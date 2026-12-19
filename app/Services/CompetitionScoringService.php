<?php

namespace App\Services;

use App\Models\Competition;
use App\Models\CompetitionPointAward;
use App\Models\CompetitionUnlock;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class CompetitionScoringService
{
    public const APP_FEEDBACK = 'app_feedback';
    public const QURAN_REVIEW = 'quran_review';
    public const QURAN_VIDEO = 'quran_video';
    public const QURAN_CONNECTION = 'quran_connection';
    public const MOSQUE_ADDED = 'mosque_added';
    public const AFFILIATE_SIGNUP = 'affiliate_signup';
    public const DAILY_STREAK = 'daily_streak';
    public const STREAK_MILESTONE = 'streak_milestone';

    public const APP_FEEDBACK_POINTS = 80;
    public const QURAN_REVIEW_FEEDBACK_POINTS = 40;
    public const QURAN_REVIEW_VOTE_POINTS = 15;
    public const QURAN_VIDEO_POINTS = 30;
    public const QURAN_CONNECTION_POINTS = 15;
    public const MOSQUE_ADDED_POINTS = 25;
    public const AFFILIATE_SIGNUP_POINTS = 20;
    public const STREAK_MILESTONE_7_POINTS = 50;
    public const STREAK_MILESTONE_14_POINTS = 100;
    public const DAILY_REVIEW_LIMIT = 8;
    public const DAILY_QURAN_LIMIT = 15;
    public const DEFAULT_UNLOCK_POINTS = 250;
    public const DEFAULT_UNLOCK_STREAK = 7;
    public const FEEDBACK_MIN_LENGTH = 10;

    public const QURAN_ACTIONS = [
        self::QURAN_VIDEO,
        self::QURAN_CONNECTION,
    ];

    public function ready(): bool
    {
        try {
            return Schema::hasTable('competitions')
                && Schema::hasTable('competition_point_awards')
                && Schema::hasTable('competition_unlocks');
        } catch (\Throwable) {
            return false;
        }
    }

    public function live(): ?Competition
    {
        if (! $this->ready()) {
            return null;
        }

        $today = now()->toDateString();

        return Competition::query()
            ->where('is_active', true)
            ->whereDate('starts_at', '<=', $today)
            ->whereDate('ends_at', '>=', $today)
            ->orderBy('starts_at')
            ->first();
    }

    public function featured(): ?Competition
    {
        if (! $this->ready()) {
            return null;
        }

        $live = $this->live();
        if ($live) {
            return $live;
        }

        $upcoming = Competition::query()
            ->where('is_active', true)
            ->whereDate('starts_at', '>', now()->toDateString())
            ->orderBy('starts_at')
            ->first();
        if ($upcoming) {
            return $upcoming;
        }

        return Competition::query()
            ->where('is_active', true)
            ->orderByDesc('ends_at')
            ->first();
    }

    /**
     * @return Collection<int, Competition>
     */
    public function allOrdered(): Collection
    {
        if (! $this->ready()) {
            return collect();
        }

        return Competition::query()->orderBy('starts_at')->get();
    }

    public function forMosqueAdded(User $user, int $mosqueId): int
    {
        $competition = $this->live();
        if (! $competition) {
            return 0;
        }

        return $this->award(
            $competition,
            $user,
            self::MOSQUE_ADDED,
            'mosque_added:'.$mosqueId,
            self::MOSQUE_ADDED_POINTS
        );
    }

    public function forResearch(User $user, string $category, int $contributionId): int
    {
        $competition = $this->live();
        if (! $competition) {
            return 0;
        }

        $action = $category === 'video' ? self::QURAN_VIDEO : self::QURAN_CONNECTION;
        $points = $action === self::QURAN_VIDEO ? self::QURAN_VIDEO_POINTS : self::QURAN_CONNECTION_POINTS;

        return $this->award(
            $competition,
            $user,
            $action,
            'quran_contribution:'.$contributionId,
            $points
        );
    }

    public function forAffiliate(User $referrer, int $newUserId): int
    {
        $competition = $this->live();
        if (! $competition) {
            return 0;
        }

        return $this->award(
            $competition,
            $referrer,
            self::AFFILIATE_SIGNUP,
            'affiliate_signup:'.$newUserId,
            self::AFFILIATE_SIGNUP_POINTS
        );
    }

    public function forDailyStreak(User $user, string $date): int
    {
        $competition = $this->live();
        if (! $competition) {
            return 0;
        }

        $streakDays = $this->competitionStreakDays($user, $competition);
        $points = ContributionPoints::pointsForStreak(max(1, $streakDays));
        $awarded = $this->award(
            $competition,
            $user,
            self::DAILY_STREAK,
            'daily_streak:'.$user->id.':'.$date,
            $points
        );

        $this->awardStreakMilestones($competition, $user, $streakDays);

        return $awarded;
    }

    public function syncDailyStreak(User $user): int
    {
        if (! $user->id || $user->isChild()) {
            return 0;
        }

        $today = now()->toDateString();
        $lastDate = $user->last_streak_date instanceof \DateTimeInterface
            ? $user->last_streak_date->format('Y-m-d')
            : substr((string) $user->last_streak_date, 0, 10);
        $history = is_array($user->streak_history) ? $user->streak_history : [];
        $activeToday = $lastDate === $today;
        if (! $activeToday) {
            foreach ($history as $day) {
                if (substr((string) $day, 0, 10) === $today) {
                    $activeToday = true;
                    break;
                }
            }
        }
        if (! $activeToday) {
            return 0;
        }

        return $this->forDailyStreak($user, $today);
    }

    public function forAppFeedback(User $user, ?string $message): int
    {
        $competition = $this->live();
        if (! $competition) {
            return 0;
        }

        if (trim((string) $message) === '') {
            return 0;
        }

        return $this->award(
            $competition,
            $user,
            self::APP_FEEDBACK,
            'app_feedback:'.$user->id,
            self::APP_FEEDBACK_POINTS
        );
    }

    public function forReview(User $user, int $contributionId, ?string $feedback): int
    {
        $competition = $this->live();
        if (! $competition) {
            return 0;
        }

        $hasFeedback = mb_strlen(trim((string) $feedback)) >= self::FEEDBACK_MIN_LENGTH;
        $points = $hasFeedback ? self::QURAN_REVIEW_FEEDBACK_POINTS : self::QURAN_REVIEW_VOTE_POINTS;

        return $this->award(
            $competition,
            $user,
            self::QURAN_REVIEW,
            'quran_review:'.$user->id.':'.$contributionId,
            $points
        );
    }

    public function award(Competition $competition, User $user, string $action, string $source, int $points): int
    {
        $source = trim($source);
        if ($points <= 0 || $source === '' || ! $user->id || $user->isChild() || ! $this->ready()) {
            return 0;
        }
        if (! $competition->isLive()) {
            return 0;
        }

        try {
            return DB::transaction(function () use ($competition, $user, $action, $source, $points) {
                if (CompetitionPointAward::query()
                    ->where('competition_id', $competition->id)
                    ->where('source', $source)
                    ->exists()) {
                    return 0;
                }

                if (in_array($action, self::QURAN_ACTIONS, true)) {
                    $today = CompetitionPointAward::query()
                        ->where('competition_id', $competition->id)
                        ->where('user_id', $user->id)
                        ->whereIn('action', self::QURAN_ACTIONS)
                        ->where('created_at', '>=', now()->startOfDay())
                        ->count();
                    if ($today >= self::DAILY_QURAN_LIMIT) {
                        return 0;
                    }
                }

                if ($action === self::QURAN_REVIEW) {
                    $today = CompetitionPointAward::query()
                        ->where('competition_id', $competition->id)
                        ->where('user_id', $user->id)
                        ->where('action', self::QURAN_REVIEW)
                        ->where('created_at', '>=', now()->startOfDay())
                        ->count();
                    if ($today >= self::DAILY_REVIEW_LIMIT) {
                        return 0;
                    }
                }

                CompetitionPointAward::create([
                    'competition_id' => $competition->id,
                    'user_id' => $user->id,
                    'action' => $action,
                    'points' => $points,
                    'source' => $source,
                ]);

                $this->maybeUnlock($competition, $user->fresh() ?? $user);

                return $points;
            });
        } catch (UniqueConstraintViolationException) {
            return 0;
        } catch (\Throwable $e) {
            Log::warning('Competition points award failed: '.$e->getMessage());

            return 0;
        }
    }

    public function pointsFor(User $user, Competition $competition): int
    {
        if (! $this->ready() || ! $user->id) {
            return 0;
        }

        return (int) $this->awardsInWindow($competition)
            ->where('user_id', $user->id)
            ->sum('points');
    }

    public function competitionStreakDays(User $user, Competition $competition): int
    {
        $history = is_array($user->streak_history) ? $user->streak_history : [];
        $start = $competition->starts_at->toDateString();
        $end = min(now()->toDateString(), $competition->ends_at->toDateString());

        $days = [];
        foreach ($history as $day) {
            $day = substr((string) $day, 0, 10);
            if ($day >= $start && $day <= $end) {
                $days[$day] = true;
            }
        }

        $cursor = $end;
        if (! isset($days[$cursor])) {
            $yesterday = now()->subDay()->toDateString();
            if ($yesterday >= $start && $yesterday <= $end && isset($days[$yesterday])) {
                $cursor = $yesterday;
            } else {
                return 0;
            }
        }

        $count = 0;
        while ($cursor >= $start && isset($days[$cursor])) {
            $count++;
            $cursor = date('Y-m-d', strtotime($cursor.' -1 day'));
        }

        return $count;
    }

    public function isUnlocked(?User $user, Competition $competition): bool
    {
        if (! $user || ! $user->id || ! $this->ready()) {
            return false;
        }

        return CompetitionUnlock::query()
            ->where('competition_id', $competition->id)
            ->where('user_id', $user->id)
            ->exists();
    }

    public function maybeUnlock(Competition $competition, User $user): bool
    {
        if ($user->isChild() || ! $this->ready()) {
            return false;
        }

        if ($this->isUnlocked($user, $competition)) {
            return true;
        }

        $points = $this->pointsFor($user, $competition);
        $streak = $this->competitionStreakDays($user, $competition);
        $needPoints = (int) ($competition->unlock_points ?: self::DEFAULT_UNLOCK_POINTS);
        $needStreak = (int) ($competition->unlock_streak_days ?: self::DEFAULT_UNLOCK_STREAK);

        if ($points < $needPoints || $streak < $needStreak) {
            return false;
        }

        try {
            CompetitionUnlock::query()->firstOrCreate(
                [
                    'competition_id' => $competition->id,
                    'user_id' => $user->id,
                ],
                ['unlocked_at' => now()]
            );
        } catch (\Throwable $e) {
            Log::warning('Competition unlock failed: '.$e->getMessage());

            return $this->isUnlocked($user, $competition);
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function progressFor(?User $user, Competition $competition): array
    {
        if ($user) {
            $this->syncDailyStreak($user);
            $user = $user->fresh() ?? $user;
        }

        $points = $user ? $this->pointsFor($user, $competition) : 0;
        $streak = $user ? $this->competitionStreakDays($user, $competition) : 0;
        $needPoints = (int) ($competition->unlock_points ?: self::DEFAULT_UNLOCK_POINTS);
        $needStreak = (int) ($competition->unlock_streak_days ?: self::DEFAULT_UNLOCK_STREAK);
        $unlocked = $user ? $this->maybeUnlock($competition, $user) : false;

        $reward = [
            'title' => $competition->reward_title ?: ($competition->season === 'ramadan' ? 'Ramadan planner' : 'New Year planner'),
            'ready' => $competition->rewardReady(),
            'url' => null,
            'promo_code' => null,
        ];

        if ($unlocked && $user && ! $user->isChild()) {
            $reward['url'] = $competition->reward_url ?: null;
            $reward['promo_code'] = $competition->reward_promo_code ?: null;
        }

        return [
            'points' => $points,
            'streak_days' => $streak,
            'unlock_points' => $needPoints,
            'unlock_streak_days' => $needStreak,
            'unlocked' => $unlocked,
            'reward' => $reward,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function leaderboard(Competition $competition, int $limit = 10): array
    {
        if (! $this->ready()) {
            return [];
        }

        $rows = $this->awardsInWindow($competition)
            ->select('user_id', DB::raw('SUM(points) as competition_points'))
            ->groupBy('user_id')
            ->orderByDesc('competition_points')
            ->limit(max($limit * 3, $limit))
            ->get();

        $users = User::query()
            ->publicRanking()
            ->whereIn('id', $rows->pluck('user_id'))
            ->get()
            ->keyBy('id');

        $board = [];
        $rank = 1;
        foreach ($rows as $row) {
            $user = $users->get($row->user_id);
            if (! $user) {
                continue;
            }
            $board[] = [
                'rank' => $rank,
                'user_id' => (int) $user->id,
                'name' => $user->display_name ?: $user->name ?: 'Seeker',
                'points' => (int) $row->competition_points,
            ];
            $rank++;
            if (count($board) >= $limit) {
                break;
            }
        }

        return $board;
    }

    public function rankFor(?User $user, Competition $competition): int
    {
        if (! $user || $user->isChild()) {
            return 0;
        }

        $points = $this->pointsFor($user, $competition);
        if ($points <= 0) {
            return 0;
        }

        $higher = $this->awardsInWindow($competition)
            ->select('user_id', DB::raw('SUM(points) as competition_points'))
            ->groupBy('user_id')
            ->having('competition_points', '>', $points)
            ->get()
            ->pluck('user_id');

        if ($higher->isEmpty()) {
            return 1;
        }

        $eligible = User::query()->publicRanking()->whereIn('id', $higher)->count();

        return $eligible + 1;
    }

    /**
     * @return array<string, mixed>
     */
    public function present(Competition $competition, ?User $user = null, int $boardLimit = 10): array
    {
        $progress = $this->progressFor($user, $competition);

        return [
            'id' => $competition->id,
            'slug' => $competition->slug,
            'title' => $competition->title,
            'season' => $competition->season,
            'status' => $competition->statusLabel(),
            'starts_at' => $competition->starts_at?->toIso8601String(),
            'ends_at' => $competition->ends_at?->toIso8601String(),
            'is_live' => $competition->isLive(),
            'is_upcoming' => $competition->isUpcoming(),
            'is_ended' => $competition->isEnded(),
            'progress' => $progress,
            'rank' => $user ? $this->rankFor($user, $competition) : 0,
            'leaderboard' => $this->leaderboard($competition, $boardLimit),
            'scoring' => $this->scoringTable(),
            'scoring_note' => $this->scoringNote($competition),
        ];
    }

    public function scoringNote(Competition $competition): string
    {
        if ($competition->isUpcoming()) {
            return 'Competition points start on '.$competition->starts_at->format('j M Y').'. Tasks completed before then do not add season points.';
        }
        if ($competition->isEnded()) {
            return 'This season has ended. New tasks no longer add competition points.';
        }

        return 'Only points earned from '.$competition->starts_at->format('j M Y').' through '.$competition->ends_at->format('j M Y').' count for this competition.';
    }

    public function awardNote(int $awarded): string
    {
        if ($awarded > 0) {
            return ' You earned '.$awarded.' competition points.';
        }

        $featured = $this->featured();
        if ($featured && $featured->isUpcoming()) {
            return ' Competition points start on '.$featured->starts_at->format('j M Y').'.';
        }

        return '';
    }

    /**
     * @return list<array{key: string, action: string, points: string}>
     */
    public function scoringTable(): array
    {
        return [
            ['key' => 'app_feedback', 'action' => 'App feedback with a message', 'points' => (string) self::APP_FEEDBACK_POINTS.' once'],
            ['key' => 'quran_review_feedback', 'action' => 'Quran review with written feedback', 'points' => (string) self::QURAN_REVIEW_FEEDBACK_POINTS],
            ['key' => 'quran_review_vote', 'action' => 'Quran review, vote only', 'points' => (string) self::QURAN_REVIEW_VOTE_POINTS],
            ['key' => 'quran_video', 'action' => 'Quran video contribution', 'points' => (string) self::QURAN_VIDEO_POINTS],
            ['key' => 'quran_connection', 'action' => 'Other Quran contribution', 'points' => (string) self::QURAN_CONNECTION_POINTS],
            ['key' => 'mosque_added', 'action' => 'Add a mosque', 'points' => (string) self::MOSQUE_ADDED_POINTS],
            ['key' => 'affiliate_signup', 'action' => 'Affiliate signup', 'points' => (string) self::AFFILIATE_SIGNUP_POINTS],
            ['key' => 'daily_streak', 'action' => 'Daily streak', 'points' => '5 to 30'],
            ['key' => 'streak_milestone_7', 'action' => '7-day streak bonus', 'points' => (string) self::STREAK_MILESTONE_7_POINTS],
            ['key' => 'streak_milestone_14', 'action' => '14-day streak bonus', 'points' => (string) self::STREAK_MILESTONE_14_POINTS],
        ];
    }

    public function taskUrl(string $key, ?string $competitionSlug = null): string
    {
        return match ($key) {
            'app_feedback' => ($competitionSlug
                ? route('competitions.show', $competitionSlug)
                : route('competitions.index')).'?feedback=1',
            'quran_review_feedback', 'quran_review_vote' => route('research.contributions.index', ['tab' => 'pending']),
            'quran_video' => route('research.contributions.create', ['category' => 'video']),
            'quran_connection' => route('research.contributions.create', ['category' => 'other']),
            'mosque_added' => 'https://play.google.com/store/apps/details?id=com.asloobulhayat.eternalecho',
            'affiliate_signup' => auth()->check()
                ? (($competitionSlug ? route('competitions.show', $competitionSlug) : route('competitions.index')).'#invite-friends')
                : route('login', ['next' => ($competitionSlug ? '/competitions/'.$competitionSlug : '/competitions').'#invite-friends']),
            'daily_streak', 'streak_milestone_7', 'streak_milestone_14' => auth()->check()
                ? route('home')
                : route('login', ['next' => '/dashboard']),
            default => route('competitions.index'),
        };
    }

    private function awardsInWindow(Competition $competition)
    {
        return CompetitionPointAward::query()
            ->where('competition_id', $competition->id)
            ->where('created_at', '>=', $competition->windowStartsAt())
            ->where('created_at', '<=', $competition->windowEndsAt());
    }

    private function awardStreakMilestones(Competition $competition, User $user, int $streakDays): void
    {
        if ($streakDays >= 7) {
            $this->award(
                $competition,
                $user,
                self::STREAK_MILESTONE,
                'streak_milestone_7:'.$user->id,
                self::STREAK_MILESTONE_7_POINTS
            );
        }
        if ($streakDays >= 14) {
            $this->award(
                $competition,
                $user,
                self::STREAK_MILESTONE,
                'streak_milestone_14:'.$user->id,
                self::STREAK_MILESTONE_14_POINTS
            );
        }
    }
}
