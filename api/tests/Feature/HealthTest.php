<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Redis;
use Mockery;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_endpoint_returns_the_expected_envelope(): void
    {
        $redis = Mockery::mock();
        $redis->shouldReceive('ping')->once()->andReturn('PONG');
        Redis::shouldReceive('connection')->once()->andReturn($redis);

        $this->getJson('/api/v1/health')->assertOk()->assertExactJson([
            'success' => true,
            'data' => ['status' => 'ok'],
            'error' => null,
        ]);
    }
}
