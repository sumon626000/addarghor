<?php

use App\Models\AdminAccount;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$password = rtrim(stream_get_contents(STDIN), "\r\n");
if (strlen($password) < 24 || ! config('adda.admin_enabled')) {
    fwrite(STDERR, "Owner password rotation is unavailable.\n");
    exit(1);
}

DB::transaction(function () use ($password): void {
    $owner = AdminAccount::query()
        ->where('email', 'admin@addarghor.com')
        ->where('role', 'owner')
        ->where('enabled', true)
        ->lockForUpdate()
        ->firstOrFail();

    $owner->password = $password;
    $owner->setRememberToken(Str::random(60));
    $owner->saveOrFail();

    if (! Hash::check($password, $owner->fresh()->password)) {
        throw new RuntimeException('The new Owner password could not be verified.');
    }
});

echo "Owner password rotated and verified.\n";
