<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 32);
            $table->string('event_key', 120);
            $table->unsignedBigInteger('reference')->nullable();
            $table->timestamp('created_at');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('dismissed_at')->nullable();
            $table->timestamp('push_done_at')->nullable();
            $table->timestamp('push_retry_at')->nullable();
            $table->unique(['user_id', 'event_key']);
            $table->index(['user_id', 'id']);
            $table->index(['push_done_at', 'id']);
        });
        Schema::create('member_notice_settings', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->boolean('adda')->default(true);
            $table->boolean('announcement')->default(true);
            $table->boolean('membership')->default(true);
            $table->boolean('hide_preview')->default(true);
            $table->unsignedSmallInteger('quiet_start')->nullable();
            $table->unsignedSmallInteger('quiet_end')->nullable();
        });
        Schema::create('member_push_tokens', function (Blueprint $table): void {
            $table->foreignUuid('session_id')->primary()->constrained('member_sessions')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->text('encrypted_token');
            $table->timestamp('updated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_push_tokens');
        Schema::dropIfExists('member_notice_settings');
        Schema::dropIfExists('member_notices');
    }
};
