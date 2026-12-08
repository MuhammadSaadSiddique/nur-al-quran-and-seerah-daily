<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\CloudflareIps;
use App\Support\HostingNetwork;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CloudflareTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_edges_are_recognized_and_the_origin_is_not(): void
    {
        $this->assertTrue(CloudflareIps::contains('104.16.1.1'));
        $this->assertFalse(CloudflareIps::contains('39.40.1.2'));
        $this->assertFalse(CloudflareIps::contains('209.74.67.136'));
    }

    public function test_hosting_networks_are_not_home_isps(): void
    {
        $this->assertTrue(HostingNetwork::matches('AS14618 Amazon.com, Inc.', 'ec2-54-1-2-3.compute-1.amazonaws.com'));
        $this->assertTrue(HostingNetwork::matches(null, 'AS14061 DigitalOcean, LLC'));
        $this->assertFalse(HostingNetwork::matches('AS45595 Pakistan Telecommunication Company Limited', 'Karachi'));
        $this->assertFalse(HostingNetwork::matches('Singtel', 'Singapore'));
    }

    public function test_an_edge_request_uses_cloudflare_client_ip_and_https(): void
    {
        config(['cloudflare.extra_proxies' => ['203.0.113.50']]);

        Route::middleware('web')->get('/_cf-probe', function (Request $request) {
            return response($request->ip().'|'.($request->isSecure() ? 'https' : 'http'));
        });

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.50'])
            ->withHeaders([
                'CF-Connecting-IP' => '39.40.1.2',
                'X-Forwarded-For' => '1.2.3.4',
                'X-Forwarded-Proto' => 'https',
            ])
            ->get('/_cf-probe')
            ->assertOk()
            ->assertSee('39.40.1.2|https', false);
    }

    public function test_a_direct_connection_cannot_spoof_the_client_ip(): void
    {
        Route::middleware('web')->get('/_cf-probe', function (Request $request) {
            return response($request->ip());
        });

        $this->withServerVariables(['REMOTE_ADDR' => '39.40.1.2'])
            ->withHeaders([
                'CF-Connecting-IP' => '8.8.8.8',
                'X-Forwarded-For' => '1.2.3.4',
                'X-Forwarded-Proto' => 'https',
            ])
            ->get('/_cf-probe')
            ->assertOk()
            ->assertSee('39.40.1.2', false)
            ->assertDontSee('8.8.8.8');
    }

    public function test_signed_in_html_is_not_cached_and_guest_html_is_not_stored_at_the_edge(): void
    {
        $this->get('/privacy-policy')
            ->assertOk()
            ->assertHeader('CDN-Cache-Control', 'no-store');

        $user = User::factory()->create();

        $this->actingAs($user)->get('/privacy-policy')
            ->assertOk()
            ->assertHeader('CDN-Cache-Control', 'no-store')
            ->assertHeader('Cache-Control', 'no-store, private');
    }
}
