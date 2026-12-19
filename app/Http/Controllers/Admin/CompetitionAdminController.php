<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Services\CompetitionScoringService;
use Illuminate\Http\Request;

class CompetitionAdminController extends Controller
{
    public function __construct(
        private CompetitionScoringService $scoring
    ) {
    }

    public function index()
    {
        $competitions = $this->scoring->allOrdered();

        return view('admin.competitions.index', compact('competitions'));
    }

    public function edit(Competition $competition)
    {
        $leaderboard = $this->scoring->leaderboard($competition, 50);
        $unlockCount = $competition->unlocks()->count();

        return view('admin.competitions.edit', compact('competition', 'leaderboard', 'unlockCount'));
    }

    public function update(Request $request, Competition $competition)
    {
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after:starts_at',
            'is_active' => 'nullable|boolean',
            'reward_title' => 'nullable|string|max:160',
            'reward_url' => 'nullable|url|max:500',
            'reward_promo_code' => 'nullable|string|max:80',
            'unlock_points' => 'required|integer|min:1|max:100000',
            'unlock_streak_days' => 'required|integer|min:1|max:90',
        ]);

        $competition->update([
            'title' => $data['title'],
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
            'is_active' => $request->boolean('is_active'),
            'reward_title' => $data['reward_title'] ?? null,
            'reward_url' => $data['reward_url'] ?? null,
            'reward_promo_code' => $data['reward_promo_code'] ?? null,
            'unlock_points' => $data['unlock_points'],
            'unlock_streak_days' => $data['unlock_streak_days'],
        ]);

        return back()->with('success', 'Competition saved.');
    }
}
