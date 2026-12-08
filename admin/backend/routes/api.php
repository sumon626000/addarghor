<?php
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\MemberSession;
use App\Http\Controllers\ReadingController;
Route::middleware(MemberSession::class)->get('/books/{book}/reading', [ReadingController::class, 'state'])->whereNumber('book');
Route::middleware(MemberSession::class)->get('/books/{book}/content', [ReadingController::class, 'content'])->whereNumber('book');
Route::middleware(MemberSession::class)->put('/books/{book}/reading/{action}',[ReadingController::class,'write'])->whereNumber('book')->whereIn('action',['progress','bookmark']);
use App\Http\Controllers\CommunityController;
Route::get('/navigation', [\App\Http\Controllers\NavigationConfigurationController::class, 'published'])->middleware('throttle:60,1');
Route::get('/navigation/pages/{slug}', [\App\Http\Controllers\NavigationContentController::class, 'page'])
    ->whereIn('slug', ['terms', 'privacy', 'about'])->middleware('throttle:30,1');
Route::get('/me/purchased-books', [\App\Http\Controllers\NavigationContentController::class, 'purchasedBooks'])
    ->middleware([MemberSession::class, 'throttle:30,1']);

Route::get('/home',[CommunityController::class,'home']);
Route::get('/events',[CommunityController::class,'events']);
Route::middleware(MemberSession::class)->group(function(){
 Route::get('/me/home',[CommunityController::class,'home']);
 Route::get('/me/bookings',[CommunityController::class,'history']);
 Route::put('/me/bookings/{booking}/reminder', [\App\Http\Controllers\BookingTicketController::class, 'remind'])->whereNumber('booking');
 Route::get('/me/bookings/{booking}/ticket', [\App\Http\Controllers\BookingTicketController::class,'show'])->whereNumber('booking');
 Route::post('/me/bookings/{booking}/cancel', [\App\Http\Controllers\BookingTicketController::class,'cancel'])->whereNumber('booking');
 Route::post('/events/{event}/bookings',[CommunityController::class,'reserve'])->whereNumber('event');
});
use App\Http\Controllers\IdentityController;
Route::post('/auth/exchange',[IdentityController::class,'exchange'])->middleware('throttle:10,1');
Route::post('/auth/password', \App\Http\Controllers\MemberPasswordController::class)->middleware('throttle:10,1');
Route::post('/auth/register', [\App\Http\Controllers\MemberPasswordController::class, 'register'])->middleware('throttle:4,10');
Route::post('/auth/guest', \App\Http\Controllers\GuestSessionController::class)->middleware('throttle:10,1');
Route::middleware(MemberSession::class)->group(function(){
 Route::get('/me',[IdentityController::class,'me']);
 Route::post('/auth/logout',[IdentityController::class,'logout']);
});
Route::get('/books',[\App\Http\Controllers\CatalogController::class,'index']);
Route::get('/books/{book}/{kind}', [\App\Http\Controllers\CatalogController::class, 'licensedAsset'])
    ->whereNumber('book')->whereIn('kind', ['cover', 'preview']);
Route::middleware([MemberSession::class,'throttle:60,1'])->group(function(){
 Route::get('/tracks',[\App\Http\Controllers\MusicController::class,'index']);
 Route::post('/tracks/{track}/grant',[\App\Http\Controllers\MusicController::class,'grant'])->whereNumber('track');
 Route::get('/me/playlists',[\App\Http\Controllers\MusicController::class,'playlists']);
 Route::post('/me/playlists',[\App\Http\Controllers\MusicController::class,'save']);
 Route::put('/me/playlists/{playlist}',[\App\Http\Controllers\MusicController::class,'save'])->whereNumber('playlist');
 Route::delete('/me/playlists/{playlist}',[\App\Http\Controllers\MusicController::class,'delete'])->whereNumber('playlist');
});
Route::middleware([MemberSession::class,'throttle:60,1'])->group(function(){
 Route::get('/me/profile',[\App\Http\Controllers\ProfileController::class,'show']);
 Route::get('/me/profile/avatar', [\App\Http\Controllers\ProfileAvatarController::class, 'show']);
 Route::post('/me/profile/avatar', [\App\Http\Controllers\ProfileAvatarController::class, 'upload']);
 Route::delete('/me/profile/avatar', [\App\Http\Controllers\ProfileAvatarController::class, 'remove']);
 Route::patch('/me/profile',[\App\Http\Controllers\ProfileController::class,'update']);
 Route::put('/me/preferences',[\App\Http\Controllers\ProfileController::class,'preferences']);
 Route::get('/me/mode',[\App\Http\Controllers\ProfileController::class,'mode']);
});
Route::get('/demo-music/{track}', [\App\Http\Controllers\MusicController::class, 'demoStream'])
    ->whereNumber('track')->middleware(['signed', 'throttle:30,1'])->name('demo.music.stream');
