<?php

use App\Http\Controllers\AddaGateController;
use App\Http\Controllers\AppReleaseController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\DiscussionGroupController;
use App\Http\Controllers\DiscussionMessageController;
use App\Http\Controllers\EmailMemberController;
use App\Http\Controllers\FullRewardsController;
use App\Http\Controllers\FullStoreController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\MemberAccountController;
use App\Http\Controllers\MemberAuthController;
use App\Http\Controllers\MemberAvatarController;
use App\Http\Controllers\MemberNoticeController;
use App\Http\Controllers\MemberProfileController;
use App\Http\Controllers\MembershipPackageController;
use App\Http\Controllers\MusicController;
use App\Http\Controllers\PaymentOrderController;
use App\Http\Controllers\PaymentReceiptController;
use App\Http\Controllers\PrivateMessageController;
use App\Http\Controllers\PrivateThreadController;
use App\Http\Controllers\PublicConfigurationController;
use App\Http\Controllers\SupportController;
use App\Http\Middleware\AuthenticateMember;
use App\Http\Responses\ApiResponse;
use App\Services\LocalSmsProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::get('/health', HealthController::class)->name('api.v1.health');
    Route::get('/config', PublicConfigurationController::class)->name('api.v1.config');
    Route::get('/updates/latest', [AppReleaseController::class, 'latest'])->middleware('throttle:15,1');
    Route::get('/updates/files/{id}', [AppReleaseController::class, 'file'])->whereNumber('id');
    Route::get('/faq', [SupportController::class, 'faq']);
    Route::get('/policies', [SupportController::class, 'policies']);
    Route::get('/music/tracks/{id}/stream', [MusicController::class, 'stream'])->whereNumber('id');
    Route::get('/packages', [MembershipPackageController::class, 'index']);
    Route::get('/packages/{code}', [MembershipPackageController::class, 'show']);

    Route::post('/auth/otp/request', [MemberAuthController::class, 'requestOtp']);
    Route::post('/auth/otp/verify', [MemberAuthController::class, 'verifyOtp']);
    Route::post('/auth/refresh', [MemberAuthController::class, 'refresh']);
    Route::post('/auth/email/{intent}', [EmailMemberController::class, 'start'])->whereIn('intent', ['register', 'login', 'forgot'])->middleware('throttle:8,1');
    Route::post('/auth/email/verify', [EmailMemberController::class, 'verify'])->middleware('throttle:15,1');
    Route::post('/auth/email/reset', [EmailMemberController::class, 'reset'])->middleware('throttle:15,1');

    if (app()->isLocal()) {
        Route::get('/dev/otp', function (Request $request) {
            abort_unless(app()->isLocal(), 404);

            $data = $request->validate(['challenge_id' => ['required', 'uuid'], 'device_id' => ['required', 'uuid']]);
            $phone = DB::table('otp_codes')->where('id', $data['challenge_id'])
                ->where('device_id', $data['device_id'])->where('expires_at', '>', now())->value('phone');
            abort_unless(is_string($phone), 404);
            $code = Cache::get(LocalSmsProvider::key($phone));
            abort_unless(is_string($code), 404);

            return ApiResponse::success(['code' => $code])->header('Cache-Control', 'no-store');
        });
    }

    Route::post('/payments/uddoktapay/webhook', [PaymentOrderController::class, 'webhook']);

    Route::middleware(AuthenticateMember::class)->group(function () {
        Route::get('/full/store/{type}', [FullStoreController::class, 'index'])->whereIn('type', ['emoji', 'book', 'bundle']);
        Route::get('/full/art/{code}', [FullStoreController::class, 'art'])->where('code', '[a-z0-9_-]{1,48}');
        Route::get('/full/books/{id}/reviews', [FullStoreController::class, 'reviews'])->whereNumber('id');
        Route::put('/full/books/{id}/review', [FullStoreController::class, 'review'])->whereNumber('id');
        Route::put('/full/books/{id}/wishlist', [FullStoreController::class, 'wishlist'])->whereNumber('id');
        Route::get('/full/refunds', [FullStoreController::class, 'refunds']);
        Route::post('/full/refunds/{id}', [FullStoreController::class, 'refund'])->whereUuid('id');
        Route::get('/full/rewards', [FullRewardsController::class, 'index']);
        Route::post('/full/rewards/claim', [FullRewardsController::class, 'claim']);
        Route::post('/full/rewards/referral', [FullRewardsController::class, 'referral']);
        Route::put('/groups/{group}/messages/{message}/reaction', [FullRewardsController::class, 'reaction'])->whereNumber(['group', 'message']);
        Route::post('/auth/email/link/request', [EmailMemberController::class, 'linkRequest']);
        Route::post('/auth/email/link/verify', [EmailMemberController::class, 'link']);
        Route::put('/auth/email/password', [EmailMemberController::class, 'password']);
        Route::get('/me/avatar', [MemberAvatarController::class, 'show']);
        Route::put('/me/avatar', [MemberAvatarController::class, 'save'])->middleware('throttle:5,1');
        Route::delete('/me/avatar', [MemberAvatarController::class, 'destroy']);
        Route::get('/me/qr-token', [AddaGateController::class, 'qr']);
        Route::get('/me/adda-mode', [AddaGateController::class, 'mode']);
        Route::get('/policies/pending', [SupportController::class, 'pending']);
        Route::post('/policies/consent', [SupportController::class, 'consent']);
        Route::get('/tickets', [SupportController::class, 'tickets']);
        Route::post('/tickets', [SupportController::class, 'submit'])->middleware('throttle:8,1');
        Route::get('/tickets/{id}', [SupportController::class, 'ticket'])->whereNumber('id');
        Route::get('/music', [MusicController::class, 'index']);
        Route::post('/music/tracks/{id}/ticket', [MusicController::class, 'ticket'])->whereNumber('id');
        Route::put('/music/tracks/{id}/favorite', [MusicController::class, 'favorite'])->whereNumber('id');
        Route::get('/music/playlists', [MusicController::class, 'playlists']);
        Route::post('/music/playlists', [MusicController::class, 'savePlaylist']);
        Route::get('/music/playlists/{id}', [MusicController::class, 'playlist'])->whereNumber('id');
        Route::put('/music/playlists/{id}', [MusicController::class, 'savePlaylist'])->whereNumber('id');
        Route::delete('/music/playlists/{id}', [MusicController::class, 'deletePlaylist'])->whereNumber('id');
        Route::get('/library', [LibraryController::class, 'index']);
        Route::get('/library/books/{id}', [LibraryController::class, 'show'])->whereNumber('id');
        Route::prefix('/library/editions/{id}')->whereNumber('id')->group(function () {
            Route::post('/grant', [LibraryController::class, 'grant']);
            Route::get('/pages/{page}', [LibraryController::class, 'page'])->whereNumber('page');
            Route::put('/progress', [LibraryController::class, 'progress']);
            Route::get('/annotations', [LibraryController::class, 'annotations']);
            Route::put('/annotations/{page}', [LibraryController::class, 'annotate'])->whereNumber('page');
        });
        Route::get('/chat/people', [PrivateThreadController::class, 'people'])->middleware('throttle:20,1');
        Route::post('/chat/block-by-nickname', [PrivateThreadController::class, 'blockByNickname']);
        Route::get('/chat/threads', [PrivateThreadController::class, 'index']);
        Route::post('/chat/threads', [PrivateThreadController::class, 'create']);
        Route::post('/me/blocked-members/{id}', [PrivateThreadController::class, 'block'])->whereNumber('id');
        Route::prefix('/chat/threads/{id}')->whereNumber('id')->group(function () {
            Route::put('/request', [PrivateThreadController::class, 'decide']);
            Route::get('/messages', [PrivateMessageController::class, 'index']);
            Route::post('/messages', [PrivateMessageController::class, 'send']);
            Route::put('/typing', [PrivateMessageController::class, 'typing']);
            Route::delete('/messages/{message}', [PrivateMessageController::class, 'delete'])->whereNumber('message');
            Route::post('/messages/{message}/report', [PrivateMessageController::class, 'report'])->whereNumber('message');
            Route::put('/messages/{message}/reaction', [PrivateMessageController::class, 'reaction'])->whereNumber('message');
        });
        Route::get('/groups', [DiscussionGroupController::class, 'index']);
        Route::post('/groups', [DiscussionGroupController::class, 'create']);
        Route::prefix('/groups/{group}')->whereNumber('group')->group(function () {
            Route::post('/join', [DiscussionGroupController::class, 'join']);
            Route::get('/members', [DiscussionGroupController::class, 'people']);
            Route::put('/members/{member}', [DiscussionGroupController::class, 'decide'])->whereNumber('member');
            Route::put('/preferences', [DiscussionGroupController::class, 'preferences']);
            Route::post('/realtime', [DiscussionGroupController::class, 'realtime']);
            Route::get('/messages', [DiscussionMessageController::class, 'index']);
            Route::post('/messages', [DiscussionMessageController::class, 'send']);
            Route::delete('/messages/{id}', [DiscussionMessageController::class, 'delete'])->whereNumber('id');
            Route::post('/messages/{id}/report', [DiscussionMessageController::class, 'report'])->whereNumber('id');
        });
        Route::get('/home', [CommunityController::class, 'home']);
        Route::get('/addas', [CommunityController::class, 'addas']);
        Route::get('/addas/{id}', [CommunityController::class, 'showAdda'])->whereNumber('id');
        Route::post('/addas/{adda}/booking', [CommunityController::class, 'book']);
        Route::delete('/addas/{adda}/booking', [CommunityController::class, 'cancel']);
        Route::get('/announcements', [CommunityController::class, 'announcements']);
        Route::get('/announcements/{id}', [CommunityController::class, 'showAnnouncement'])->whereNumber('id');
        Route::put('/announcements/{id}/read', [CommunityController::class, 'readAnnouncement'])->whereNumber('id');
        Route::get('/notifications', [MemberNoticeController::class, 'index']);
        Route::get('/notifications/unread', [MemberNoticeController::class, 'unread']);
        Route::get('/notifications/{id}', [MemberNoticeController::class, 'show'])->whereNumber('id');
        Route::put('/notifications/read', [MemberNoticeController::class, 'readAll']);
        Route::put('/notifications/{id}/read', [MemberNoticeController::class, 'read'])->whereNumber('id');
        Route::delete('/notifications/{id}', [MemberNoticeController::class, 'dismiss'])->whereNumber('id');
        Route::get('/notification-settings', [MemberNoticeController::class, 'settings']);
        Route::put('/notification-settings', [MemberNoticeController::class, 'updateSettings']);
        Route::put('/push-token', [MemberNoticeController::class, 'register']);
        Route::delete('/push-token', [MemberNoticeController::class, 'unregister']);
        Route::post('/payments/uddoktapay/callback', [PaymentOrderController::class, 'callback']);
        Route::post('/orders', [PaymentOrderController::class, 'store']);
        Route::get('/orders', [PaymentOrderController::class, 'index']);
        Route::get('/receipts/{id}', [PaymentReceiptController::class, 'show'])->whereUuid('id');
        Route::get('/me/membership', [PaymentReceiptController::class, 'membership']);
        Route::get('/orders/{id}', [PaymentOrderController::class, 'show'])->whereUuid('id');
        Route::post('/orders/{id}/recheck', [PaymentOrderController::class, 'recheck'])->whereUuid('id');
        Route::get('/me', [MemberAccountController::class, 'show']);
        Route::get('/me/profile', [MemberProfileController::class, 'show']);
        Route::patch('/me/profile', [MemberProfileController::class, 'update']);
        Route::get('/me/blocked-members', [MemberProfileController::class, 'blocks']);
        Route::delete('/me/blocked-members/{id}', [MemberProfileController::class, 'unblock'])->whereNumber('id');
        Route::get('/me/export', [MemberAccountController::class, 'export']);
        Route::delete('/me', [MemberAccountController::class, 'delete']);
        Route::get('/auth/nickname', [MemberAccountController::class, 'nickname']);
        Route::post('/auth/profile', [MemberAccountController::class, 'profile']);
        Route::post('/auth/logout', [MemberAccountController::class, 'logout']);
        Route::get('/auth/devices', [MemberAccountController::class, 'devices']);
        Route::delete('/auth/devices/{id}', [MemberAccountController::class, 'revoke'])->whereUuid('id');
    });

    Route::fallback(fn () => ApiResponse::failure(
        'NOT_FOUND',
        'The requested resource was not found.',
        404,
    ));
});
