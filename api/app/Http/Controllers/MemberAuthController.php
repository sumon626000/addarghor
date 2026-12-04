<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Services\MemberSessions;
use App\Services\OtpCodes;
use App\Services\PublicConfiguration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberAuthController
{
    public function requestOtp(Request $request, OtpCodes $otp, PublicConfiguration $configuration): JsonResponse
    {
        abort_unless($configuration->snapshot()['flags']['auth_method'] === 'mobile_otp', 403);
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:16'],
            'device_id' => ['required', 'uuid'],
            'locale' => ['required', 'in:bn,en'],
        ]);

        return ApiResponse::success($otp->send(
            OtpCodes::normalizePhone($data['phone']), $data['device_id'], (string) $request->ip(), $data['locale'],
        ));
    }

    public function verifyOtp(Request $request, OtpCodes $otp, MemberSessions $sessions, PublicConfiguration $configuration): JsonResponse
    {
        abort_unless($configuration->snapshot()['flags']['auth_method'] === 'mobile_otp', 403);
        $data = $request->validate([
            'challenge_id' => ['required', 'uuid'],
            'device_id' => ['required', 'uuid'],
            'code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/'],
            'locale' => ['required', 'in:bn,en'],
        ]);

        $result = $otp->verify($data['challenge_id'], $data['device_id'], $data['code'],
            fn (string $phone): array => $sessions->login($phone, $data['device_id'], $data['locale']),
        );
        if (is_string($result)) {
            return ApiResponse::failure($result, 'The verification code could not be accepted.', $result === 'OTP_LOCKED' ? 429 : 422);
        }

        return ApiResponse::success($result)->header('Cache-Control', 'no-store');
    }

    public function refresh(Request $request, MemberSessions $sessions): JsonResponse
    {
        $data = $request->validate(['refresh_token' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/']]);

        return ApiResponse::success($sessions->refresh($data['refresh_token']))->header('Cache-Control', 'no-store');
    }
}
