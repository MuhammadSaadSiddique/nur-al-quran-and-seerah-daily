<?php

namespace Tests\Feature;

use App\Models\Circle;
use App\Models\User;
use App\Services\CircleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KidsAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_kids_mode_starts_for_a_child_and_the_parent_pin_ends_it(): void
    {
        $this->get(route('prayer'))->assertOk()->assertDontSee('max-w-none bg-[#051B14]', false);
        $this->get(route('kids.fajr.wall'))->assertOk()->assertSee('max-w-none bg-[#051B14]', false);

        $parent = User::factory()->create(['display_name' => 'ParentHuda']);
        $circle = app(CircleService::class)->create($parent, 'Home Halaqa', Circle::KIND_FAMILY);
        $child = app(CircleService::class)->addChild($parent, $circle, 'ChildZaynab', '1234');

        $this->actingAs($parent)
            ->get(route('kids.index'))
            ->assertOk()
            ->assertSee('Who is playing?')
            ->assertSee('ChildZaynab')
            ->assertSee('Balloon Pop')
            ->assertSee('Islamic games for kids');

        $this->actingAs($parent)
            ->post(route('kids.enter', $child))
            ->assertRedirect(route('kids.index'));
        $this->assertAuthenticatedAs($child);

        $this->actingAs($child)->get(route('seerah'))->assertRedirect(route('kids.index'));
        $this->actingAs($child)->get(route('research.contributions.create'))->assertRedirect(route('kids.index'));
        $this->actingAs($child)->post(route('research.contributions.store'), [])->assertRedirect(route('kids.index'));
        $this->actingAs($child)->post(route('lens.analysis.store'), [])->assertRedirect(route('kids.index'));
        $this->actingAs($child)->get(route('home'))->assertOk()->assertSee('max-w-none bg-[#051B14]', false);
        $this->actingAs($child)->get(route('welcome'))->assertOk()->assertDontSee('Add Video / Research Contribution')->assertSee('max-w-none bg-[#051B14]', false);
        $this->actingAs($child)->get(route('prayer'))->assertOk()->assertSee('max-w-none bg-[#051B14]', false);
        $this->actingAs($child)->get(route('kids.index'))->assertOk()->assertSee('max-w-none bg-[#051B14]', false);
        $this->actingAs($child)->postJson(route('reading.toggle-surah'), ['surah' => 1])->assertOk()->assertJsonPath('success', true);
        $this->actingAs($child)->postJson(route('engagement.mark'), ['activity' => 'prayer'])->assertOk()->assertJsonPath('success', true);
        $this->actingAs($child)->get(route('kids.index'))->assertOk()->assertSee('Balloon Pop');

        $this->actingAs($child)
            ->from(route('kids.index'))
            ->post(route('kids.exit'), ['pin' => '0000'])
            ->assertRedirect(route('kids.index'))
            ->assertSessionHas('error');
        $this->assertAuthenticatedAs($child);

        $this->actingAs($child)
            ->withSession(['impersonator_id' => $parent->id])
            ->post(route('kids.exit'), ['pin' => '1234'])
            ->assertRedirect(route('circles.index'));
        $this->assertAuthenticatedAs($parent);
    }

    public function test_age_chooses_the_kids_screen(): void
    {
        $parent = User::factory()->create(['display_name' => 'ParentHuda']);
        $circle = app(CircleService::class)->create($parent, 'Home Halaqa', Circle::KIND_FAMILY);
        $little = app(CircleService::class)->addChild($parent, $circle, 'LittleYusuf', '1234', 6);
        $teen = app(CircleService::class)->addChild($parent, $circle, 'TeenMaryam', '1234', 14);

        $this->actingAs($little)
            ->get(route('kids.index'))
            ->assertOk()
            ->assertSee('What will you do?')
            ->assertSee('images/kids/letters.jpg', false)
            ->assertSee('A short surah')
            ->assertSee('Fastest times')
            ->assertDontSee('Memory Cards')
            ->assertDontSee('Read Quran');

        $this->actingAs($little)->get(route('kids.leaderboard'))
            ->assertOk()
            ->assertSee('Kids leaderboard');
        $this->actingAs($little)->get(route('kids.fajr'))->assertRedirect(route('kids.index'));
        $this->actingAs($little)->get(route('seerah'))->assertRedirect(route('kids.index'));

        $this->actingAs($teen)->get(route('seerah'))->assertOk();
        $this->actingAs($teen)->get(route('research.contributions.create'))->assertRedirect(route('kids.index'));
        $this->actingAs($teen)
            ->get(route('kids.index'))
            ->assertOk()
            ->assertSee('Games')
            ->assertSee('Balloon Pop')
            ->assertSee('Fastest times');

        $this->actingAs($teen)->get(route('kids.leaderboard'))
            ->assertOk()
            ->assertSee('Kids leaderboard');

        $this->actingAs($parent)
            ->post(route('kids.enter', $teen))
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($teen);
    }
}
