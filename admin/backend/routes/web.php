<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebsiteController;
use App\Http\Controllers\AnalyticsController;
Route::post('/admin/locale', \App\Http\Controllers\AdminLocaleController::class)->middleware('throttle:30,1')->name('admin.locale');
Route::get('/',[WebsiteController::class,'index']);
Route::get('/pages/{slug}',[WebsiteController::class,'page'])->where('slug','[a-z0-9-]+');
Route::get('/events',[WebsiteController::class,'events']);
Route::get('/faq',[WebsiteController::class,'faq']);
Route::middleware('auth')->group(function(){
 Route::get('/owner/cms',[WebsiteController::class,'editor']);
 Route::post('/owner/cms',[WebsiteController::class,'save'])->middleware('throttle:20,1');
 Route::post('/owner/cms/{page}/rollback',[WebsiteController::class,'rollback']);
 Route::get('/owner/analytics',[AnalyticsController::class,'index']);
 Route::get('/owner/analytics.csv',[AnalyticsController::class,'csv']);
});
Route::get('/contact',[\App\Http\Controllers\WebsiteFollowupController::class,'contact']);
Route::post('/contact',[\App\Http\Controllers\WebsiteFollowupController::class,'submit'])->middleware('throttle:3,1');
Route::get('/sitemap.xml',[\App\Http\Controllers\WebsiteFollowupController::class,'sitemap']);
Route::get('/robots.txt',fn()=>response("User-agent: *\nDisallow: /owner/\nDisallow: /admin/\nSitemap: ".url('/sitemap.xml')."\n",200,['Content-Type'=>'text/plain']));
Route::post('/owner/website-inbox/security/{kind}/{id}',[\App\Http\Controllers\WebsiteFollowupController::class,'reviewSecurity'])
    ->whereIn('kind',['identity','deletion'])->whereNumber('id')->middleware(['auth','throttle:10,1'])->name('owner.security.review');
Route::get('/owner/website-inbox',[\App\Http\Controllers\WebsiteFollowupController::class,'inbox'])->middleware('auth');
Route::get('/owner/health',function(\Illuminate\Http\Request $r){abort_unless(config('adda.admin_enabled',false)&&$r->user()?->enabled&&$r->user()?->role==='owner',403);return response()->view('health',['metrics'=>\App\Health\HealthSnapshot::collect()])->header('Cache-Control','no-store');})->middleware(['auth','throttle:12,1']);
Route::middleware(['auth','throttle:20,1'])->group(function(){Route::get('/owner/releases',[\App\Http\Controllers\ReleaseController::class,'editor']);Route::post('/owner/releases',[\App\Http\Controllers\ReleaseController::class,'save']);});

Route::middleware(['auth','throttle:20,1'])->prefix('owner/operations')->group(function(){
 Route::get('/',[\App\Http\Controllers\OwnerOperationsController::class,'index']);
 Route::post('/events',[\App\Http\Controllers\OwnerOperationsController::class,'event']);
 Route::post('/events/{id}/publish',[\App\Http\Controllers\OwnerOperationsController::class,'publish'])->whereNumber('id');
 Route::post('/faq',[\App\Http\Controllers\OwnerOperationsController::class,'faq']);
 Route::post('/faq/{id}/publication',[\App\Http\Controllers\OwnerOperationsController::class,'faqPublish'])->whereNumber('id');
});

Route::middleware(['auth','throttle:20,1'])->group(function(){
 Route::get('/owner/memberships',[\App\Http\Controllers\OwnerMembershipController::class,'index']);
 Route::post('/owner/memberships/{kind}/{id}/cancel',[\App\Http\Controllers\OwnerMembershipController::class,'change'])->whereIn('kind',['membership','booking'])->whereNumber('id');
});

Route::middleware(['auth','throttle:20,1'])->group(function(){
 Route::get('/owner/packages',[\App\Http\Controllers\OwnerPackageController::class,'index']);
 Route::post('/owner/packages',[\App\Http\Controllers\OwnerPackageController::class,'create']);
 Route::post('/owner/packages/{id}/publication',[\App\Http\Controllers\OwnerPackageController::class,'publication'])->whereNumber('id');
});

Route::post('/owner/memberships/grant',[\App\Http\Controllers\OwnerMembershipController::class,'grant'])->middleware(['auth','throttle:10,1']);

