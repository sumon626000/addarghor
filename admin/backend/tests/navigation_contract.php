<?php

use App\Navigation\NavigationConfiguration;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['adda.admin_enabled' => true, 'cache.default' => 'array', 'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);

function check(bool $condition): void {
    if (!$condition) {
        throw new RuntimeException('Navigation contract assertion failed.');
    }
}

$defaults = NavigationConfiguration::defaults();
check(NavigationConfiguration::validate($defaults)['items'] === $defaults['items']);
foreach ([
    ['id' => 'external'],
    ['access' => 'paid'],
    ['visible' => false],
    ['icon' => 'unknown'],
] as $change) {
    $invalid = $defaults;
    $invalid['items'][0] = array_replace($invalid['items'][0], $change);
    try {
        NavigationConfiguration::validate($invalid);
        throw new RuntimeException('Invalid configuration was accepted.');
    } catch (ValidationException) {
    }
}
Schema::create('admin_accounts', function (Blueprint $table): void {
    $table->id();
    $table->string('name');
    $table->string('email');
    $table->string('password');
    $table->string('role');
    $table->boolean('enabled');
    $table->timestamps();
});
$migration = require __DIR__.'/../database/migrations/2026_12_07_000017_navigation_configuration.php';
$migration->up();
check(DB::table('adda_navigation_state')->where('id', 1)->exists());
$response = $app->make(App\Http\Controllers\NavigationConfigurationController::class)->published();
check($response->getData(true)['config'] === $defaults);
$controller = $app->make(App\Http\Controllers\NavigationConfigurationController::class);
$owner = App\Models\AdminAccount::create([
    'name' => 'Test owner', 'email' => 'owner@example.test',
    'password' => 'test-owner-password-1234', 'role' => 'owner', 'enabled' => true,
]);
$change = function (array $values, $account = null) use ($controller): void {
    $request = Illuminate\Http\Request::create('/owner/navigation', 'POST', $values + [
        'reason' => 'Contract test', 'password' => 'test-owner-password-1234',
    ]);
    $request->setUserResolver(fn () => $account);
    $controller->change($request);
};
try {
    $change(['operation' => 'restore']);
    throw new RuntimeException('Guest was allowed to publish.');
} catch (Symfony\Component\HttpKernel\Exception\HttpException $error) {
    check($error->getStatusCode() === 403);
}

$edited = $defaults;
$edited['items'][0]['en'] = 'Start';
$change(['operation' => 'draft', 'config' => json_encode($edited)], $owner);
$draft = DB::table('adda_navigation_state')->value('draft_id');
check($controller->published()->getData(true)['version'] === 0);
$change(['operation' => 'publish', 'version' => $draft], $owner);
$published = $controller->published()->getData(true);
check($published['config']['items'][0]['en'] === 'Start');
$change(['operation' => 'restore'], $owner);
check($controller->published()->getData(true)['config'] === $defaults);
$change(['operation' => 'rollback', 'version' => $published['version']], $owner);
check($controller->published()->getData(true)['config'] === $edited);
check(DB::table('adda_navigation_versions')->count() === 4);

Schema::create('adda_notifications', function (Blueprint $table): void {
    $table->id();
    $table->unsignedBigInteger('user_id');
    $table->timestamp('available_at');
    $table->timestamp('read_at')->nullable();
});
DB::table('adda_notifications')->insert([
    ['user_id' => 1, 'available_at' => now()->subMinute(), 'read_at' => null],
    ['user_id' => 1, 'available_at' => now()->subMinute(), 'read_at' => now()],
    ['user_id' => 1, 'available_at' => now()->addHour(), 'read_at' => null],
    ['user_id' => 2, 'available_at' => now()->subMinute(), 'read_at' => null],
]);
$request = Illuminate\Http\Request::create('/api/notifications/unread-count');
$request->attributes->set('adda_user_id', 1);
$notifications = $app->make(App\Http\Controllers\NotificationController::class);
check($notifications->unreadCount($request)->getData(true)['unread_count'] === 1);
$notifications->read($request, 1);
check($notifications->unreadCount($request)->getData(true)['unread_count'] === 0);

$migration->down();
check(!Schema::hasTable('adda_navigation_versions'));

echo "Navigation validation, migration up/down, default API response, owner authorization, draft, publish, restore, rollback, and member-scoped unread counts passed.\n";