Route::get('/faq',[\App\Http\Controllers\SupportController::class,'faq']);
Route::middleware([MemberSession::class,'throttle:60,1'])->group(function(){
 Route::get('/notifications/unread-count', [\App\Http\Controllers\NotificationController::class, 'unreadCount']);
 Route::get('/notifications/{id}', [\App\Http\Controllers\NotificationController::class, 'show'])->whereNumber('id');
 Route::get('/notifications',[\App\Http\Controllers\NotificationController::class,'index']);
 Route::put('/notifications/read-all',[\App\Http\Controllers\NotificationController::class,'readAll']);
 Route::put('/notifications/{id}/read',[\App\Http\Controllers\NotificationController::class,'read'])->whereNumber('id');
 Route::get('/tickets',[\App\Http\Controllers\SupportController::class,'index']);
 Route::get('/tickets/{id}',[\App\Http\Controllers\SupportController::class,'show'])->whereNumber('id');
 Route::post('/tickets',[\App\Http\Controllers\SupportController::class,'create'])->middleware('throttle:5,1');
 Route::post('/tickets/{id}/reply',[\App\Http\Controllers\SupportController::class,'reply'])->whereNumber('id')->middleware('throttle:10,1');
 Route::post('/tickets/{id}/reopen',[\App\Http\Controllers\SupportController::class,'reopen'])->whereNumber('id');
});
Route::middleware([MemberSession::class,'throttle:10,1'])->group(function(){
 Route::post('/me/deletion-request',[\App\Http\Controllers\WebsiteFollowupController::class,'deletion']);
 Route::post('/me/presence',[\App\Http\Controllers\WebsiteFollowupController::class,'heartbeat']);
});
Route::middleware([MemberSession::class,'throttle:30,1'])->get('/me/book-orders/{order}',[\App\Http\Controllers\PaymentStatusController::class,'bookOrder']);
Route::get('/app/version',[\App\Http\Controllers\ReleaseController::class,'status'])->middleware('throttle:30,1');

Route::get("/packages",[\App\Http\Controllers\PackageCatalogController::class,"index"])->middleware("throttle:60,1");
Route::middleware([MemberSession::class,'throttle:30,1'])->group(function(){
 Route::get('/me/membership-orders',[\App\Http\Controllers\MembershipOrderController::class,'index']);
 Route::get('/me/membership-orders/{id}',[\App\Http\Controllers\MembershipOrderController::class,'show'])->whereUuid('id');
});

// Incoming payments must remain reconcilable even when new checkout is disabled.
Route::post('/payments/uddoktapay/webhook',[\App\Http\Controllers\MembershipWebhookController::class,'receive'])->middleware('throttle:60,1');
Route::middleware([MemberSession::class,'throttle:5,1'])->group(function(){
 Route::post('/me/membership-orders',[\App\Http\Controllers\MembershipOrderController::class,'create']);
 Route::post('/me/membership-orders/{id}/checkout',[\App\Http\Controllers\MembershipCheckoutController::class,'start'])->whereUuid('id');
});

Route::middleware([MemberSession::class,'throttle:30,1'])->get('/me/membership-orders/{id}/invoice',[\App\Http\Controllers\MembershipOrderController::class,'invoice'])->whereUuid('id');

Route::get('/demo-library/{kind}/{file}', [\App\Http\Controllers\CatalogController::class, 'demoAsset'])
    ->whereIn('kind', ['covers', 'samples'])->where('file', '[0-9]+\.(png|pdf|epub)');
Route::middleware(MemberSession::class)->prefix('chat/groups')->group(function () {
    Route::get('/', [\App\Http\Controllers\GroupChatController::class, 'index']);
    Route::get('/{group}/info', [\App\Http\Controllers\GroupChatController::class, 'info'])->whereNumber('group');
    Route::get('/{group}/members', [\App\Http\Controllers\GroupChatController::class, 'roster'])->whereNumber('group');
    Route::get('/{group}/messages', [\App\Http\Controllers\GroupChatController::class, 'messages'])->whereNumber('group');
    Route::put('/{group}/messages/{message}/reaction', [\App\Http\Controllers\GroupChatController::class, 'react'])->whereNumber(['group', 'message']);
    Route::get('/{group}/messages/{message}/photo', [\App\Http\Controllers\GroupChatController::class, 'photo'])->whereNumber(['group', 'message']);
    Route::get('/{group}/avatars/{author}', [\App\Http\Controllers\GroupChatController::class, 'avatar'])
        ->whereNumber(['group', 'author']);
    Route::post('/{group}/messages', [\App\Http\Controllers\GroupChatController::class, 'send'])->whereNumber('group');
});
Route::post('/auth/demo-guest', \App\Http\Controllers\DemoGuestController::class)->middleware('throttle:10,1');

