<?php

namespace App\Http\Controllers;

use App\Exceptions\CircleException;
use App\Models\Circle;
use App\Models\User;
use App\Services\CircleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class CircleController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $memberships = $user->circleMemberships()->with('circle')->latest()->get();

        return view('circles.index', [
            'user' => $user,
            'memberships' => $memberships,
            'canCreate' => !$user->isChild(),
        ]);
    }

    public function store(Request $request, CircleService $circles)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'kind' => 'required|in:friends,class,family',
        ]);

        try {
            $circle = $circles->create($request->user(), $data['name'], $data['kind']);
        } catch (CircleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('circles.show', $circle)->with('status', 'Circle created.');
    }

    public function join(Request $request, CircleService $circles)
    {
        $data = $request->validate([
            'code' => 'required|string|max:16',
        ]);

        try {
            $circle = $circles->join($request->user(), $data['code']);
        } catch (CircleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('circles.show', $circle)->with('status', 'You joined the circle.');
    }

    public function show(Request $request, Circle $circle, CircleService $circles)
    {
        try {
            $membership = $circles->requireMember($circle, $request->user());
        } catch (CircleException $e) {
            abort($e->status, $e->getMessage());
        }

        $period = $request->query('period') === 'weekly' ? 'weekly' : 'lifetime';

        return view('circles.show', [
            'circle' => $circle,
            'membership' => $membership,
            'summary' => $circles->summarize($circle, $request->user()),
            'rankings' => $circles->rankings($circle, $period),
            'period' => $period,
        ]);
    }

    public function addChild(Request $request, Circle $circle, CircleService $circles)
    {
        $data = $request->validate([
            'display_name' => 'required|string|max:40',
            'pin' => 'required|string|max:6',
            'age' => 'required|integer|between:4,16',
        ]);

        try {
            $circles->addChild($this->guardian($request), $circle, $data['display_name'], $data['pin'], (int) $data['age']);
        } catch (CircleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Child profile created.');
    }

    public function setAge(Request $request, User $child, CircleService $circles)
    {
        $data = $request->validate([
            'age' => 'required|integer|between:4,16',
        ]);

        try {
            $circles->setChildAge($this->guardian($request), $child, (int) $data['age']);
        } catch (CircleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Age saved. It chooses what this child sees.');
    }

    public function play(Request $request, User $child, CircleService $circles)
    {
        $guardian = $this->guardian($request);

        try {
            $circles->assertManagesChild($guardian, $child);
        } catch (CircleException $e) {
            abort($e->status, $e->getMessage());
        }

        $request->session()->put('impersonator_id', $guardian->id);
        Auth::login($child);

        return redirect()->route($child->kidsBand() === 'teen' ? 'home' : 'kids.index');
    }

    public function stop(Request $request)
    {
        $user = $request->user();
        if ($user && $user->isChild() && !Hash::check((string) $request->input('pin', ''), (string) $user->password)) {
            return back()->with('error', 'That PIN does not match the one a parent set.');
        }

        $guardianId = (int) $request->session()->pull('impersonator_id');
        $guardian = $guardianId ? User::query()->find($guardianId) : null;
        if (!$guardian || $guardian->isChild()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        Auth::login($guardian);

        return redirect()->route('circles.index')->with('status', 'Back on your account.');
    }

    public function childLogin(Request $request, CircleService $circles)
    {
        $data = $request->validate([
            'code' => 'required|string|max:16',
            'display_name' => 'required|string|max:40',
            'pin' => 'required|string|max:6',
        ]);

        try {
            $child = $circles->childForLogin($data['code'], $data['display_name'], $data['pin']);
        } catch (CircleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $request->session()->forget('impersonator_id');
        Auth::login($child, true);
        $child->checkInStreak();
        $request->session()->regenerate();

        return redirect()->route('kids.index');
    }

    public function leave(Request $request, Circle $circle, CircleService $circles)
    {
        return $this->backOnError(function () use ($request, $circle, $circles) {
            $circles->leave($request->user(), $circle);
        }, route('circles.index'), 'You left the circle.');
    }

    public function removeMember(Request $request, Circle $circle, User $member, CircleService $circles)
    {
        return $this->backOnError(function () use ($request, $circle, $member, $circles) {
            $circles->removeMember($this->guardian($request), $circle, $member);
        }, route('circles.show', $circle), 'Member removed.');
    }

    public function destroy(Request $request, Circle $circle, CircleService $circles)
    {
        return $this->backOnError(function () use ($request, $circle, $circles) {
            $circles->deleteCircle($request->user(), $circle);
        }, route('circles.index'), 'Circle deleted.');
    }

    public function regenerate(Request $request, Circle $circle, CircleService $circles)
    {
        return $this->backOnError(function () use ($request, $circle, $circles) {
            $circles->regenerateCode($request->user(), $circle);
        }, route('circles.show', $circle), 'Invite code updated.');
    }

    public function resetPin(Request $request, User $child, CircleService $circles)
    {
        $data = $request->validate([
            'pin' => 'required|string|max:6',
        ]);

        try {
            $circles->resetPin($this->guardian($request), $child, $data['pin']);
        } catch (CircleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'PIN updated.');
    }

    private function guardian(Request $request): User
    {
        $impersonatorId = (int) $request->session()->get('impersonator_id');
        if ($impersonatorId) {
            $guardian = User::query()->find($impersonatorId);
            if ($guardian && !$guardian->isChild()) {
                return $guardian;
            }
        }

        return $request->user();
    }

    private function backOnError(callable $action, string $redirect, string $status)
    {
        try {
            $action();
        } catch (CircleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect($redirect)->with('status', $status);
    }
}
