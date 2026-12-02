<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_endpoint_returns_the_expected_envelope(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertExactJson([
            'success' => true,
            'data' => ['status' => 'ok'],
            'error' => null,
        ]);
    }
}
