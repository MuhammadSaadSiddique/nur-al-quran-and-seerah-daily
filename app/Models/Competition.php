<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Competition extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'season',
        'starts_at',
        'ends_at',
        'is_active',
        'reward_title',
        'reward_url',
        'reward_promo_code',
        'unlock_points',
        'unlock_streak_days',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
            'unlock_points' => 'integer',
            'unlock_streak_days' => 'integer',
        ];
    }

    public function awards(): HasMany
    {
        return $this->hasMany(CompetitionPointAward::class);
    }

    public function unlocks(): HasMany
    {
        return $this->hasMany(CompetitionUnlock::class);
    }

    public function isLive(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $today = now()->toDateString();

        return $today >= $this->starts_at->toDateString()
            && $today <= $this->ends_at->toDateString();
    }

    public function isUpcoming(): bool
    {
        return $this->is_active && now()->toDateString() < $this->starts_at->toDateString();
    }

    public function isEnded(): bool
    {
        return now()->toDateString() > $this->ends_at->toDateString();
    }

    public function windowStartsAt()
    {
        return $this->starts_at->copy()->startOfDay();
    }

    public function windowEndsAt()
    {
        return $this->ends_at->copy()->endOfDay();
    }

    public function statusLabel(): string
    {
        if (! $this->is_active) {
            return 'Paused';
        }
        if ($this->isLive()) {
            return 'Live';
        }
        if ($this->isUpcoming()) {
            return 'Upcoming';
        }

        return 'Ended';
    }

    public function countdownLabel(): string
    {
        if ($this->isUpcoming()) {
            $days = max(0, (int) now()->startOfDay()->diffInDays($this->starts_at->copy()->startOfDay(), false));
            if ($days === 0) {
                return 'Starts today';
            }

            return $days === 1 ? 'Starts in 1 day' : 'Starts in '.$days.' days';
        }

        if ($this->isLive()) {
            $days = max(0, (int) now()->startOfDay()->diffInDays($this->ends_at->copy()->startOfDay(), false));
            if ($days === 0) {
                return 'Ends today';
            }

            return $days === 1 ? 'Ends in 1 day' : 'Ends in '.$days.' days';
        }

        return 'This season has ended';
    }

    public function rewardReady(): bool
    {
        return filled($this->reward_url) || filled($this->reward_promo_code);
    }
}
