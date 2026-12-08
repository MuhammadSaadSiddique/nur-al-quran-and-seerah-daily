<?php

namespace App\Http\Controllers;

use App\Exceptions\CircleException;
use App\Models\CircleMember;
use App\Models\KidsPlayer;
use App\Models\KidsScore;
use App\Models\User;
use App\Services\CircleService;
use App\Support\KidsGames;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KidsGameController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        if (!$user || !$user->isChild()) {
            return view('kids.catalog', [
                'games' => KidsGames::all(),
                'children' => $user ? $this->childrenFor($user) : collect(),
                'guest' => $user === null,
            ]);
        }

        $band = Auth::user()->kidsBand();
        $letters = $band === 'little' && $request->query('shelf') === 'letters';
        $games = KidsGames::all();
        if ($letters) {
            $games = array_values(array_filter($games, fn (array $game) => $game['category'] === 'LETTERS'));
        }

        return view('kids.index', [
            'games' => $games,
            'band' => $band,
            'letters' => $letters,
        ]);
    }

    public function enter(Request $request, User $child, CircleService $circles): RedirectResponse
    {
        try {
            $circles->assertManagesChild($request->user(), $child);
        } catch (CircleException $e) {
            return back()->with('error', $e->getMessage());
        }

        $request->session()->put('impersonator_id', $request->user()->id);
        Auth::login($child);

        return redirect()->route($child->kidsBand() === 'teen' ? 'home' : 'kids.index');
    }

    public function exitKids(Request $request): RedirectResponse
    {
        return app(CircleController::class)->stop($request);
    }

    public function play(string $slug): View|RedirectResponse
    {
        $game = KidsGames::find($slug);
        abort_unless($game, 404);

        $user = Auth::user();
        if (!$user || !$user->isChild()) {
            $related = array_values(array_filter(
                KidsGames::all(),
                fn (array $item) => $item['category'] === $game['category'] && $item['slug'] !== $game['slug']
            ));

            return view('kids.preview', [
                'game' => $game,
                'related' => array_slice($related, 0, 3),
            ]);
        }

        return view('kids.play', [
            'game' => $game,
            'payload' => KidsGames::payload($slug),
            'band' => Auth::user()->kidsBand(),
        ]);
    }

    public function leaderboard(Request $request): View|RedirectResponse
    {
        if (!Auth::user()->isChild() || Auth::user()->kidsBand() === 'little') {
            return redirect()->route('kids.index');
        }

        $slug = (string) $request->query('game', 'balloon-pop');
        $game = KidsGames::find($slug) ?? KidsGames::find('balloon-pop');

        return view('kids.leaderboard', [
            'games' => KidsGames::all(),
            'game' => $game,
            'rows' => KidsScore::leaderboard($game['slug']),
        ]);
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function childrenFor(User $guardian)
    {
        $circleIds = $guardian->circleMemberships()
            ->whereIn('role', [CircleMember::ROLE_OWNER, CircleMember::ROLE_GUARDIAN])
            ->whereHas('circle', function ($query) {
                $query->where('kind', 'family');
            })
            ->pluck('circle_id');

        $childIds = CircleMember::query()
            ->whereIn('circle_id', $circleIds)
            ->where('role', CircleMember::ROLE_CHILD)
            ->pluck('user_id');

        return User::query()
            ->whereIn('id', $childIds)
            ->where('account_kind', 'child')
            ->orderBy('display_name')
            ->get();
    }

    public function storePlayer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:40', 'regex:/^[\p{L}\p{M}\p{N}][\p{L}\p{M}\p{N}\s.\'-]{1,39}$/u'],
            'age' => ['required', 'integer', 'between:4,16'],
            'class_name' => ['nullable', 'string', 'max:24'],
            'token' => ['nullable', 'string', 'size:48'],
        ]);

        $name = preg_replace('/\s+/', ' ', trim($data['name']));
        $class = trim((string) ($data['class_name'] ?? ''));
        if ($class === '') {
            $class = 'Family';
        }
        $player = ! empty($data['token'])
            ? KidsPlayer::query()->where('token', $data['token'])->first()
            : null;

        if ($player) {
            $player->fill([
                'name' => $name,
                'age' => $data['age'],
                'class_name' => $class,
            ])->save();
        } else {
            $player = KidsPlayer::query()->create([
                'token' => Str::random(48),
                'name' => $name,
                'age' => $data['age'],
                'class_name' => $class,
            ]);
        }

        return response()->json([
            'id' => $player->id,
            'token' => $player->token,
            'name' => $player->name,
            'age' => $player->age,
            'class_name' => $player->class_name,
            'class_label' => $player->classLabel(),
        ]);
    }

    public function storeScore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'size:48'],
            'game' => ['required', 'string', 'max:40'],
            'time_ms' => ['required', 'integer', 'between:1000,1800000'],
            'stars' => ['required', 'integer', 'between:0,3'],
            'score' => ['required', 'integer', 'between:0,100'],
        ]);

        $player = KidsPlayer::query()->where('token', $data['token'])->first();
        $game = KidsGames::find($data['game']);
        if (! $player || ! $game) {
            return response()->json(['message' => 'That child or game was not found.'], 404);
        }

        $result = KidsScore::record($player, $game['slug'], $data['time_ms'], $data['stars'], $data['score']);

        return response()->json($result);
    }

    public function leaderboardJson(Request $request): JsonResponse
    {
        $slug = (string) $request->query('game', 'balloon-pop');
        $game = KidsGames::find($slug);
        if (! $game) {
            return response()->json(['message' => 'That game was not found.'], 404);
        }

        $rows = KidsScore::leaderboard($game['slug'])->values()->map(function (KidsScore $row, int $index) {
            return [
                'rank' => $index + 1,
                'player_id' => $row->kids_player_id,
                'name' => $row->player->name,
                'class_label' => $row->player->classLabel(),
                'time_ms' => $row->time_ms,
                'stars' => $row->stars,
            ];
        });

        return response()->json([
            'game' => $game['slug'],
            'title' => $game['title'],
            'rows' => $rows,
        ]);
    }
}