Route::middleware([MemberSession::class, 'throttle:60,1'])->prefix('chat/private')->group(function () {
    Route::get('/', [\App\Http\Controllers\DirectChatController::class, 'index']);
    Route::post('/member-blocks', [\App\Http\Controllers\DirectChatController::class, 'blockMember']);
    Route::post('/requests', [\App\Http\Controllers\DirectChatController::class, 'invite']);
    Route::post('/{thread}/access', [\App\Http\Controllers\DirectChatController::class, 'change'])->whereNumber('thread');
    Route::put('/{thread}/messages/{message}/reaction', [\App\Http\Controllers\DirectChatController::class, 'react'])->whereNumber(['thread', 'message']);
    Route::get('/{thread}/messages/{message}/photo', [\App\Http\Controllers\DirectChatController::class, 'photo'])->whereNumber(['thread', 'message']);
    Route::get('/{thread}/info', [\App\Http\Controllers\DirectChatController::class, 'info'])->whereNumber('thread');
    Route::get('/{thread}/messages', [\App\Http\Controllers\DirectChatController::class, 'messages'])->whereNumber('thread');
    Route::post('/{thread}/messages', [\App\Http\Controllers\DirectChatController::class, 'send'])->whereNumber('thread');
});
Route::middleware([MemberSession::class, 'throttle:30,1'])->prefix('community')->group(function () {
    Route::get('/', [\App\Http\Controllers\CommunityBoardController::class, 'index']);
    Route::post('/deeds', [\App\Http\Controllers\CommunityBoardController::class, 'deed'])->middleware('throttle:5,1');
    Route::post('/{post}/join-discussion', [\App\Http\Controllers\CommunityBoardController::class, 'joinDiscussion'])->whereNumber('post');
    Route::put('/{post}/vote', [\App\Http\Controllers\CommunityBoardController::class, 'vote'])->whereNumber('post');
    Route::put('/{post}/reminder', [\App\Http\Controllers\CommunityBoardController::class, 'reminder'])->whereNumber('post');
    Route::put('/{post}/share', [\App\Http\Controllers\CommunityBoardController::class, 'share'])->whereNumber('post');
    Route::post('/{post}/report', [\App\Http\Controllers\MemberReportController::class, 'board'])->whereNumber('post')->middleware('throttle:5,1');
});

Route::get('/search', [\App\Http\Controllers\SearchController::class, 'discover'])->middleware('throttle:30,1');
Route::get('/me/search', [\App\Http\Controllers\SearchController::class, 'conversations'])
    ->middleware([MemberSession::class, 'throttle:30,1']);

Route::middleware([MemberSession::class, 'throttle:20,1'])->prefix('me/notification-settings')->group(function () {
    Route::get('/', [\App\Http\Controllers\AlertSettingsController::class, 'index']);
    Route::put('/', [\App\Http\Controllers\AlertSettingsController::class, 'save']);
    Route::put('/groups/{group}', [\App\Http\Controllers\AlertSettingsController::class, 'mute'])->whereNumber('group');
    Route::put('/device', [\App\Http\Controllers\AlertSettingsController::class, 'register']);
});

Route::middleware([MemberSession::class, 'throttle:30,1'])->group(function () {
    Route::get('/me/activity', [\App\Http\Controllers\MemberActivityController::class, 'show']);
    Route::get('/me/home-personalization', [\App\Http\Controllers\MemberHomeController::class, 'show']);
    Route::put('/me/home-personalization', [\App\Http\Controllers\MemberHomeController::class, 'save']);
});

Route::middleware([MemberSession::class, 'throttle:20,1'])->prefix('me/security')->group(function () {
    Route::get('/', [\App\Http\Controllers\AccountSecurityController::class, 'index']);
    Route::delete('/devices/{device}', [\App\Http\Controllers\AccountSecurityController::class, 'revoke'])->whereUuid('device');
    Route::post('/identity-change', [\App\Http\Controllers\AccountSecurityController::class, 'changeIdentity'])->middleware('throttle:5,1');
});

Route::middleware([MemberSession::class, 'throttle:20,1'])->group(function () {
    Route::get('/me/reports', [\App\Http\Controllers\MemberReportController::class, 'index']);
    Route::post('/me/reports', [\App\Http\Controllers\MemberReportController::class, 'create'])->middleware('throttle:5,1');
});
