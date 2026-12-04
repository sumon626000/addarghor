<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Services\AddaGate;
use App\Services\AddaMode;
use App\Services\PublicConfiguration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddaGateController
{
    public function qr(Request $request, AddaGate $gate): JsonResponse
    {
        return ApiResponse::success($gate->issue($request->user(), $request->attributes->get('member_session')->id),
            headers: ['Cache-Control' => 'private, no-store']);
    }

    public function mode(Request $request, AddaMode $mode): JsonResponse
    {
        $event = $mode->forMember($request->user()->id);
        $contact = app(PublicConfiguration::class)->snapshot()['company']->phone ?? null;
        $end = $event ? ($event->mode_until ?? $event->effectiveEnd()) : null;

        return ApiResponse::success(['active' => $event !== null, 'title' => $event?->title,
            'ends_at' => $end?->toISOString(), 'seconds_left' => $end ? max(0, $end->timestamp - now()->timestamp) : 0,
            'phone' => $event ? ($event->organizer_phone ?: $contact) : null],
            headers: ['Cache-Control' => 'private, no-store']);
    }
}
