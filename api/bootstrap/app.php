<?php

use App\Http\Middleware\ApiRequestContext;
use App\Http\Responses\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(ApiRequestContext::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = match (true) {
                $exception instanceof ValidationException => 422,
                $exception instanceof AuthenticationException => 401,
                $exception instanceof AuthorizationException => 403,
                $exception instanceof ModelNotFoundException,
                $exception instanceof NotFoundHttpException => 404,
                $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
                default => 500,
            };
            $code = match ($status) {
                400 => 'BAD_REQUEST',
                401 => 'UNAUTHENTICATED',
                403 => 'FORBIDDEN',
                404 => 'NOT_FOUND',
                409 => 'CONFLICT',
                413 => 'PAYLOAD_TOO_LARGE',
                422 => 'VALIDATION_ERROR',
                429 => 'RATE_LIMITED',
                default => $status >= 500 ? 'SERVICE_UNAVAILABLE' : 'REQUEST_FAILED',
            };
            $message = match ($code) {
                'BAD_REQUEST' => 'The request could not be understood.',
                'UNAUTHENTICATED' => 'Authentication is required.',
                'FORBIDDEN' => 'This action is not permitted.',
                'NOT_FOUND' => 'The requested resource was not found.',
                'CONFLICT' => 'The request conflicts with current state.',
                'PAYLOAD_TOO_LARGE' => 'The request payload is too large.',
                'VALIDATION_ERROR' => 'Some request fields are invalid.',
                'RATE_LIMITED' => 'Too many requests.',
                'SERVICE_UNAVAILABLE' => 'The service is temporarily unavailable.',
                default => 'The request could not be completed.',
            };
            $headers = $exception instanceof HttpExceptionInterface
                ? $exception->getHeaders()
                : [];
            $requestId = $request->attributes->get(ApiRequestContext::REQUEST_ID);
            if (is_string($requestId)) {
                $headers['X-Request-ID'] = $requestId;
            }

            return ApiResponse::failure($code, $message, $status, $headers);
        });
    })->create();
