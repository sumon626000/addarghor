<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable()->change();
            $table->string('phone', 16)->nullable()->unique();
            $table->string('nickname', 20)->nullable()->unique();
            $table->date('dob')->nullable();
            $table->string('account_status', 16)->default('active');
            $table->string('account_reason', 300)->nullable();
            $table->string('language', 2)->default('bn');
            $table->timestamp('consented_at')->nullable();
        });

        Schema::create('otp_codes', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('phone', 16)->unique();
            $table->string('device_id', 36);
            $table->string('digest', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('created_at');
            $table->timestamp('expires_at')->index();
        });

        Schema::create('member_sessions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('device_id');
            $table->string('access_hash', 64)->unique();
            $table->string('refresh_hash', 64)->unique();
            $table->timestamp('access_expires_at');
            $table->timestamp('refresh_expires_at')->index();
            $table->timestamps();
            $table->unique(['user_id', 'device_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_sessions');
        Schema::dropIfExists('otp_codes');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['phone']);
            $table->dropUnique(['nickname']);
            $table->dropColumn(['phone', 'nickname', 'dob', 'account_status', 'account_reason', 'language', 'consented_at']);
        });
    }
};
