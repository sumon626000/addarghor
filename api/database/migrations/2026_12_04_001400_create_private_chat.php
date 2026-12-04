<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('share_typing')->default(true);
            $table->boolean('share_receipts')->default(true);
        });
        Schema::create('private_threads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('first_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('second_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->string('status', 16);
            $table->unsignedBigInteger('first_seen')->default(0);
            $table->unsignedBigInteger('second_seen')->default(0);
            $table->timestamp('first_typing')->nullable();
            $table->timestamp('second_typing')->nullable();
            $table->unique(['first_user_id', 'second_user_id']);
            $table->index(['second_user_id', 'updated_at']);
            $table->index(['requested_by', 'created_at']);
            $table->timestamps();
        });
        Schema::create('private_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('thread_id')->constrained('private_threads')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_id');
            $table->text('body');
            $table->foreignId('reply_to')->nullable()->constrained('private_messages')->nullOnDelete();
            $table->timestamp('created_at')->index();
            $table->timestamp('deleted_at')->nullable();
            $table->unique(['thread_id', 'user_id', 'client_id']);
            $table->index(['thread_id', 'id']);
        });
        Schema::create('private_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_id')->nullable()->constrained('private_messages')->nullOnDelete();
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reason');
            $table->text('snapshot');
            $table->timestamp('created_at');
            $table->timestamp('resolved_at')->nullable();
            $table->unique(['message_id', 'reporter_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('private_reports');
        Schema::dropIfExists('private_messages');
        Schema::dropIfExists('private_threads');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['share_typing', 'share_receipts']));
    }
};
