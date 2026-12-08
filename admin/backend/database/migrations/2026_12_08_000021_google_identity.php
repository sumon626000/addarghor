<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('adda_users', function (Blueprint $table): void {
            $table->string('phone', 20)->nullable()->change();
            $table->string('email', 254)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('adda_users')->whereNull('phone')->exists()) {
            throw new RuntimeException('Phone-less identities still exist. Restore a compatible backup before rolling back.');
        }
        Schema::table('adda_users', function (Blueprint $table): void {
            $table->string('phone', 20)->nullable(false)->change();
            $table->dropColumn('email');
        });
    }
};
