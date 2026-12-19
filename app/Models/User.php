<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Attributes set via forceFill on create (never mass-assignable from request fill).
     */
    private const FORCE_FILL_ON_CREATE = [
        'is_admin',
        'is_researcher',
        'quran_access_token',
        'quran_refresh_token',
        'expert_category_id',
        'affiliate_code',
        'referred_by',
        'total_score',
        'contribution_points',
        'reward_points',
        'total_questions',
        'seerah_read_count',
        'quran_history_read_count',
        'seerah_quiz_count',
        'completed_paras',
        'para_mastery',
        'difficulty_stats',
        'bookmarked_questions',
        'seerah_quiz_best_score',
        'account_kind',
        'child_age',
        'managed_by_user_id',
        'email_verified_at',
        'streak_count',
        'longest_streak',
        'last_streak_date',
        'streak_history',
    ];

    /**
     * Create a user, applying non-fillable fields via forceFill.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function create(array $attributes = []): static
    {
        $forced = Arr::only($attributes, self::FORCE_FILL_ON_CREATE);
        $attributes = Arr::except($attributes, self::FORCE_FILL_ON_CREATE);

        $defaults = static::newAccountDefaults(
            (string) ($attributes['email'] ?? ''),
            isset($attributes['name']) ? (string) $attributes['name'] : null
        );

        /** @var static $user */
        $user = new static();
        $user->forceFill(array_merge($defaults, $attributes, $forced));
        $user->save();

        return $user;
    }

    protected $fillable = [
        'name',
        'display_name',
        'email',
        'password',
        'quran_user_id',
        // Role flags, tokens, scores, and expert category are NOT fillable.
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'quran_access_token',
        'quran_refresh_token',
    ];

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->account_kind === 'child') {
                $user->is_admin = false;
                $user->is_researcher = false;
            }
        });

        static::saving(function (User $user) {
            if (! $user->isDirty('is_admin') && ! $user->isDirty('is_researcher')) {
                return;
            }

            // Allow factories, seeders, artisan, and tests to set roles.
            if (app()->runningInConsole() || app()->runningUnitTests()) {
                return;
            }

            $actor = Auth::user();
            if ($actor && $actor->is_admin) {
                return;
            }

            if ($user->isDirty('is_admin')) {
                $user->is_admin = (bool) $user->getOriginal('is_admin');
            }
            if ($user->isDirty('is_researcher')) {
                $user->is_researcher = (bool) $user->getOriginal('is_researcher');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_streak_date' => 'date',
            'streak_history' => 'array',
            'completed_paras' => 'array',
            'para_mastery' => 'array',
            'difficulty_stats' => 'array',
            'bookmarked_questions' => 'array',
            'seerah_quiz_best_score' => 'array',
            'is_admin' => 'boolean',
            'is_researcher' => 'boolean',
            'expert_category_id' => 'integer',
            'contribution_points' => 'integer',
            'reward_points' => 'integer',
            'child_age' => 'integer',
        ];
    }

    public function pointAwards()
    {
        return $this->hasMany(UserPointAward::class);
    }

    public function managedBy()
    {
        return $this->belongsTo(self::class, 'managed_by_user_id');
    }

    public function managedChildren()
    {
        return $this->hasMany(self::class, 'managed_by_user_id');
    }

    public function circleMemberships()
    {
        return $this->hasMany(CircleMember::class);
    }

    public function bookMemberships()
    {
        return $this->hasMany(BookMembership::class);
    }

    public function isChild(): bool
    {
        return $this->account_kind === 'child';
    }

    /**
     * little is 4–7, growing is 8–12, teen is 13–16.
     * A child with no age yet stays on the 8–12 shelf.
     */
    public function kidsBand(): string
    {
        $age = $this->child_age;
        if ($age === null) {
            return 'growing';
        }
        $age = (int) $age;
        if ($age <= 7) {
            return 'little';
        }
        if ($age >= 13) {
            return 'teen';
        }

        return 'growing';
    }

    public function publicLabel(): string
    {
        $name = trim((string) ($this->display_name ?: $this->name));
        if ($name !== '') {
            return $name;
        }

        if ($this->isChild()) {
            return 'Student';
        }

        $email = (string) $this->email;

        return str_contains($email, '@') ? explode('@', $email)[0] : 'User';
    }

    public function scopePublicRanking($query)
    {
        try {
            if (! Schema::hasColumn('users', 'account_kind')) {
                return $query;
            }
        } catch (\Throwable) {
            return $query;
        }

        return $query->where(function ($inner) {
            $inner->where('account_kind', 'standard')->orWhereNull('account_kind');
        });
    }

    public static function isReservedChildEmail(string $email): bool
    {
        return str_ends_with(strtolower(trim($email)), '@students.invalid');
    }

    /**
     * Open an account for an email that just passed OTP. Password is left empty
     * so the person can set one later. Populates safe defaults for any NOT NULL
     * columns that may lack SQL defaults on older schemas, and handles
     * concurrent double-taps on Verify cleanly.
     */
    public static function provisionFromVerifiedEmail(string $email): self
    {
        $email = strtolower(trim($email));

        $existing = static::findByEmailInsensitive($email);
        if ($existing) {
            return $existing;
        }

        $attributes = static::newAccountDefaults($email);
        $instance = new static();
        try {
            if (Schema::connection($instance->getConnectionName())->hasColumn($instance->getTable(), 'email_verified_at')) {
                $attributes['email_verified_at'] = now();
            }
        } catch (\Throwable) {
        }

        try {
            $user = new static();
            $user->forceFill($attributes);
            $user->save();

            return $user;
        } catch (UniqueConstraintViolationException|QueryException $e) {
            $existing = static::findByEmailInsensitive($email);
            if ($existing) {
                return $existing;
            }

            throw $e;
        }
    }

    /**
     * Build safe initial column values for inserting a new User row across
     * both fresh and legacy databases (where NOT NULL columns like JSON
     * stats or password may not have SQL-level defaults).
     *
     * @return array<string, mixed>
     */
    public static function newAccountDefaults(string $email, ?string $name = null): array
    {
        $email = strtolower(trim($email));
        $localPart = str_contains($email, '@') ? explode('@', $email)[0] : $email;
        $resolvedName = $name !== null && trim($name) !== ''
            ? mb_substr(trim($name), 0, 191)
            : mb_substr($localPart ?: 'User', 0, 191);

        $knownDefaults = [
            'name' => $resolvedName,
            'email' => $email,
            'password' => '',
            'account_kind' => 'standard',
            'total_score' => 0,
            'contribution_points' => 0,
            'reward_points' => 0,
            'total_questions' => 0,
            'streak_count' => 0,
            'longest_streak' => 0,
            'streak_history' => [],
            'seerah_read_count' => 0,
            'quran_history_read_count' => 0,
            'seerah_quiz_count' => 0,
            'completed_paras' => [],
            'para_mastery' => [],
            'difficulty_stats' => [],
            'bookmarked_questions' => [],
            'seerah_quiz_best_score' => [],
            'is_admin' => false,
            'is_researcher' => false,
        ];

        $instance = new static();
        $table = $instance->getTable();
        $schema = Schema::connection($instance->getConnectionName());

        try {
            $columns = $schema->getColumns($table);
        } catch (\Throwable) {
            $columns = [];
        }

        if ($columns !== []) {
            $payload = [];
            $casts = $instance->getCasts();

            foreach ($columns as $column) {
                $colName = (string) ($column['name'] ?? '');
                if ($colName === '' || ! empty($column['auto_increment'])) {
                    continue;
                }

                if (array_key_exists($colName, $knownDefaults)) {
                    $payload[$colName] = $knownDefaults[$colName];
                    continue;
                }

                if (in_array($colName, ['id', 'created_at', 'updated_at', 'deleted_at'], true)) {
                    continue;
                }

                $isNullable = (bool) ($column['nullable'] ?? true);
                $hasDefault = array_key_exists('default', $column) && $column['default'] !== null;
                if (! $isNullable && ! $hasDefault) {
                    $payload[$colName] = static::fallbackDefaultForColumn($column, isset($casts[$colName]));
                }
            }

            if ($email !== '' && ! array_key_exists('email', $payload)) {
                $payload['email'] = $email;
            }

            return $payload;
        }

        try {
            $listing = $schema->getColumnListing($table);
            if ($listing !== []) {
                return Arr::only($knownDefaults, $listing);
            }
        } catch (\Throwable) {
        }

        return [
            'name' => $resolvedName,
            'email' => $email,
            'password' => '',
        ];
    }

    private static function findByEmailInsensitive(string $email): ?self
    {
        return static::query()->where('email', $email)->first()
            ?? static::query()->whereRaw('LOWER(email) = ?', [$email])->first();
    }

    private static function fallbackDefaultForColumn(array $column, bool $isCast): mixed
    {
        $type = strtolower((string) ($column['type_name'] ?? $column['type'] ?? ''));

        if (str_contains($type, 'json')) {
            return $isCast ? [] : '[]';
        }
        if (str_contains($type, 'bool')) {
            return false;
        }
        if (preg_match('/int|decimal|numeric|float|double|real/', $type) === 1) {
            return 0;
        }
        if ($type === 'date') {
            return now()->toDateString();
        }
        if (str_contains($type, 'time') || str_contains($type, 'year')) {
            return $type === 'year' ? (int) now()->format('Y') : now();
        }

        return '';
    }

    public function referredBy()
    {
        return $this->belongsTo(self::class, 'referred_by');
    }

    public function referrals()
    {
        return $this->hasMany(self::class, 'referred_by');
    }

    /**
     * Stable public code for this user's invite link. Created the first time it is needed.
     */
    public function ensureAffiliateCode(): string
    {
        if ($this->isChild()) {
            return '';
        }

        if (! empty($this->affiliate_code)) {
            return (string) $this->affiliate_code;
        }

        try {
            if (! Schema::hasColumn('users', 'affiliate_code')) {
                return '';
            }
        } catch (\Throwable) {
            return '';
        }

        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        $max = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, $max)];
            }

            $taken = static::query()->where('affiliate_code', $code)->exists();
            if ($taken) {
                continue;
            }

            $this->forceFill(['affiliate_code' => $code])->save();

            return $code;
        }

        $fallback = strtolower(Str::random(8));
        $this->forceFill(['affiliate_code' => $fallback])->save();

        return $fallback;
    }

    public function affiliateUrl(): string
    {
        $code = $this->ensureAffiliateCode();
        if ($code === '') {
            return url('/');
        }

        return route('affiliate.visit', ['code' => $code]);
    }

    /**
     * Attach this new account to the person who shared the invite, and pay them once.
     */
    public function claimAffiliate(?string $code): int
    {
        $code = strtolower(trim((string) $code));
        if ($code === '' || $this->referred_by || $this->isChild()) {
            return 0;
        }

        $referrer = static::query()->where('affiliate_code', $code)->first();
        if (! $referrer || (int) $referrer->id === (int) $this->id) {
            return 0;
        }

        $this->forceFill(['referred_by' => $referrer->id])->save();

        $points = app(\App\Services\ContributionPoints::class)->award(
            $referrer,
            \App\Services\ContributionPoints::AFFILIATE_SIGNUP,
            'affiliate_signup:'.$this->id
        );

        app(\App\Services\CompetitionScoringService::class)->forAffiliate($referrer, (int) $this->id);

        return $points;
    }

    public function quizzes()
    {
        return $this->hasMany(Quiz::class)->orderBy('created_at', 'desc');
    }

    public function dailyEngagements()
    {
        return $this->hasMany(UserDailyEngagement::class);
    }

    public function expertCategory()
    {
        return $this->belongsTo(ScienceCategory::class, 'expert_category_id');
    }

    public function researcherOnboarding()
    {
        return $this->hasOne(ResearcherOnboarding::class);
    }

    /**
     * True after the user has submitted onboarding and accepted the authenticity pledge.
     * This does not by itself grant researcher access.
     */
    public function hasAcceptedResearcherPledge(): bool
    {
        if ($this->relationLoaded('researcherOnboarding')) {
            return $this->researcherOnboarding !== null && $this->researcherOnboarding->pledged_at !== null;
        }

        return $this->researcherOnboarding()->whereNotNull('pledged_at')->exists();
    }

    public function researchContributions()
    {
        return $this->hasMany(QuranResearchContribution::class);
    }

    public function researchReviews()
    {
        return $this->hasMany(QuranResearchReview::class);
    }

    public function getMaxPossibleScoreAttribute(): int
    {
        if (! $this->difficulty_stats || ! isset($this->difficulty_stats['total'])) {
            return $this->total_questions > 0 ? $this->total_questions * 5 : 0;
        }

        $easyTotal = $this->difficulty_stats['total']['Easy'] ?? 0;
        $mediumTotal = $this->difficulty_stats['total']['Medium'] ?? 0;
        $hardTotal = $this->difficulty_stats['total']['Hard'] ?? 0;

        // Insight questions give 1 point each. We calculate them as the remaining questions.
        $insightTotal = max(0, $this->total_questions - ($easyTotal + $mediumTotal + $hardTotal));

        return ($easyTotal * 5) + ($mediumTotal * 10) + ($hardTotal * 15) + $insightTotal;
    }

    /**
     * Quiz points only. Contribution awards are stored inside total_score as well
     * so existing leaderboards keep rising, and subtracted back out here.
     */
    public function getQuizScoreAttribute(): int
    {
        return max(0, (int) $this->total_score - (int) $this->contribution_points);
    }

    public function getAccuracyAttribute(): int
    {
        $maxPossible = $this->max_possible_score;
        if ($maxPossible <= 0) {
            return 0;
        }
        $accuracy = (int) round(($this->quiz_score / $maxPossible) * 100);

        return min(100, max(0, $accuracy));
    }

    public function getSpiritualLevelAttribute(): string
    {
        if ($this->total_questions > 50) {
            return 'Knowledge Seeker';
        }
        if ($this->total_questions > 10) {
            return 'Aspirant';
        }

        return 'Novice';
    }

    public function hasCompletedDailyDevotion(?string $day = null): bool
    {
        try {
            if (! Schema::hasTable('user_daily_engagements')) {
                return true;
            }
        } catch (\Throwable) {
            return true;
        }

        $day = $day ?: now()->toDateString();
        $engagement = UserDailyEngagement::query()
            ->where('user_id', $this->id)
            ->whereDate('engagement_date', $day)
            ->first();

        return $engagement !== null && $engagement->completedCount() > 0;
    }

    public function checkInStreak(): array
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $lastDate = null;
        if ($this->last_streak_date instanceof \DateTimeInterface) {
            $lastDate = $this->last_streak_date->format('Y-m-d');
        } elseif (is_string($this->last_streak_date) && ! empty($this->last_streak_date)) {
            $lastDate = substr($this->last_streak_date, 0, 10);
        }

        $alreadyCheckedInToday = ($lastDate === $today);

        if ($alreadyCheckedInToday) {
            $competitionPoints = app(\App\Services\CompetitionScoringService::class)->syncDailyStreak($this);

            return [
                'status' => 'already_checked_in',
                'streak_count' => (int) ($this->streak_count ?? 1),
                'longest_streak' => (int) ($this->longest_streak ?? 1),
                'last_streak_date' => $today,
                'is_active_today' => true,
                'points_awarded' => 0,
                'competition_points_awarded' => $competitionPoints,
                'message' => 'Streak already maintained for today!'.app(\App\Services\CompetitionScoringService::class)->awardNote($competitionPoints),
            ];
        }

        if (! $this->isChild() && ! $this->hasCompletedDailyDevotion($today)) {
            $status = $this->getStreakStatus();

            return [
                'status' => 'needs_activity',
                'streak_count' => (int) $status['current_streak'],
                'longest_streak' => (int) $status['longest_streak'],
                'last_streak_date' => $status['last_streak_date'],
                'is_active_today' => false,
                'points_awarded' => 0,
                'message' => 'Complete a devotion task today to keep your streak.',
            ];
        }

        if ($lastDate === $yesterday) {
            $this->streak_count = (int) ($this->streak_count ?? 0) + 1;
        } else {
            $this->streak_count = 1;
        }

        if ($this->streak_count > (int) ($this->longest_streak ?? 0)) {
            $this->longest_streak = $this->streak_count;
        }

        $this->last_streak_date = $today;

        $history = is_array($this->streak_history) ? $this->streak_history : [];
        if (! in_array($today, $history)) {
            $history[] = $today;
            if (count($history) > 60) {
                $history = array_slice($history, -60);
            }
            $this->streak_history = $history;
        }

        try {
            $this->save();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Streak persistence error: '.$e->getMessage());
        }

        $points = app(\App\Services\ContributionPoints::class)->forDailyStreak($this, (int) $this->streak_count, $today);
        $competitionPoints = app(\App\Services\CompetitionScoringService::class)->forDailyStreak($this, $today);
        $competitionNote = app(\App\Services\CompetitionScoringService::class)->awardNote($competitionPoints);

        return [
            'status' => 'success',
            'streak_count' => (int) $this->streak_count,
            'longest_streak' => (int) $this->longest_streak,
            'last_streak_date' => $today,
            'is_active_today' => true,
            'points_awarded' => $points,
            'competition_points_awarded' => $competitionPoints,
            'message' => 'Daily streak increased! Keep up your devotion.'.$competitionNote,
        ];
    }

    public function getStreakStatus(): array
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $lastDate = null;
        if ($this->last_streak_date instanceof \DateTimeInterface) {
            $lastDate = $this->last_streak_date->format('Y-m-d');
        } elseif (is_string($this->last_streak_date) && ! empty($this->last_streak_date)) {
            $lastDate = substr($this->last_streak_date, 0, 10);
        }

        $isActiveToday = ($lastDate === $today);

        // Effective streak is 0 if last activity was before yesterday and not checked in today
        $effectiveStreak = (int) ($this->streak_count ?? 0);
        if ($lastDate && $lastDate < $yesterday && ! $isActiveToday) {
            $effectiveStreak = 0;
        }

        return [
            'current_streak' => $effectiveStreak,
            'longest_streak' => (int) ($this->longest_streak ?? 0),
            'is_active_today' => $isActiveToday,
            'last_streak_date' => $lastDate,
            'streak_history' => is_array($this->streak_history) ? $this->streak_history : [],
        ];
    }

    /**
     * Get list of completed Surah numbers (1-114).
     */
    public function getCompletedSurahs(): array
    {
        $mastery = is_array($this->para_mastery) ? $this->para_mastery : [];

        return array_map('intval', $mastery['completed_surahs'] ?? []);
    }

    /**
     * Toggle read status of a Surah (1-114).
     */
    public function toggleCompletedSurah(int $surahNumber): array
    {
        $mastery = is_array($this->para_mastery) ? $this->para_mastery : [];
        $surahs = array_map('intval', $mastery['completed_surahs'] ?? []);
        $isRead = in_array($surahNumber, $surahs);

        if ($isRead) {
            $surahs = array_values(array_diff($surahs, [$surahNumber]));
            $status = 'unmarked';
        } else {
            $surahs[] = $surahNumber;
            sort($surahs);
            $status = 'marked';
        }

        $mastery['completed_surahs'] = $surahs;
        $this->para_mastery = $mastery;
        $this->save();

        return [
            'status' => $status,
            'is_read' => ! $isRead,
            'surah_number' => $surahNumber,
            'total_completed' => count($surahs),
        ];
    }

    /**
     * Toggle read/completed status of a Para (1-30).
     */
    public function toggleCompletedPara(int $paraNumber): array
    {
        $completed = array_map('intval', is_array($this->completed_paras) ? $this->completed_paras : []);
        $isDone = in_array($paraNumber, $completed);

        if ($isDone) {
            $completed = array_values(array_diff($completed, [$paraNumber]));
            $status = 'unmarked';
        } else {
            $completed[] = $paraNumber;
            sort($completed);
            $status = 'marked';
        }

        $this->completed_paras = $completed;
        $this->save();

        return [
            'status' => $status,
            'is_completed' => ! $isDone,
            'para_number' => $paraNumber,
            'total_completed' => count($completed),
        ];
    }

    /**
     * Mark an insight (Seerah or Quran History) as read.
     * Requires a stable insight_id so counts cannot be farmed with empty IDs.
     */
    public function markInsightRead(string $type, ?string $insightId = null): array
    {
        $insightId = is_string($insightId) ? trim($insightId) : '';
        if ($insightId === '') {
            return [
                'success' => false,
                'already_read' => false,
                'type' => $type,
                'seerah_read_count' => (int) $this->seerah_read_count,
                'quran_history_read_count' => (int) $this->quran_history_read_count,
                'error' => 'insight_id is required.',
            ];
        }

        $mastery = is_array($this->para_mastery) ? $this->para_mastery : [];
        $readInsights = $mastery['read_insights'] ?? [];
        $key = strtoupper($type).':'.$insightId;
        $alreadyRead = in_array($key, $readInsights, true);

        if (! $alreadyRead) {
            $readInsights[] = $key;
            $mastery['read_insights'] = $readInsights;
            $this->para_mastery = $mastery;

            if (strtoupper($type) === 'SEERAH') {
                $this->seerah_read_count = (int) ($this->seerah_read_count ?? 0) + 1;
            } elseif (strtoupper($type) === 'QURAN_HISTORY') {
                $this->quran_history_read_count = (int) ($this->quran_history_read_count ?? 0) + 1;
            }

            $this->save();
            app(\App\Services\DailyEngagementService::class)->record($this, UserDailyEngagement::ACTIVITY_INSIGHT);
        }

        return [
            'success' => true,
            'already_read' => $alreadyRead,
            'type' => $type,
            'seerah_read_count' => (int) $this->seerah_read_count,
            'quran_history_read_count' => (int) $this->quran_history_read_count,
        ];
    }

    /**
     * Check if an insight has already been marked as read.
     */
    public function isInsightRead(string $type, ?string $insightId = null): bool
    {
        if (! $insightId) {
            return false;
        }
        $mastery = is_array($this->para_mastery) ? $this->para_mastery : [];
        $readInsights = $mastery['read_insights'] ?? [];

        return in_array(strtoupper($type).':'.$insightId, $readInsights);
    }
}
