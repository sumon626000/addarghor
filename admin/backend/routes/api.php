<?php
use Illuminate\Support\Facades\Route;
use App\Http\Middleware\MemberSession;
use App\Http\Controllers\ReadingController;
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
 Route::post('/events/{event}/bookings',[CommunityController::class,'reserve'])->whereNumber('event');
});
use App\Http\Controllers\IdentityController;
Route::post('/auth/exchange',[IdentityController::class,'exchange'])->middleware('throttle:10,1');
Route::middleware(MemberSession::class)->group(function(){
 Route::get('/me',[IdentityController::class,'me']);
 Route::post('/auth/logout',[IdentityController::class,'logout']);
});
Route::get('/books',[\App\Http\Controllers\CatalogController::class,'index']);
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
 Route::patch('/me/profile',[\App\Http\Controllers\ProfileController::class,'update']);
 Route::put('/me/preferences',[\App\Http\Controllers\ProfileController::class,'preferences']);
 Route::get('/me/mode',[\App\Http\Controllers\ProfileController::class,'mode']);
});
Route::get('/faq',[\App\Http\Controllers\SupportController::class,'faq']);
Route::middleware([MemberSession::class,'throttle:60,1'])->group(function(){
 Route::get('/notifications/unread-count', [\App\Http\Controllers\NotificationController::class, 'unreadCount']);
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
