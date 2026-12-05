<?php

namespace Tests\Feature;

use App\Models\Circle;
use App\Models\FajrPost;
use App\Models\User;
use App\Services\CircleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KidsFajrTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_wall_invites_children_to_share_the_movement(): void
    {
        $this->get(route('kids.fajr.wall'))
            ->assertOk()
            ->assertSee('Kids of Fajr')
            ->assertSee('No stories on the wall yet')
            ->assertSee('https://wa.me/?text=', false)
            ->assertSee('facebook.com/sharer', false);

        $this->get('/sitemap.xml')->assertSee(route('kids.fajr.wall'), false);
    }

    public function test_child_story_and_picture_stay_private_until_a_parent_approves(): void
    {
        Storage::fake('local');
        [$parent, $child] = $this->family();

        $this->actingAs($child)->get(route('kids.fajr'))
            ->assertOk()
            ->assertSee('Submit your post')
            ->assertSee('Your social post, if you shared one');

        $this->actingAs($child)->post(route('kids.fajr.store'), [
            'activity' => 'fajr',
            'story' => 'I woke up and prayed Fajr with my family.',
            'photo' => UploadedFile::fake()->createWithContent('morning.jpg', $this->tinyJpeg()),
        ])->assertRedirect(route('kids.fajr'));

        $post = FajrPost::query()->firstOrFail();
        $this->assertSame(FajrPost::STATUS_PENDING, $post->status);
        $this->assertNotNull($post->photo_path);
        Storage::disk('local')->assertExists($post->photo_path);

        $this->actingAs($child)->get(route('kids.fajr.photo', ['post' => $post->share_slug]))->assertOk();

        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->get(route('kids.fajr.wall'))
            ->assertOk()
            ->assertDontSee('I woke up and prayed Fajr with my family.')
            ->assertDontSee('students.invalid');

        $this->get(route('lens.landing'))
            ->assertOk()
            ->assertDontSee('I woke up and prayed Fajr with my family.');

        $this->get(route('kids.fajr.photo', ['post' => $post->share_slug]))->assertNotFound();
        $this->get(route('kids.fajr.show', ['post' => $post->share_slug]))->assertNotFound();

        $this->actingAs($child)->get(route('kids.fajr.family'))->assertRedirect(route('kids.index'));
        $this->actingAs($child)->get(route('admin.fajr.index'))->assertRedirect(route('kids.index'));

        $this->actingAs($parent)->post(route('kids.fajr.review', $post), [
            'decision' => 'approved',
        ])->assertRedirect(route('kids.fajr.family'));

        $post->refresh();
        $this->assertTrue($post->isApproved());

        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->get(route('kids.fajr.wall'))
            ->assertOk()
            ->assertSee('Posts from the children')
            ->assertSee('Share this post')
            ->assertSee('ChildZaynab')
            ->assertSee('I woke up and prayed Fajr with my family.')
            ->assertSee(route('kids.fajr.show', ['post' => $post->share_slug]), false)
            ->assertDontSee('students.invalid')
            ->assertDontSee($parent->email);

        $this->get(route('lens.landing'))
            ->assertOk()
            ->assertSee('Posts from the children')
            ->assertSee('Share this post')
            ->assertSee('ChildZaynab')
            ->assertSee('I woke up and prayed Fajr with my family.');

        $this->get(route('kids.fajr.show', ['post' => $post->share_slug]))
            ->assertOk()
            ->assertSee('Share this story')
            ->assertSee('https://wa.me/?text=', false)
            ->assertSee('property="og:description"', false)
            ->assertSee('I woke up and prayed Fajr with my family.');

        $this->get(route('kids.fajr.photo', ['post' => $post->share_slug]))
            ->assertOk()
            ->assertHeader('content-type', 'image/jpeg');
    }

    public function test_a_stranger_cannot_approve_and_an_adult_cannot_post(): void
    {
        [$parent, $child] = $this->family();
        $stranger = User::factory()->create();

        $this->actingAs($child)->post(route('kids.fajr.store'), [
            'activity' => 'dua',
            'story' => 'I made dua for my parents after Fajr.',
        ])->assertRedirect(route('kids.fajr'));

        $post = FajrPost::query()->firstOrFail();

        $this->actingAs($stranger)->post(route('kids.fajr.review', $post), [
            'decision' => 'approved',
        ])->assertForbidden();

        $this->actingAs($parent)->post(route('kids.fajr.store'), [
            'activity' => 'fajr',
            'story' => 'A parent should not post as themselves here.',
        ])->assertForbidden();

        $this->assertSame(FajrPost::STATUS_PENDING, $post->fresh()->status);
    }

    public function test_changing_an_approved_story_hides_it_until_it_is_approved_again(): void
    {
        [$parent, $child] = $this->family();

        $this->actingAs($child)->post(route('kids.fajr.store'), [
            'activity' => 'quran',
            'story' => 'I read Surah Al-Fatihah after Fajr.',
        ]);
        $post = FajrPost::query()->firstOrFail();
        $this->actingAs($parent)->post(route('kids.fajr.review', $post), [
            'decision' => 'approved',
        ]);

        $this->actingAs($child)->post(route('kids.fajr.store'), [
            'activity' => 'quran',
            'story' => 'I read Surah Al-Ikhlas after Fajr too.',
        ])->assertRedirect(route('kids.fajr'));

        $this->assertSame(1, FajrPost::query()->count());
        $this->assertSame(FajrPost::STATUS_PENDING, $post->fresh()->status);

        $this->get(route('kids.fajr.wall'))
            ->assertDontSee('I read Surah Al-Ikhlas after Fajr too.')
            ->assertDontSee('I read Surah Al-Fatihah after Fajr.');
    }

    public function test_story_cannot_include_contact_details(): void
    {
        [, $child] = $this->family();

        $this->actingAs($child)->from(route('kids.fajr'))->post(route('kids.fajr.store'), [
            'activity' => 'kindness',
            'story' => 'Email me at child@example.com after Fajr please.',
        ])->assertRedirect(route('kids.fajr'))->assertSessionHasErrors('story');

        $this->assertSame(0, FajrPost::query()->count());
    }

    public function test_streak_counts_consecutive_mornings(): void
    {
        [, $child] = $this->family();

        FajrPost::query()->create([
            'user_id' => $child->id,
            'activity_date' => now('Asia/Karachi')->subDay()->toDateString(),
            'activity' => 'fajr',
            'story' => 'I prayed Fajr yesterday with my sister.',
            'status' => FajrPost::STATUS_APPROVED,
            'share_slug' => 'kyesterday1',
        ]);

        $this->actingAs($child)->post(route('kids.fajr.store'), [
            'activity' => 'fajr',
            'story' => 'I prayed Fajr again this morning.',
        ]);

        $this->actingAs($child)->get(route('kids.fajr'))
            ->assertOk()
            ->assertSee('mornings in a row')
            ->assertSee('text-[#FBBF24]">2</p>', false);
    }

    public function test_admin_can_approve_a_waiting_story(): void
    {
        [, $child] = $this->family();
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($child)->post(route('kids.fajr.store'), [
            'activity' => 'kindness',
            'story' => 'I helped set the water for wudu at Fajr.',
        ]);
        $post = FajrPost::query()->firstOrFail();

        $this->actingAs($admin)->get(route('admin.fajr.index'))
            ->assertOk()
            ->assertSee('I helped set the water for wudu at Fajr.');

        $this->actingAs($admin)->post(route('admin.fajr.review', $post), [
            'decision' => 'approved',
        ])->assertRedirect(route('admin.fajr.index'));

        $this->assertTrue($post->fresh()->isApproved());
    }

    public function test_a_child_can_submit_their_social_post_and_it_shows_after_approval(): void
    {
        [$parent, $child] = $this->family();
        $link = 'https://www.instagram.com/p/fajr-morning';

        $this->actingAs($child)->post(route('kids.fajr.store'), [
            'activity' => 'fajr',
            'story' => 'I shared our Fajr morning on Instagram.',
            'social_platform' => 'instagram',
            'social_url' => $link,
        ])->assertRedirect(route('kids.fajr'))->assertSessionHasNoErrors();

        $post = FajrPost::query()->firstOrFail();
        $this->assertSame('instagram', $post->social_platform);
        $this->assertSame('https://instagram.com/p/fajr-morning', $post->social_url);

        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->get(route('kids.fajr.wall'))->assertDontSee('instagram.com/p/fajr-morning');
        $this->get(route('lens.landing'))->assertDontSee('instagram.com/p/fajr-morning');

        $this->actingAs($parent)->post(route('kids.fajr.review', $post), [
            'decision' => 'approved',
        ])->assertRedirect(route('kids.fajr.family'));

        auth()->logout();
        $this->app['auth']->forgetGuards();

        $this->get(route('kids.fajr.wall'))
            ->assertOk()
            ->assertSee('Their Instagram post')
            ->assertSee('https://instagram.com/p/fajr-morning', false);

        $this->get(route('lens.landing'))
            ->assertOk()
            ->assertSee('Their Instagram post')
            ->assertSee('https://instagram.com/p/fajr-morning', false);
    }

    public function test_a_social_link_must_be_a_real_post_on_the_chosen_site(): void
    {
        [, $child] = $this->family();

        $this->actingAs($child)->from(route('kids.fajr'))->post(route('kids.fajr.store'), [
            'activity' => 'fajr',
            'story' => 'This link is not my social post.',
            'social_platform' => 'instagram',
            'social_url' => 'https://example.com/not-a-post',
        ])->assertRedirect(route('kids.fajr'))->assertSessionHasErrors('social_url');

        $this->actingAs($child)->from(route('kids.fajr'))->post(route('kids.fajr.store'), [
            'activity' => 'fajr',
            'story' => 'This link is not a secure post.',
            'social_platform' => 'youtube',
            'social_url' => 'http://youtube.com/watch?v=abc123',
        ])->assertRedirect(route('kids.fajr'))->assertSessionHasErrors('social_url');

        $this->assertSame(0, FajrPost::query()->count());
    }

    public function test_the_app_can_submit_a_story_and_a_parent_can_approve_it(): void
    {
        [$parent, $child] = $this->family();

        $this->getJson('/api/kids-of-fajr')
            ->assertOk()
            ->assertJsonPath('story_count', 0);
        $this->getJson('/api/kids-of-fajr/mine')->assertUnauthorized();

        $this->actingAs($child, 'sanctum')
            ->postJson('/api/kids-of-fajr', [
                'activity' => 'fajr',
                'story' => 'I prayed Fajr and then read a short surah.',
                'social_platform' => 'instagram',
                'social_url' => 'https://www.instagram.com/p/fajr-morning',
            ])
            ->assertOk()
            ->assertJsonPath('post.status', 'pending')
            ->assertJsonPath('post.social_url', 'https://instagram.com/p/fajr-morning');

        $this->actingAs($child, 'sanctum')
            ->getJson('/api/kids-of-fajr/mine')
            ->assertOk()
            ->assertJsonPath('today.status', 'pending');

        $this->getJson('/api/kids-of-fajr')->assertJsonPath('story_count', 0);

        $post = FajrPost::query()->firstOrFail();
        $this->actingAs($parent, 'sanctum')
            ->getJson('/api/kids-of-fajr/family')
            ->assertOk()
            ->assertJsonPath('pending.0.social_url', 'https://instagram.com/p/fajr-morning');

        $this->actingAs($parent, 'sanctum')
            ->postJson('/api/kids-of-fajr/'.$post->id.'/review', ['decision' => 'approved'])
            ->assertOk()
            ->assertJsonPath('post.status', 'approved');

        $this->app['auth']->forgetGuards();

        $this->getJson('/api/kids-of-fajr')
            ->assertOk()
            ->assertJsonPath('story_count', 1)
            ->assertJsonPath('posts.0.social_label', 'Instagram')
            ->assertJsonMissingPath('posts.0.status');
    }

    private function tinyJpeg(): string
    {
        $jpeg = hex2bin('ffd8ffe000104a46494600010100000100010000ffdb004300080606070605080707070909080a0c140d0c0b0b0c1912130f141d1a1f1e1d1a1c1c20242e2720222c231c1c2837292c30313434341f27393d38323c2e333432ffc0000b080001000101011100ffc4001f0000010501010101010100000000000000000102030405060708090a0bffc400b5100002010303020403050504040000017d01020300041105122131410613516107227114328191a1082342b1c11552d1f02433627282090a161718191a25262728292a3435363738393a434445464748494a535455565758595a636465666768696a737475767778797a838485868788898a92939495969798999aa2a3a4a5a6a7a8a9aab2b3b4b5b6b7b8b9bac2c3c4c5c6c7c8c9cad2d3d4d5d6d7d8d9dae1e2e3e4e5e6e7e8e9eaf1f2f3f4f5f6f7f8f9faffda00080001000100003f00fb7f3fffd9');
        $this->assertNotFalse($jpeg);

        return $jpeg;
    }

    /**
     * @return array{0: User, 1: User}
     */
    private function family(): array
    {
        $parent = User::factory()->create([
            'display_name' => 'ParentHuda',
            'email' => 'parent-huda@example.com',
        ]);
        $circle = app(CircleService::class)->create($parent, 'Home Halaqa', Circle::KIND_FAMILY);
        $child = app(CircleService::class)->addChild($parent, $circle, 'ChildZaynab', '1234');

        return [$parent, $child];
    }
}
