<?php

namespace Tests\Unit;

use App\Services\AppUpdateService;
use Tests\TestCase;

class AppUpdateServiceTest extends TestCase
{
    public function test_force_update_flag_blocks_outdated_known_versions(): void
    {
        config([
            'mobile_app.android.latest_version_code' => 12,
            'mobile_app.android.min_version_code' => 1,
            'mobile_app.android.force_update' => true,
        ]);

        $service = new AppUpdateService();

        $this->assertTrue($service->status(11)['force_update']);
        $this->assertFalse($service->status(12)['force_update']);
        $this->assertFalse($service->shouldBlockApi(12));
        $this->assertTrue($service->shouldBlockApi(11));
    }
}
