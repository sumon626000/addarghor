<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('addas', function (Blueprint $table): void {
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('mode_started_at')->nullable();
            $table->timestamp('mode_until')->nullable();
            $table->boolean('mode_disabled')->default(false);
            $table->string('organizer_phone', 24)->nullable();
        });
        Schema::create('adda_attendance', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('adda_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('booking_id')->unique()->constrained('adda_bookings')->restrictOnDelete();
            $table->string('method', 8);
            $table->timestamp('checked_at')->index();
            $table->index(['adda_id', 'user_id']);
        });
        Schema::create('operations_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 32);
            $table->string('status', 16);
            $table->json('summary')->nullable();
            $table->timestamp('created_at')->index();
        });
        Schema::create('member_activity_days', function (Blueprint $table): void {
            $table->date('day');
            $table->string('member_hash', 64);
            $table->primary(['day', 'member_hash']);
        });
        Schema::create('app_releases', function (Blueprint $table): void {
            $table->id();
            $table->string('channel', 8);
            $table->unsignedInteger('version_code');
            $table->unsignedInteger('minimum_code')->default(1);
            $table->string('version_name', 40);
            $table->json('notes');
            $table->unsignedTinyInteger('rollout')->default(10);
            $table->string('apk_path', 255)->nullable();
            $table->string('sha256', 64)->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['channel', 'version_code']);
        });
        Schema::create('app_install_versions', function (Blueprint $table): void {
            $table->string('install_hash', 64)->primary();
            $table->string('channel', 8);
            $table->unsignedInteger('version_code');
            $table->timestamp('seen_at')->index();
            $table->index(['channel', 'version_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_install_versions');
        Schema::dropIfExists('app_releases');
        Schema::dropIfExists('operations_runs');
        Schema::dropIfExists('member_activity_days');
        Schema::dropIfExists('adda_attendance');
        Schema::table('addas', fn (Blueprint $table) => $table->dropColumn(['ends_at', 'mode_started_at', 'mode_until', 'mode_disabled', 'organizer_phone']));
    }
};
