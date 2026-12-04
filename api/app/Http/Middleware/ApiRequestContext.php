<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ApiRequestContext
{
    public const REQUEST_ID = 'api_request_id';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('api/*')) {
            return $next($request);
        }

        $requestId = $request->header('X-Request-ID');
        if (! is_string($requestId) || ! Str::isUuid($requestId)) {
            $requestId = (string) Str::uuid();
        }
        $request->attributes->set(self::REQUEST_ID, $requestId);

        $startedAt = hrtime(true);
        $context = [
            'request_id' => $requestId,
            'method' => $request->method(),
        ];

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            $context['route'] = $request->route()?->uri() ?? 'unmatched';
            Log::error('api.request.exception', $context + [
                'exception' => $exception::class,
                'duration_ms' => (hrtime(true) - $startedAt) / 1_000_000,
            ]);
            throw $exception;
        }

        $context['route'] = $request->route()?->uri() ?? 'unmatched';
        $status = $response->getStatusCode();
        $response->headers->set('X-Request-ID', $requestId);
        Log::log(
            $status >= 500 ? 'error' : ($status >= 400 ? 'notice' : 'info'),
            'api.request.completed',
            $context + [
                'status' => $status,
                'duration_ms' => (hrtime(true) - $startedAt) / 1_000_000,
            ],
        );

        return $response;
    }
}
