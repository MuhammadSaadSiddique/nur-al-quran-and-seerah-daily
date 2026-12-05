<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class KidsScore extends Model
{
    protected $fillable = ['kids_player_id', 'game_slug', 'time_ms', 'stars', 'score'];

    protected $casts = [
        'time_ms' => 'integer',
        'stars' => 'integer',
        'score' => 'integer',
    ];

    public function player(): BelongsTo
    {
        return $this->belongsTo(KidsPlayer::class, 'kids_player_id');
    }

    /**
     * Keep a child's fastest finished time for one game.
     * A run with no stars is not a solve, so it stays off the board.
     *
     * @return array{saved: bool, best: bool, rank: int|null, time_ms: int|null}
     */
    public static function record(KidsPlayer $player, string $slug, int $timeMs, int $stars, int $score): array
    {
        if ($stars < 1) {
            return ['saved' => false, 'best' => false, 'rank' => null, 'time_ms' => null];
        }

        $existing = static::query()
            ->where('kids_player_id', $player->id)
            ->where('game_slug', $slug)
            ->first();

        $best = $existing === null || $timeMs < $existing->time_ms;
        if ($existing === null) {
            $existing = static::query()->create([
                'kids_player_id' => $player->id,
                'game_slug' => $slug,
                'time_ms' => $timeMs,
                'stars' => $stars,
                'score' => $score,
            ]);
        } elseif ($best) {
            $existing->fill([
                'time_ms' => $timeMs,
                'stars' => $stars,
                'score' => $score,
            ])->save();
        }

        return [
            'saved' => true,
            'best' => $best,
            'rank' => static::rankFor($slug, $existing->time_ms),
            'time_ms' => $existing->time_ms,
        ];
    }

    public static function rankFor(string $slug, int $timeMs): int
    {
        return static::query()
            ->where('game_slug', $slug)
            ->where('stars', '>=', 1)
            ->where('time_ms', '<', $timeMs)
            ->count() + 1;
    }

    public static function leaderboard(string $slug, int $limit = 20): Collection
    {
        return static::query()
            ->with('player')
            ->where('game_slug', $slug)
            ->where('stars', '>=', 1)
            ->orderBy('time_ms')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }
}
