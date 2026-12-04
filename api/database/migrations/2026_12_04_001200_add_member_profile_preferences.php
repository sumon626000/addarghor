<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_notice_settings', fn (Blueprint $table) => $table->boolean('chat')->default(true));
        Schema::table('users', function (Blueprint $table): void {
            $table->string('bio', 280)->nullable();
            $table->string('chat_request_policy', 16)->default('members');
            $table->boolean('show_online_status')->default(true);
            $table->unsignedSmallInteger('text_size')->default(100);
        });
        Schema::create('member_blocks', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('blocked_user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at');
            $table->primary(['user_id', 'blocked_user_id']);
            $table->index('blocked_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('member_notice_settings', fn (Blueprint $table) => $table->dropColumn('chat'));
        Schema::dropIfExists('member_blocks');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['bio', 'chat_request_policy', 'show_online_status', 'text_size']));
    }
};
