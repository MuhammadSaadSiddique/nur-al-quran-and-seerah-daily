<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Services\CompetitionScoringService;
use Illuminate\Support\Facades\Auth;

class CompetitionController extends Controller
{
    public function __construct(
        private CompetitionScoringService $scoring
    ) {
    }

    public function index()
    {
        $competitions = $this->scoring->allOrdered();
        $featured = $this->scoring->featured();
        $user = Auth::user();
        $ended = $competitions->filter(fn (Competition $competition) => $competition->isEnded())->values();

        return view('competitions.index', [
            'competitions' => $competitions,
            'featured' => $featured,
            'featuredPayload' => $featured ? $this->scoring->present($featured, $user, 10) : null,
            'endedPayloads' => $ended->map(fn (Competition $competition) => $this->scoring->present($competition, $user, 10)),
            'user' => $user,
        ]);
    }

    public function show(string $slug)
    {
        $competition = Competition::query()->where('slug', $slug)->firstOrFail();
        $user = Auth::user();
        $payload = $this->scoring->present($competition, $user, 10);

        if ($user) {
            $user->ensureAffiliateCode();
        }

        return view('competitions.show', [
            'competition' => $competition,
            'payload' => $payload,
            'user' => $user,
            'inviteUrl' => $user && ! $user->isChild() ? $user->affiliateUrl() : null,
        ]);
    }
}
