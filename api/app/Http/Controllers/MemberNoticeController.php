<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Services\FullFeatures;
use App\Services\MemberNotices;
use App\Services\PublicConfiguration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class MemberNoticeController
{
    public function index(Request $request, MemberNotices $notices): JsonResponse
    {
        $page = DB::table('member_notices')->where('user_id', $request->user()->id)
            ->whereNull('dismissed_at')
            ->orderByDesc('id')->paginate(20, ['id', 'kind', 'reference', 'created_at', 'read_at']);
        $templates = app(PublicConfiguration::class)->formData()['notice_templates'] ?? [];

        return ApiResponse::success([
            'items' => collect($page->items())->map(fn ($row) => $this->payload($row, $notices, $templates)),
            'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null,
        ], headers: ['Cache-Control' => 'no-store']);
    }

    public function show(Request $request, int $id, MemberNotices $notices): JsonResponse
    {
        $row = DB::table('member_notices')->where('user_id', $request->user()->id)
            ->whereNull('dismissed_at')->where('id', $id)->first();
        abort_if($row === null, 404);

        $templates = app(PublicConfiguration::class)->formData()['notice_templates'] ?? [];

        return ApiResponse::success($this->payload($row, $notices, $templates), headers: ['Cache-Control' => 'no-store']);
    }

    public function unread(Request $request): JsonResponse
    {
        $count = DB::table('member_notices')->where('user_id', $request->user()->id)
            ->whereNull('dismissed_at')->whereNull('read_at')->count();

        return ApiResponse::success(['count' => $count], headers: ['Cache-Control' => 'no-store']);
    }

    public function readAll(Request $request): JsonResponse
    {
        DB::table('member_notices')->where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return ApiResponse::success(['read' => true]);
    }

    public function dismiss(Request $request, int $id): JsonResponse
    {
        $query = DB::table('member_notices')->where('user_id', $request->user()->id)->where('id', $id);
        abort_unless((clone $query)->exists(), 404);
        $query->whereNull('dismissed_at')->update(['dismissed_at' => now(), 'push_done_at' => now()]);

        return ApiResponse::success(['dismissed' => true]);
    }

    private function payload(object $row, MemberNotices $notices, array $templates): array
    {
        return [
            'id' => $row->id, 'kind' => $row->kind, 'reference' => $row->reference,
            'created_at' => $row->created_at, 'read' => $row->read_at !== null,
            'destination' => $notices->destination($row->kind),
            'title' => ['bn' => $notices->title($row->kind, 'bn', $templates), 'en' => $notices->title($row->kind, 'en', $templates)],
        ];
    }

    public function read(Request $request, int $id): JsonResponse
    {
        $notice = DB::table('member_notices')->where('user_id', $request->user()->id)->whereNull('dismissed_at')->where('id', $id);
        abort_unless((clone $notice)->exists(), 404);
        $notice->whereNull('read_at')->update(['read_at' => now()]);

        return ApiResponse::success(['read' => true]);
    }

    public function settings(Request $request, MemberNotices $notices): JsonResponse
    {
        return ApiResponse::success($notices->settings($request->user()->id) + [
            'promo_available' => app(FullFeatures::class)->enabled('promo_notifications'),
        ]);
    }

    public function updateSettings(Request $request, MemberNotices $notices): JsonResponse
    {
        $data = $request->validate([
            'adda' => 'required|boolean', 'announcement' => 'required|boolean', 'membership' => 'required|boolean', 'chat' => 'sometimes|boolean',
            'hide_preview' => 'required|boolean', 'promos' => 'sometimes|boolean', 'quiet_start' => 'nullable|required_with:quiet_end|integer|between:0,1439',
            'quiet_end' => 'nullable|required_with:quiet_start|integer|between:0,1439|different:quiet_start',
        ]) + ['quiet_start' => null, 'quiet_end' => null, 'chat' => $notices->settings($request->user()->id)['chat'],
            'promos' => $notices->settings($request->user()->id)['promos']];
        if (! app(FullFeatures::class)->enabled('promo_notifications')) {
            $data['promos'] = false;
        }
        DB::table('member_notice_settings')->upsert(
            [['user_id' => $request->user()->id] + $data], ['user_id'], array_keys(MemberNotices::PREFERENCES),
        );

        return $this->settings($request, $notices);
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:2048', 'regex:/\A[A-Za-z0-9:_-]+\z/']]);
        $session = $request->attributes->get('member_session')->id;
        $hash = hash('sha256', $data['token']);

        DB::transaction(function () use ($session, $hash, $data): void {
            abort_unless(DB::table('member_sessions')->where('id', $session)->lockForUpdate()->first(), 401);
            DB::table('member_push_tokens')->where('token_hash', $hash)->where('session_id', '!=', $session)->delete();
            DB::table('member_push_tokens')->upsert([[
                'session_id' => $session, 'token_hash' => $hash, 'encrypted_token' => Crypt::encryptString($data['token']),
                'updated_at' => now(),
            ]], ['session_id'], ['token_hash', 'encrypted_token', 'updated_at']);
        }, 3);

        return ApiResponse::success(['registered' => true]);
    }

    public function unregister(Request $request): JsonResponse
    {
        DB::table('member_push_tokens')->where('session_id', $request->attributes->get('member_session')->id)->delete();

        return ApiResponse::success(['registered' => false]);
    }
}
