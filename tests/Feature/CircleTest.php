<?php

namespace Tests\Feature;

use App\Models\Circle;
use App\Models\Quiz;
use App\Models\User;
use App\Services\CircleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CircleTest extends TestCase
{
    use RefreshDatabase;

    public function test_friends_circle_ranks_members_and_hides_strangers(): void
    {
        $owner = User::factory()->create(['display_name' => 'OwnerNabil', 'total_score' => 4, 'total_questions' => 1]);
        $friend = User::factory()->create(['display_name' => 'FriendLina', 'total_score' => 9, 'total_questions' => 2]);
        $stranger = User::factory()->create(['display_name' => 'StrangerYusuf', 'total_score' => 40, 'total_questions' => 8]);

        $circle = app(CircleService::class)->create($owner, 'Quran Friends', Circle::KIND_FRIENDS);
        app(CircleService::class)->join($friend, $circle->invite_code);

        Quiz::query()->create([
            'id' => 'quiz_friend',
            'user_id' => $friend->id,
            'type' => 'THEME',
            'title' => 'Week',
            'score' => 9,
            'total_questions' => 2,
            'difficulty' => 'Easy',
            'details' => [],
        ]);

        $this->actingAs($owner)
            ->get(route('circles.show', ['circle' => $circle, 'period' => 'weekly']))
            ->assertOk()
            ->assertSee('FriendLina')
            ->assertSee('OwnerNabil')
            ->assertDontSee('StrangerYusuf');

        $this->actingAs($stranger)
            ->get(route('circles.show', $circle))
            ->assertForbidden();

        $this->actingAs($friend, 'sanctum')
            ->getJson('/api/v2/circles/'.$circle->id)
            ->assertOk()
            ->assertJsonPath('data.circle.name', 'Quran Friends');

        $this->actingAs($stranger, 'sanctum')
            ->getJson('/api/v2/circles/'.$circle->id)
            ->assertForbidden();
    }

    public function test_child_profile_stays_off_the_public_ranking_and_cannot_use_adult_actions(): void
    {
        $parent = User::factory()->create(['display_name' => 'ParentHuda', 'total_score' => 3, 'total_questions' => 1]);
        $circle = app(CircleService::class)->create($parent, 'Home Halaqa', Circle::KIND_FAMILY);
        $child = app(CircleService::class)->addChild($parent, $circle, 'ChildZaynab', '1234');
        $child->forceFill(['total_score' => 500, 'total_questions' => 20])->save();

        $this->get(route('leaderboard'))
            ->assertOk()
            ->assertSee('ParentHuda')
            ->assertDontSee('ChildZaynab');

        $this->actingAs($parent)
            ->get(route('circles.show', $circle))
            ->assertOk()
            ->assertSee('ChildZaynab')
            ->assertSee($circle->invite_code);

        $this->postJson('/otp/request', ['email' => $child->email])
            ->assertStatus(400)
            ->assertJsonPath('success', false);

        $this->actingAs($child)
            ->get(route('researchers.onboarding'))
            ->assertRedirect(route('kids.index'));

        $this->actingAs($child, 'sanctum')
            ->postJson('/api/v2/circles/join', ['code' => $circle->invite_code])
            ->assertStatus(422);

        $play = $this->actingAs($parent, 'sanctum')
            ->postJson('/api/v2/circles/'.$circle->id.'/children/'.$child->id.'/play');
        $play->assertOk();
        $this->assertNotEmpty($play->json('data.token'));

        auth()->shouldUse('web');

        $this->post('/circles/child-login', [
            'code' => $circle->invite_code,
            'display_name' => 'ChildZaynab',
            'pin' => '1234',
        ])->assertRedirect(route('kids.index'));
        $this->assertAuthenticatedAs($child);

        $this->actingAs($parent)
            ->post(route('circles.play', $child))
            ->assertRedirect(route('kids.index'));
        $this->assertAuthenticatedAs($child);
        $this->assertSame($parent->id, session('impersonator_id'));
    }

    public function test_parent_can_add_a_child_over_the_api(): void
    {
        $parent = User::factory()->create(['display_name' => 'ParentHuda']);
        $circle = app(CircleService::class)->create($parent, 'Home Halaqa', Circle::KIND_FAMILY);

        $created = $this->actingAs($parent, 'sanctum')
            ->postJson('/api/v2/circles/'.$circle->id.'/children', [
                'display_name' => 'Ali 2',
                'pin' => '1234',
            ]);

        $created->assertOk();
        $childId = $created->json('data.user_id');
        $this->assertNotEmpty($childId);

        $this->actingAs($parent, 'sanctum')
            ->postJson('/api/v2/circles/'.$circle->id.'/children/'.$childId.'/play')
            ->assertOk()
            ->assertJsonPath('data.name', 'Ali 2');
    }

    public function test_adult_can_create_a_circle_on_the_website_and_the_api(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('circles.store'), [
                'name' => 'Web Circle',
                'kind' => 'friends',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('circles', [
            'name' => 'Web Circle',
            'kind' => Circle::KIND_FRIENDS,
            'owner_user_id' => $user->id,
        ]);

        $created = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v2/circles', [
                'name' => 'App Circle',
                'kind' => 'family',
            ]);

        $created->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'App Circle')
            ->assertJsonPath('data.kind', 'family')
            ->assertJsonPath('data.role', 'owner')
            ->assertJsonPath('data.can_manage', true);
        $this->assertNotEmpty($created->json('data.invite_code'));
    }

    public function test_circle_create_repairs_a_missing_limits_table(): void
    {
        \Illuminate\Support\Facades\Schema::drop('circle_limits');

        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v2/circles', [
                'name' => 'Repaired Limits',
                'kind' => 'friends',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Repaired Limits');

        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('circle_limits'));
    }

    public function test_circle_create_still_works_when_limits_are_unavailable(): void
    {
        \Illuminate\Support\Facades\Schema::rename('circle_limits', 'circle_limits_hidden');

        try {
            $user = User::factory()->create();

            $this->actingAs($user, 'sanctum')
                ->postJson('/api/v2/circles', [
                    'name' => 'No Limits',
                    'kind' => 'friends',
                ])
                ->assertOk()
                ->assertJsonPath('data.name', 'No Limits');
        } finally {
            if (!\Illuminate\Support\Facades\Schema::hasTable('circle_limits')
                && \Illuminate\Support\Facades\Schema::hasTable('circle_limits_hidden')) {
                \Illuminate\Support\Facades\Schema::rename('circle_limits_hidden', 'circle_limits');
            }
        }
    }

    public function test_admin_can_change_circle_limits(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $member = User::factory()->create(['is_admin' => false]);

        $this->actingAs($member)->get(route('admin.circle-limits.edit'))->assertForbidden();

        $this->actingAs($admin)
            ->put(route('admin.circle-limits.update'), [
                'max_owned' => 1,
                'friends_cap' => 2,
                'class_cap' => 30,
                'family_child_cap' => 3,
                'family_guardian_cap' => 2,
            ])
            ->assertRedirect();

        $owner = User::factory()->create();
        app(CircleService::class)->create($owner, 'First', Circle::KIND_FRIENDS);

        $this->expectException(\App\Exceptions\CircleException::class);
        app(CircleService::class)->create($owner, 'Second', Circle::KIND_FRIENDS);
    }
}
