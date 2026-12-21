<?php

namespace App\Services;

use App\Exceptions\CircleException;
use App\Models\Circle;
use App\Models\CircleLimit;
use App\Models\CircleMember;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CircleService
{
    public const MAX_OWNED = 5;

    public const FRIENDS_CAP = 20;

    public const CLASS_CAP = 40;

    public const FAMILY_CHILD_CAP = 8;

    public const FAMILY_GUARDIAN_CAP = 4;

    public function create(User $owner, string $name, string $kind): Circle
    {
        CircleSchema::ensure();
        $this->assertAdult($owner);

        if (!in_array($kind, Circle::KINDS, true)) {
            throw new CircleException('Choose friends, a class, or a family.');
        }

        $maxOwned = $this->cap('max_owned', self::MAX_OWNED);
        $owned = Circle::query()->where('owner_user_id', $owner->id)->count();
        if ($owned >= $maxOwned) {
            throw new CircleException('You can create up to '.$maxOwned.' circles.');
        }

        try {
            return $this->insertCircle($owner, $name, $kind);
        } catch (QueryException $e) {
            report($e);
            CircleSchema::ensure();

            try {
                return $this->insertCircle($owner, $name, $kind);
            } catch (QueryException $retry) {
                report($retry);
                throw new CircleException('The circle could not be saved. Please try again.');
            }
        }
    }

    private function insertCircle(User $owner, string $name, string $kind): Circle
    {
        $ownerId = (int) $owner->getKey();
        if ($ownerId < 1 || !User::query()->whereKey($ownerId)->exists()) {
            throw new CircleException('Please sign in again, then create the circle.');
        }

        return DB::transaction(function () use ($ownerId, $name, $kind) {
            $circle = Circle::query()->create([
                'owner_user_id' => $ownerId,
                'name' => $this->cleanName($name),
                'kind' => $kind,
                'invite_code' => $this->uniqueCode(),
            ]);

            CircleMember::query()->create([
                'circle_id' => $circle->id,
                'user_id' => $ownerId,
                'role' => CircleMember::ROLE_OWNER,
            ]);

            return $circle;
        });
    }

    public function join(User $user, string $code): Circle
    {
        CircleSchema::ensure();
        $this->assertAdult($user);

        $circle = $this->findByCode($code);
        $existing = $this->membership($circle, $user);
        if ($existing) {
            return $circle;
        }

        if ($circle->isFamily()) {
            $guardians = $circle->members()->whereIn('role', [
                CircleMember::ROLE_OWNER,
                CircleMember::ROLE_GUARDIAN,
            ])->count();
            if ($guardians >= $this->cap('family_guardian_cap', self::FAMILY_GUARDIAN_CAP)) {
                throw new CircleException('This family circle is full.');
            }
            $role = CircleMember::ROLE_GUARDIAN;
        } else {
            $cap = $circle->kind === Circle::KIND_CLASS
                ? $this->cap('class_cap', self::CLASS_CAP)
                : $this->cap('friends_cap', self::FRIENDS_CAP);
            if ($circle->members()->count() >= $cap) {
                throw new CircleException('This circle is full.');
            }
            $role = CircleMember::ROLE_MEMBER;
        }

        try {
            CircleMember::query()->create([
                'circle_id' => $circle->id,
                'user_id' => $user->id,
                'role' => $role,
            ]);
        } catch (QueryException $e) {
            report($e);
            CircleSchema::ensure();

            try {
                CircleMember::query()->create([
                    'circle_id' => $circle->id,
                    'user_id' => $user->id,
                    'role' => $role,
                ]);
            } catch (QueryException $retry) {
                report($retry);
                throw new CircleException('The circle could not be joined. Please try again.');
            }
        }

        return $circle;
    }

    public function addChild(User $guardian, Circle $circle, string $displayName, string $pin, ?int $age = null): User
    {
        CircleSchema::ensure();
        $this->assertCanManageChildren($guardian, $circle);
        $this->assertPin($pin);
        if ($age !== null) {
            $this->assertChildAge($age);
        }

        $displayName = $this->cleanDisplayName($displayName);
        $taken = $circle->members()
            ->where('role', CircleMember::ROLE_CHILD)
            ->whereHas('user', function ($query) use ($displayName) {
                $query->whereRaw('LOWER(display_name) = ?', [mb_strtolower($displayName)]);
            })
            ->exists();
        if ($taken) {
            throw new CircleException('A child in this family already uses that name.');
        }

        $childCap = $this->cap('family_child_cap', self::FAMILY_CHILD_CAP);
        $children = $circle->members()->where('role', CircleMember::ROLE_CHILD)->count();
        if ($children >= $childCap) {
            throw new CircleException('A family circle can have up to '.$childCap.' children.');
        }

        try {
            return $this->insertChild($guardian, $circle, $displayName, $pin, $age);
        } catch (QueryException $e) {
            report($e);
            CircleSchema::ensure();

            try {
                return $this->insertChild($guardian, $circle, $displayName, $pin, $age);
            } catch (QueryException $retry) {
                report($retry);
                throw new CircleException('The child profile could not be saved. Please try again.');
            }
        }
    }

    private function insertChild(User $guardian, Circle $circle, string $displayName, string $pin, ?int $age): User
    {
        return DB::transaction(function () use ($guardian, $circle, $displayName, $pin, $age) {
            $child = User::create([
                'name' => $displayName,
                'display_name' => $displayName,
                'email' => 'child.'.Str::lower((string) Str::ulid()).'@students.invalid',
                'password' => Hash::make($pin),
                'email_verified_at' => now(),
                'account_kind' => 'child',
                'child_age' => $age,
                'managed_by_user_id' => $guardian->id,
            ]);

            CircleMember::query()->create([
                'circle_id' => $circle->id,
                'user_id' => $child->id,
                'role' => CircleMember::ROLE_CHILD,
            ]);

            return $child;
        });
    }

    public function setChildAge(User $guardian, User $child, int $age): void
    {
        $this->assertChildAge($age);
        $this->assertManagesChild($guardian, $child);
        $child->forceFill(['child_age' => $age])->save();
    }

    public function resetPin(User $guardian, User $child, string $pin): void
    {
        $this->assertPin($pin);
        $this->assertManagesChild($guardian, $child);
        $child->password = Hash::make($pin);
        $child->save();
    }

    public function childForLogin(string $code, string $displayName, string $pin): User
    {
        $circle = $this->findByCode($code);
        if (!$circle->isFamily()) {
            throw new CircleException('Child sign-in is only for a family circle.');
        }

        $displayName = mb_strtolower($this->cleanDisplayName($displayName));
        $member = $circle->members()
            ->where('role', CircleMember::ROLE_CHILD)
            ->whereHas('user', function ($query) use ($displayName) {
                $query->whereRaw('LOWER(display_name) = ?', [$displayName]);
            })
            ->with('user')
            ->first();

        $child = $member?->user;
        if (!$child || !Hash::check($pin, (string) $child->password)) {
            throw new CircleException('That family code, name, or PIN does not match.');
        }

        return $child;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function rankings(Circle $circle, string $period): Collection
    {
        $ids = $circle->members()->pluck('user_id');
        $roles = $circle->members()->pluck('role', 'user_id');

        if ($period === 'weekly') {
            $weekStart = now()->startOfWeek();
            $weeklyScore = '(COALESCE((SELECT SUM(score) FROM quizzes WHERE quizzes.user_id = users.id AND quizzes.created_at >= ?), 0)'
                .' + COALESCE((SELECT SUM(points) FROM user_point_awards WHERE user_point_awards.user_id = users.id AND user_point_awards.created_at >= ?), 0))';

            $users = User::query()
                ->whereIn('users.id', $ids)
                ->select('users.*')
                ->selectRaw($weeklyScore.' as display_score', [$weekStart, $weekStart])
                ->orderByDesc('display_score')
                ->orderByDesc('total_questions')
                ->get();
        } else {
            $users = User::query()
                ->whereIn('users.id', $ids)
                ->orderByDesc('total_score')
                ->orderByDesc('total_questions')
                ->get()
                ->each(function (User $user) {
                    $user->display_score = (int) $user->total_score;
                });
        }

        return $users->values()->map(function (User $user, int $index) use ($roles) {
            return [
                'rank' => $index + 1,
                'user_id' => (int) $user->id,
                'name' => $user->publicLabel(),
                'score' => (int) $user->display_score,
                'total_questions' => (int) $user->total_questions,
                'role' => (string) ($roles[$user->id] ?? CircleMember::ROLE_MEMBER),
                'is_child' => $user->isChild(),
                'child_age' => $user->isChild() ? $user->child_age : null,
            ];
        });
    }

    public function leave(User $user, Circle $circle): void
    {
        $membership = $this->requireMember($circle, $user);
        if ($membership->role === CircleMember::ROLE_OWNER) {
            throw new CircleException('The owner can delete the circle instead of leaving it.');
        }
        if ($membership->role === CircleMember::ROLE_CHILD) {
            throw new CircleException('A parent removes a child profile.');
        }

        $membership->delete();
    }

    public function removeMember(User $actor, Circle $circle, User $member): void
    {
        $actorMembership = $this->requireMember($circle, $actor);
        $target = $this->requireMember($circle, $member);

        if ((int) $actor->id === (int) $member->id || $target->role === CircleMember::ROLE_OWNER) {
            throw new CircleException('That member cannot be removed.');
        }

        $actorCan = $actorMembership->role === CircleMember::ROLE_OWNER
            || ($actorMembership->role === CircleMember::ROLE_GUARDIAN && $target->role === CircleMember::ROLE_CHILD);
        if (!$actorCan) {
            throw new CircleException('You cannot remove that member.');
        }

        DB::transaction(function () use ($target, $member) {
            $target->delete();
            if ($member->isChild()) {
                $member->tokens()->delete();
                $member->delete();
            }
        });
    }

    public function deleteCircle(User $actor, Circle $circle): void
    {
        $membership = $this->requireMember($circle, $actor);
        if ($membership->role !== CircleMember::ROLE_OWNER) {
            throw new CircleException('Only the owner can delete this circle.');
        }

        DB::transaction(function () use ($circle) {
            $childIds = $circle->members()->where('role', CircleMember::ROLE_CHILD)->pluck('user_id');
            $children = User::query()->whereIn('id', $childIds)->where('account_kind', 'child')->get();
            $circle->delete();
            foreach ($children as $child) {
                $child->tokens()->delete();
                $child->delete();
            }
        });
    }

    public function regenerateCode(User $actor, Circle $circle): Circle
    {
        $membership = $this->requireMember($circle, $actor);
        if (!in_array($membership->role, [CircleMember::ROLE_OWNER, CircleMember::ROLE_GUARDIAN], true)) {
            throw new CircleException('Only a parent or owner can change the invite code.');
        }

        $circle->invite_code = $this->uniqueCode();
        $circle->save();

        return $circle;
    }

    public function requireMember(Circle $circle, User $user): CircleMember
    {
        $membership = $this->membership($circle, $user);
        if (!$membership) {
            throw new CircleException('You are not in this circle.', 403);
        }

        return $membership;
    }

    public function membership(Circle $circle, User $user): ?CircleMember
    {
        return $circle->members()->where('user_id', $user->id)->first();
    }

    public function assertManagesChild(User $guardian, User $child): CircleMember
    {
        if (!$child->isChild()) {
            throw new CircleException('That profile is not a child account.');
        }

        $membership = CircleMember::query()
            ->where('user_id', $child->id)
            ->where('role', CircleMember::ROLE_CHILD)
            ->first();
        if (!$membership) {
            throw new CircleException('That child is not in a family circle.');
        }

        $circle = $membership->circle;
        $this->assertCanManageChildren($guardian, $circle);

        return $membership;
    }

    /**
     * @return array<string, mixed>
     */
    public function summarize(Circle $circle, User $viewer): array
    {
        $membership = $this->membership($circle, $viewer);
        $role = $membership?->role;

        return [
            'id' => (int) $circle->id,
            'name' => $circle->name,
            'kind' => $circle->kind,
            'invite_code' => $role && $role !== CircleMember::ROLE_CHILD ? $circle->invite_code : null,
            'role' => $role,
            'member_count' => $circle->members()->count(),
            'can_manage' => in_array($role, [CircleMember::ROLE_OWNER, CircleMember::ROLE_GUARDIAN], true),
        ];
    }

    private function assertCanManageChildren(User $guardian, Circle $circle): void
    {
        $this->assertAdult($guardian);
        if (!$circle->isFamily()) {
            throw new CircleException('Child profiles belong in a family circle.');
        }

        $membership = $this->requireMember($circle, $guardian);
        if (!in_array($membership->role, [CircleMember::ROLE_OWNER, CircleMember::ROLE_GUARDIAN], true)) {
            throw new CircleException('Only a parent in this family can add a child.');
        }
    }

    private function assertAdult(User $user): void
    {
        if ($user->isChild()) {
            throw new CircleException('A child profile cannot do that.');
        }
    }

    private function findByCode(string $code): Circle
    {
        $code = strtolower(trim($code));
        $circle = Circle::query()->where('invite_code', $code)->first();
        if (!$circle) {
            throw new CircleException('That invite code was not found.');
        }

        return $circle;
    }

    private function assertChildAge(int $age): void
    {
        if ($age < 4 || $age > 16) {
            throw new CircleException('Choose an age from 4 to 16.');
        }
    }

    private function assertPin(string $pin): void
    {
        if (!preg_match('/^\d{4,6}$/', $pin)) {
            throw new CircleException('The PIN must be 4 to 6 digits.');
        }
    }

    private function cleanName(string $name): string
    {
        $name = trim(preg_replace('/\s+/', ' ', $name) ?? '');
        if ($name === '' || mb_strlen($name) > 80) {
            throw new CircleException('Enter a circle name up to 80 characters.');
        }

        return $name;
    }

    private function cleanDisplayName(string $name): string
    {
        $name = trim(preg_replace('/\s+/', ' ', $name) ?? '');
        if ($name === '' || mb_strlen($name) > 40 || !preg_match("/^[\\p{L}\\p{M}\\p{N}\\s'.-]+$/u", $name)) {
            throw new CircleException('Enter a child name using letters or numbers, up to 40 characters.');
        }

        return $name;
    }

    private function cap(string $column, int $fallback): int
    {
        try {
            if (!Schema::hasTable('circle_limits')) {
                return $fallback;
            }

            $limits = CircleLimit::query()->first();
            if (!$limits) {
                return $fallback;
            }

            $value = (int) ($limits->{$column} ?? 0);

            return $value > 0 ? $value : $fallback;
        } catch (\Throwable) {
            return $fallback;
        }
    }

    private function uniqueCode(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        $max = strlen($alphabet) - 1;

        for ($attempt = 0; $attempt < 8; $attempt++) {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, $max)];
            }
            if (!Circle::query()->where('invite_code', $code)->exists()) {
                return $code;
            }
        }

        return Str::lower(Str::random(8));
    }
}
