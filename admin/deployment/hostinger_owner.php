<?php

use App\Models\AdminAccount;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$email = 'admin@addarghor.com';
$password = rtrim(stream_get_contents(STDIN), "\r\n");
if (strlen($password) < 16 || !config('adda.admin_enabled')) {
    fwrite(STDERR, "Owner setup is unavailable.\n");
    exit(1);
}

$lock = 'adda-first-owner:'.DB::connection()->getDatabaseName();
if ((int) DB::selectOne('SELECT GET_LOCK(?, 10) AS acquired', [$lock])->acquired !== 1) {
    fwrite(STDERR, "Owner setup is already in progress.\n");
    exit(1);
}

try {
    $owner = AdminAccount::query()->first();
    if ($owner && ($owner->email !== $email || !Hash::check($password, $owner->password))) {
        fwrite(STDERR, "An administrator already exists. Its credentials were preserved.\n");
        exit(2);
    }

    $owner ??= AdminAccount::create([
        'name' => 'Adda Er Ghor Owner',
        'email' => $email,
        'password' => $password,
        'role' => 'owner',
        'enabled' => true,
    ]);
    $panel = \Filament\Facades\Filament::getPanel('admin');
    if (!$owner->canAccessPanel($panel) || !Hash::check($password, $owner->password)) {
        fwrite(STDERR, "Owner account verification failed.\n");
        exit(1);
    }

    echo "Owner account and password verified.\n";
} finally {
    DB::selectOne('SELECT RELEASE_LOCK(?) AS released', [$lock]);
}
