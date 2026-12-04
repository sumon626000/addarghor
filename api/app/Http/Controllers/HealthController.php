<?php

namespace App\Http\Controllers;

use App\Http\Middleware\ApiRequestContext;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Throwable;

class HealthController
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('SELECT 1');
            Redis::connection()->ping();
        } catch (Throwable $exception) {
            Log::warning('api.health.dependency_unavailable', [
                'request_id' => request()->attributes->get(
                    ApiRequestContext::REQUEST_ID,
                ),
                'exception' => $exception::class,
            ]);

            return ApiResponse::failure(
                'SERVICE_UNAVAILABLE',
                'The service is temporarily unavailable.',
                503,
            );
        }

        return ApiResponse::success(['status' => 'ok']);
    }
}
