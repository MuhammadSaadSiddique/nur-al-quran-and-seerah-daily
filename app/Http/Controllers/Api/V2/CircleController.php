<?php

namespace App\Http\Controllers\Api\V2;

use App\Exceptions\CircleException;
use App\Http\Controllers\Controller;
use App\Models\Circle;
use App\Models\User;
use App\Services\CircleService;
use App\Services\MobileApiAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CircleController extends Controller
{
    public function index(Request $request, CircleService $circles): JsonResponse
    {
        $user = $request->user();
        $items = $user->circleMemberships()->with('circle')->get()->map(function ($membership) use ($circles, $user) {
            return $circles->summarize($membership->circle, $user);
        })->values();

        return $this->ok(['circles' => $items]);
    }

    public function store(Request $request, CircleService $circles): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'kind' => 'required|in:friends,class,family',
        ]);

        return $this->attempt(function () use ($request, $circles, $data) {
            $circle = $circles->create($request->user(), $data['name'], $data['kind']);

            return $circles->summarize($circle, $request->user());
        });
    }

    public function join(Request $request, CircleService $circles): JsonResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:16',
        ]);

        return $this->attempt(function () use ($request, $circles, $data) {
            $circle = $circles->join($request->user(), $data['code']);

            return $circles->summarize($circle->fresh(), $request->user());
        });
    }

    public function show(Request $request, Circle $circle, CircleService $circles): JsonResponse
    {
        $period = $request->query('period') === 'weekly' ? 'weekly' : 'lifetime';

        return $this->attempt(function () use ($request, $circle, $circles, $period) {
            $circles->requireMember($circle, $request->user());

            return [
                'circle' => $circles->summarize($circle, $request->user()),
                'period' => $period,
                'rankings' => $circles->rankings($circle, $period),
            ];
        });
    }

    public function addChild(Request $request, Circle $circle, CircleService $circles): JsonResponse
    {
        $data = $request->validate([
            'display_name' => 'required|string|max:40',
            'pin' => 'required|string|max:6',
            'age' => 'nullable|integer|between:4,16',
        ]);

        return $this->attempt(function () use ($request, $circle, $circles, $data) {
            $child = $circles->addChild(
                $request->user(),
                $circle,
                $data['display_name'],
                $data['pin'],
                isset($data['age']) ? (int) $data['age'] : null
            );

            return [
                'user_id' => (int) $child->id,
                'name' => $child->publicLabel(),
            ];
        });
    }

    public function play(Request $request, Circle $circle, User $child, CircleService $circles): JsonResponse
    {
        return $this->attempt(function () use ($request, $circle, $child, $circles) {
            $membership = $circles->assertManagesChild($request->user(), $child);
            if ((int) $membership->circle_id !== (int) $circle->id) {
                throw new CircleException('That child is not in this circle.', 403);
            }

            return $this->tokenPayload($child);
        });
    }

    public function childLogin(Request $request, CircleService $circles): JsonResponse
    {
        $data = $request->validate([
            'code' => 'required|string|max:16',
            'display_name' => 'required|string|max:40',
            'pin' => 'required|string|max:6',
        ]);

        return $this->attempt(function () use ($circles, $data) {
            $child = $circles->childForLogin($data['code'], $data['display_name'], $data['pin']);

            return $this->tokenPayload($child);
        });
    }

    public function exitKids(Request $request): JsonResponse
    {
        $data = $request->validate([
            'pin' => 'required|string|max:6',
        ]);
        $user = $request->user();
        if (!$user || !$user->isChild() || !Hash::check($data['pin'], (string) $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'That PIN does not match the one a parent set.',
            ], 422);
        }

        return $this->ok(['exited' => true]);
    }

    public function resetPin(Request $request, User $child, CircleService $circles): JsonResponse
    {
        $data = $request->validate([
            'pin' => 'required|string|max:6',
        ]);

        return $this->attempt(function () use ($request, $child, $circles, $data) {
            $circles->resetPin($request->user(), $child, $data['pin']);

            return ['updated' => true];
        });
    }

    public function leave(Request $request, Circle $circle, CircleService $circles): JsonResponse
    {
        return $this->attempt(function () use ($request, $circle, $circles) {
            $circles->leave($request->user(), $circle);

            return ['left' => true];
        });
    }

    public function removeMember(Request $request, Circle $circle, User $member, CircleService $circles): JsonResponse
    {
        return $this->attempt(function () use ($request, $circle, $member, $circles) {
            $circles->removeMember($request->user(), $circle, $member);

            return ['removed' => true];
        });
    }

    public function destroy(Request $request, Circle $circle, CircleService $circles): JsonResponse
    {
        return $this->attempt(function () use ($request, $circle, $circles) {
            $circles->deleteCircle($request->user(), $circle);

            return ['deleted' => true];
        });
    }

    private function tokenPayload(User $child): array
    {
        return [
            'token' => MobileApiAuthService::issueToken($child),
            'user_id' => (int) $child->id,
            'name' => $child->publicLabel(),
            'child_age' => $child->child_age ? (int) $child->child_age : 0,
        ];
    }

    private function attempt(callable $action): JsonResponse
    {
        try {
            return $this->ok($action());
        } catch (CircleException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $e->status);
        }
    }

    private function ok(mixed $data): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }
}
