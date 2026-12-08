<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('adda_board_posts', function (Blueprint $table): void {
            $table->id();
            $table->bigInteger('user_id')->nullable();
            $table->foreign('user_id')->references('id')->on('adda_users');
            $table->uuid('request_id')->nullable();
            $table->unique(['user_id', 'request_id']);
            $table->string('kind', 16);
            $table->string('state', 16);
            $table->string('title_bn', 160);
            $table->string('title_en', 160);
            $table->text('body_bn');
            $table->text('body_en');
            $table->json('options')->nullable();
            $table->text('private_payload')->nullable();
            $table->bigInteger('event_id')->nullable();
            $table->foreignId('group_id')->nullable()->constrained('adda_chat_groups')->nullOnDelete();
            $table->boolean('pinned')->default(false);
            $table->timestamps();
            $table->index(['state', 'pinned', 'id']);
        });
        Schema::create('adda_board_votes', function (Blueprint $table): void {
            $table->foreignId('post_id')->constrained('adda_board_posts')->cascadeOnDelete();
            $table->bigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('adda_users');
            $table->unsignedTinyInteger('choice');
            $table->primary(['post_id', 'user_id']);
        });
        Schema::create('adda_board_reports', function (Blueprint $table): void {
            $table->foreignId('post_id')->constrained('adda_board_posts')->cascadeOnDelete();
            $table->bigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('adda_users');
            $table->string('reason', 500);
            $table->timestamp('created_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->primary(['post_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adda_board_reports');
        Schema::dropIfExists('adda_board_votes');
        Schema::dropIfExists('adda_board_posts');
    }
};
