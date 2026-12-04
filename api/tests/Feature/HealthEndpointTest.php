<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class HealthEndpointTest extends TestCase
{
    public function test_health_endpoint_returns_the_api_contract(): void
    {
        $this->mockHealthyRedis();

        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => ['status' => 'ok'],
                'error' => null,
            ])
            ->assertHeader('X-Request-ID');
    }

    public function test_health_endpoint_reports_dependency_failures_safely(): void
    {
        $redis = Mockery::mock();
        $redis->shouldReceive('ping')->once()->andThrow(new RuntimeException('redis unavailable'));
        Redis::shouldReceive('connection')->once()->andReturn($redis);

        $this->getJson('/api/v1/health')
            ->assertServiceUnavailable()
            ->assertJson([
                'success' => false,
                'data' => null,
                'error' => [
                    'code' => 'SERVICE_UNAVAILABLE',
                    'message' => 'The service is temporarily unavailable.',
                ],
            ])
            ->assertHeader('X-Request-ID');
    }

    public function test_health_endpoint_reports_database_failures_safely(): void
    {
        DB::shouldReceive('select')->once()->andThrow(new RuntimeException('database unavailable'));

        $this->getJson('/api/v1/health')
            ->assertServiceUnavailable()
            ->assertJsonPath('error.code', 'SERVICE_UNAVAILABLE')
            ->assertJsonPath('error.message', 'The service is temporarily unavailable.')
            ->assertHeader('X-Request-ID');
    }

    public function test_health_endpoint_is_rate_limited(): void
    {
        $this->mockHealthyRedis();

        for ($attempt = 0; $attempt < 61; $attempt++) {
            $response = $this->getJson('/api/v1/health');
            if ($response->status() === 429) {
                $response->assertHeader('X-Ratelimit-Limit');
                $response->assertJsonPath('success', false);
                $response->assertJsonPath('error.code', 'RATE_LIMITED');

                return;
            }
        }

        $this->fail('The health endpoint did not reach its configured rate limit.');
    }

    private function mockHealthyRedis(): void
    {
        $redis = Mockery::mock();
        $redis->shouldReceive('ping')->andReturn('PONG');
        Redis::shouldReceive('connection')->andReturn($redis);
    }
}
