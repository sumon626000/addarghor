<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class ApiErrorEnvelopeTest extends TestCase
{
    public function test_unknown_api_route_returns_a_stable_envelope_and_request_id(): void
    {
        $requestId = 'c64bb287-5bb2-4cf3-9eb3-75ff4a287edf';

        $this->withHeader('X-Request-ID', $requestId)
            ->getJson('/api/v1/missing')
            ->assertNotFound()
            ->assertHeader('X-Request-ID', $requestId)
            ->assertExactJson([
                'success' => false,
                'data' => null,
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'The requested resource was not found.',
                ],
            ]);
    }

    public function test_validation_errors_use_the_api_error_envelope(): void
    {
        Route::post('/api/v1/test-validation', function () {
            throw ValidationException::withMessages(['name' => 'The name is invalid.']);
        });

        $this->postJson('/api/v1/test-validation')
            ->assertUnprocessable()
            ->assertJson([
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Some request fields are invalid.',
                ],
            ]);
    }

    public function test_unexpected_api_errors_do_not_expose_exception_details(): void
    {
        Route::get('/api/v1/test-failure', function () {
            throw new RuntimeException('sensitive backend details');
        });

        $response = $this->getJson('/api/v1/test-failure')
            ->assertInternalServerError()
            ->assertJson([
                'success' => false,
                'error' => [
                    'code' => 'SERVICE_UNAVAILABLE',
                    'message' => 'The service is temporarily unavailable.',
                ],
            ]);

        $this->assertStringNotContainsString('sensitive backend details', $response->getContent());
    }
}
