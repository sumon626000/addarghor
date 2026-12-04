<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\MemberSessions;
use App\Services\OperationsAnalytics;
use App\Services\PublicConfiguration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MemberAccountController
{
    public function show(Request $request, MemberSessions $sessions): JsonResponse
    {
        return $this->privateResponse($sessions->account($request->user()));
    }

    public function nickname(Request $request): JsonResponse
    {
        $data = $request->validate(['nickname' => ['required', 'string', 'regex:/\A[a-z0-9_]{3,20}\z/']]);

        return $this->privateResponse([
            'available' => ! User::query()->where('nickname', $data['nickname'])
                ->whereKeyNot($request->user()->id)->exists(),
        ]);
    }

    public function profile(Request $request, PublicConfiguration $configuration, MemberSessions $sessions): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->account_status === 'active', 403);
        abort_if($user->consented_at !== null, 409);
        $data = $request->validate([
            'nickname' => ['required', 'string', 'regex:/\A[a-z0-9_]{3,20}\z/'],
            'name' => ['required', 'string', 'max:80', 'regex:/\A[^<>\p{C}]+\z/u'],
            'dob' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'],
            'email' => ['nullable', 'email', 'max:254'],
            'locale' => ['required', 'in:bn,en'],
            'consent' => ['accepted'],
        ]);
        $age = (int) $configuration->snapshot()['flags']['min_age'];
        if (Carbon::parse($data['dob'])->greaterThan(now()->subYears($age)->startOfDay())) {
            return ApiResponse::failure('UNDER_AGE', 'Minimum age requirement is not met.', 403);
        }

        try {
            $email = $user->email_password_enabled ? $user->email : ($data['email'] ?? null);
            $changed = User::query()->whereKey($user->id)->where('account_status', 'active')
                ->whereNull('consented_at')->update([
                    'nickname' => $data['nickname'], 'name' => $data['name'], 'dob' => $data['dob'],
                    'email' => $email, 'email_verified_at' => $email === $user->email ? $user->email_verified_at : null,
                    'language' => $data['locale'], 'consented_at' => now(),
                ]);
            abort_unless($changed === 1, 409);
        } catch (UniqueConstraintViolationException) {
            return ApiResponse::failure('CONFLICT', 'The nickname or email is already assigned.', 409);
        }

        return $this->privateResponse($sessions->account($user->refresh()));
    }

    public function logout(Request $request): JsonResponse
    {
        DB::table('member_sessions')->where('id', $request->attributes->get('member_session')->id)
            ->where('user_id', $request->user()->id)->delete();

        return $this->privateResponse(['logged_out' => true]);
    }

    public function devices(Request $request, PublicConfiguration $configuration): JsonResponse
    {
        abort_if($configuration->snapshot()['flags']['single_device'], 403);
        $current = $request->attributes->get('member_session')->id;
        $devices = DB::table('member_sessions')->where('user_id', $request->user()->id)
            ->where('refresh_expires_at', '>', now())->orderByDesc('updated_at')
            ->get(['id', 'updated_at'])->map(fn (object $row): array => [
                'id' => $row->id, 'last_active_at' => $row->updated_at, 'current' => $row->id === $current,
            ]);

        return $this->privateResponse(['devices' => $devices]);
    }

    public function revoke(Request $request, string $id, PublicConfiguration $configuration): JsonResponse
    {
        abort_if($configuration->snapshot()['flags']['single_device'], 403);
        abort_unless(DB::table('member_sessions')->where('id', $id)
            ->where('user_id', $request->user()->id)->delete() === 1, 404);

        return $this->privateResponse(['revoked' => true]);
    }

    public function export(Request $request): JsonResponse
    {
        return $this->privateResponse([
            'account' => $request->user()->only(['name', 'nickname', 'email', 'phone', 'dob', 'language',
                'bio', 'chat_request_policy', 'show_online_status', 'text_size', 'consented_at', 'created_at']),
            'exported_at' => now()->toISOString(),
        ]);
    }

    public function delete(Request $request): JsonResponse
    {
        $request->validate(['confirmation' => ['required', 'in:DELETE']]);
        DB::transaction(function () use ($request): void {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            DB::table('otp_codes')->where('phone', $user->phone)->delete();
            app(OperationsAnalytics::class)->erase($user->id);
            $user->delete();
        });

        return $this->privateResponse(['deleted' => true]);
    }

    private function privateResponse(array $data): JsonResponse
    {
        return ApiResponse::success($data)->header('Cache-Control', 'no-store');
    }
}
