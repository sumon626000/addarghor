<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('adda_notifications', function (Blueprint $table): void {
            $table->string('target_type', 16)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->timestamp('push_after')->nullable()->index();
            $table->timestamp('pushed_at')->nullable();
            $table->unsignedTinyInteger('push_attempts')->default(0);
        });
        Schema::create('adda_push_devices', function (Blueprint $table): void {
            $table->bigInteger('user_id')->primary();
            $table->foreign('user_id')->references('id')->on('adda_users');
            $table->char('session_digest', 64);
            $table->char('token_digest', 64)->unique();
            $table->text('encrypted_token');
            $table->timestamp('updated_at');
        });
        Schema::create('adda_alert_preferences', function (Blueprint $table): void {
            $table->bigInteger('user_id')->primary();
            $table->foreign('user_id')->references('id')->on('adda_users');
            $table->boolean('chat')->default(true);
            $table->boolean('reminders')->default(true);
            $table->boolean('support')->default(true);
            $table->boolean('books')->default(false);
            $table->unsignedSmallInteger('quiet_start')->nullable();
            $table->unsignedSmallInteger('quiet_end')->nullable();
        });
        Schema::create('adda_group_mutes', function (Blueprint $table): void {
            $table->bigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('adda_users');
            $table->foreignId('group_id')->constrained('adda_chat_groups')->cascadeOnDelete();
            $table->primary(['user_id', 'group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adda_group_mutes');
        Schema::dropIfExists('adda_alert_preferences');
        Schema::dropIfExists('adda_push_devices');
        Schema::table('adda_notifications', fn (Blueprint $table) => $table->dropColumn([
            'target_type', 'target_id', 'push_after', 'pushed_at', 'push_attempts',
        ]));
    }
};