// Redirect is informational only; it never activates membership.
\Illuminate\Support\Facades\Route::get('/payment/return',fn()=>response('পেমেন্টের অবস্থা জানতে অ্যাপে ফিরে অর্ডার দেখুন। Return to the app to check your order.',200)->header('Content-Type','text/plain; charset=UTF-8')->header('Cache-Control','no-store'));

Route::middleware(['auth','throttle:10,1'])->group(function(){
 Route::get('/owner/payments',[\App\Http\Controllers\OwnerPaymentController::class,'index']);
 Route::post('/owner/payments/requeue',[\App\Http\Controllers\OwnerPaymentController::class,'requeue']);
});

Route::middleware(['auth', 'throttle:20,1'])->group(function () {
    Route::get('/owner/navigation', [\App\Http\Controllers\NavigationConfigurationController::class, 'editor'])->name('owner.navigation');
    Route::post('/owner/navigation', [\App\Http\Controllers\NavigationConfigurationController::class, 'change']);
});
Route::middleware(['auth', 'throttle:20,1'])->group(function () {
    Route::get('/owner/groups', [\App\Http\Controllers\OwnerGroupsController::class, 'index'])->name('owner.groups');
    Route::post('/owner/groups', [\App\Http\Controllers\OwnerGroupsController::class, 'save']);
});
Route::post('/owner/memberships/check-in', [\App\Http\Controllers\BookingTicketController::class, 'checkIn'])
    ->middleware(['auth', 'throttle:20,1'])->name('owner.booking.check-in');
Route::middleware(['auth', 'throttle:30,1'])->prefix('owner/support')->group(function () {
    Route::get('/', [\App\Http\Controllers\OwnerSupportController::class, 'index'])->name('owner.support.index');
    Route::get('/{id}', [\App\Http\Controllers\OwnerSupportController::class, 'show'])->whereNumber('id')->name('owner.support.show');
    Route::post('/{id}/reply', [\App\Http\Controllers\OwnerSupportController::class, 'reply'])->whereNumber('id')->name('owner.support.reply');
});

Route::middleware(['auth', 'throttle:30,1'])->prefix('owner/library')->group(function () {
    Route::get('/', [\App\Http\Controllers\OwnerLibraryController::class, 'index'])->name('owner.library.index');
    Route::get('/new', [\App\Http\Controllers\OwnerLibraryController::class, 'editor'])->name('owner.library.create');
    Route::get('/{id}', [\App\Http\Controllers\OwnerLibraryController::class, 'editor'])->whereNumber('id')->name('owner.library.edit');
    Route::post('/', [\App\Http\Controllers\OwnerLibraryController::class, 'save'])->name('owner.library.store');
    Route::post('/{id}', [\App\Http\Controllers\OwnerLibraryController::class, 'save'])->whereNumber('id')->name('owner.library.update');
});

Route::middleware(['auth', 'throttle:30,1'])->prefix('owner/community')->group(function () {
    Route::get('/', [\App\Http\Controllers\OwnerCommunityController::class, 'index'])->name('owner.community.index');
    Route::post('/', [\App\Http\Controllers\OwnerCommunityController::class, 'create'])->name('owner.community.create');
    Route::post('/{post}', [\App\Http\Controllers\OwnerCommunityController::class, 'change'])->whereNumber('post')->name('owner.community.change');
});

Route::prefix('moderation')->group(function () {
    Route::get('/login', [\App\Http\Controllers\ModerationCenterController::class, 'loginPage'])->name('moderation.login');
    Route::post('/login', [\App\Http\Controllers\ModerationCenterController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/', [\App\Http\Controllers\ModerationCenterController::class, 'index'])->name('moderation.index');
    Route::post('/logout', [\App\Http\Controllers\ModerationCenterController::class, 'logout'])->name('moderation.logout');
    Route::post('/moderators', [\App\Http\Controllers\ModerationCenterController::class, 'createModerator'])->middleware('throttle:10,1')->name('moderation.create');
    Route::get('/{id}', [\App\Http\Controllers\ModerationCenterController::class, 'show'])->whereNumber('id')->name('moderation.show');
    Route::get('/{id}/photo', [\App\Http\Controllers\ModerationCenterController::class, 'photo'])->whereNumber('id')->name('moderation.photo');
    Route::post('/{id}', [\App\Http\Controllers\ModerationCenterController::class, 'change'])->whereNumber('id')->middleware('throttle:20,1')->name('moderation.change');
});
Route::post('/owner/health/maintenance', [\App\Http\Controllers\MaintenanceController::class, 'save'])->middleware(['auth', 'throttle:5,1'])->name('owner.health.maintenance');
