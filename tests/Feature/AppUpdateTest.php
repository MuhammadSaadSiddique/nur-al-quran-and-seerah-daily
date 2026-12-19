<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'mobile_app.android.latest_version_code' => 12,
            'mobile_app.android.latest_version_name' => '3.5',
            'mobile_app.android.min_version_code' => 1,
            'mobile_app.android.force_update' => false,
            'mobile_app.android.treat_missing_version_as_outdated' => false,
        ]);
    }

    public function test_current_app_does_not_need_an_update(): void
    {
        $response = $this->getJson('/api/app-update?version_code=12&version_name=3.5');

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.update_available', false)
            ->assertJsonPath('data.force_update', false)
            ->assertJsonPath('data.latest_version_code', 12);
    }

    public function test_older_app_is_offered_an_optional_update(): void
    {
        $response = $this->withHeaders([
            'X-App-Version-Code' => '11',
            'X-App-Version-Name' => '3.4',
        ])->getJson('/api/app-update');

        $response->assertOk()
            ->assertJsonPath('data.update_available', true)
            ->assertJsonPath('data.force_update', false)
            ->assertJsonPath('data.current_version_code', 11);
    }

    public function test_app_below_minimum_is_forced_to_update(): void
    {
        config(['mobile_app.android.min_version_code' => 12]);

        $response = $this->getJson('/api/v1/app-update?version_code=8&version_name=3.0');

        $response->assertOk()
            ->assertJsonPath('data.update_available', true)
            ->assertJsonPath('data.force_update', true)
            ->assertJsonPath('data.min_version_code', 12);
    }

    public function test_outdated_app_is_blocked_from_other_apis(): void
    {
        config(['mobile_app.android.min_version_code' => 12]);

        $response = $this->withHeaders([
            'X-App-Version-Code' => '8',
        ])->getJson('/api/notifications');

        $response->assertStatus(426)
            ->assertJsonPath('status', 'error')
            ->assertJsonPath('force_update', true)
            ->assertJsonPath('data.min_version_code', 12);
    }

    public function test_supported_app_can_still_call_apis(): void
    {
        config(['mobile_app.android.min_version_code' => 12]);

        $response = $this->withHeaders([
            'X-App-Version-Code' => '12',
        ])->getJson('/api/notifications');

        $response->assertOk()
            ->assertJsonPath('status', 'success');
    }

    public function test_requests_without_a_version_are_allowed_by_default(): void
    {
        config(['mobile_app.android.min_version_code' => 12]);

        $response = $this->getJson('/api/notifications');

        $response->assertOk()
            ->assertJsonPath('status', 'success');
    }

    public function test_missing_version_can_be_treated_as_outdated(): void
    {
        config([
            'mobile_app.android.min_version_code' => 12,
            'mobile_app.android.treat_missing_version_as_outdated' => true,
        ]);

        $response = $this->getJson('/api/notifications');

        $response->assertStatus(426)
            ->assertJsonPath('force_update', true);
    }
}
