<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\MemberSessions;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MemberProfileController
{
    public function show(Request $request, MemberSessions $sessions): JsonResponse
    {
        $user = $request->user();
        $this->authorizeMember($user, $sessions);

        return ApiResponse::success($this->profile($user), headers: ['Cache-Control' => 'no-store']);
    }

    public function update(Request $request, MemberSessions $sessions): JsonResponse
    {
        $user = $request->user();
        $this->authorizeMember($user, $sessions);
        $fields = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:80', 'regex:/\A[^<>\p{C}]+\z/u'],
            'nickname' => ['sometimes', 'required', 'regex:/\A[a-z0-9_]{3,20}\z/', Rule::unique('users', 'nickname')->ignore($user->id)],
            'bio' => ['sometimes', 'nullable', 'string', 'max:280'],
            'chat_request_policy' => ['sometimes', 'in:members,friends,nobody'],
            'show_online_status' => ['sometimes', 'boolean'],
            'share_typing' => ['sometimes', 'boolean'],
            'share_receipts' => ['sometimes', 'boolean'],
            'text_size' => ['sometimes', 'integer', 'in:100,115,130'],
            'language' => ['sometimes', 'in:bn,en'],
        ]);
        try {
            User::query()->whereKey($user->id)->where('account_status', 'active')->update($fields);
        } catch (UniqueConstraintViolationException) {
            return ApiResponse::failure('CONFLICT', 'The nickname is already assigned.', 409);
        }

        return ApiResponse::success($this->profile($user->refresh()), headers: ['Cache-Control' => 'no-store']);
    }

    public function blocks(Request $request, MemberSessions $sessions): JsonResponse
    {
        $this->authorizeMember($request->user(), $sessions);
        $page = DB::table('member_blocks as block')->join('users as person', 'person.id', '=', 'block.blocked_user_id')
            ->where('block.user_id', $request->user()->id)->orderBy('block.blocked_user_id')
            ->paginate(25, ['person.id', 'person.nickname']);

        return ApiResponse::success(['items' => $page->items(), 'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null],
            headers: ['Cache-Control' => 'no-store']);
    }

    public function unblock(Request $request, int $id, MemberSessions $sessions): JsonResponse
    {
        $this->authorizeMember($request->user(), $sessions);
        DB::table('member_blocks')->where('user_id', $request->user()->id)->where('blocked_user_id', $id)->delete();

        return ApiResponse::success(['unblocked' => true]);
    }

    private function authorizeMember(User $user, MemberSessions $sessions): void
    {
        $account = $sessions->account($user);
        abort_unless($account['status'] === 'active' && $account['profile_complete'], 403);
    }

    private function profile(User $user): array
    {
        return $user->only(['name', 'nickname', 'bio', 'chat_request_policy', 'language']) + [
            'show_online_status' => (bool) $user->show_online_status,
            'share_typing' => (bool) $user->share_typing,
            'share_receipts' => (bool) $user->share_receipts,
            'text_size' => (int) $user->text_size,
        ];
    }
}
