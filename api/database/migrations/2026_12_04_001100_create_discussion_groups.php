<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discussion_groups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('title');
            $table->json('description');
            $table->unsignedSmallInteger('capacity')->default(50);
            $table->unsignedSmallInteger('slow_seconds')->default(0);
            $table->boolean('published')->default(true)->index();
            $table->unsignedBigInteger('pinned_message_id')->nullable();
            $table->timestamps();
        });
        Schema::create('discussion_members', function (Blueprint $table): void {
            $table->foreignId('group_id')->constrained('discussion_groups')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16);
            $table->boolean('notifications_muted')->default(false);
            $table->timestamp('muted_until')->nullable();
            $table->timestamp('last_sent_at')->nullable();
            $table->unsignedBigInteger('read_message_id')->default(0);
            $table->timestamps();
            $table->primary(['group_id', 'user_id']);
            $table->index(['user_id', 'status']);
            $table->index(['group_id', 'status']);
        });
        Schema::create('discussion_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained('discussion_groups')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('client_id');
            $table->text('body');
            $table->foreignId('reply_to')->nullable()->constrained('discussion_messages')->nullOnDelete();
            $table->json('mentions');
            $table->timestamp('created_at');
            $table->timestamp('deleted_at')->nullable();
            $table->unique(['group_id', 'user_id', 'client_id']);
            $table->index(['group_id', 'id']);
        });
        Schema::create('discussion_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_id')->constrained('discussion_messages')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('reason');
            $table->text('message_snapshot');
            $table->timestamp('created_at');
            $table->timestamp('resolved_at')->nullable();
            $table->unique(['message_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discussion_reports');
        Schema::dropIfExists('discussion_messages');
        Schema::dropIfExists('discussion_members');
        Schema::dropIfExists('discussion_groups');
    }
};
