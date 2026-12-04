<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('help_articles', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 12);
            $table->string('code', 60);
            $table->unsignedInteger('version')->default(1);
            $table->json('title');
            $table->json('body');
            $table->string('category', 60)->nullable();
            $table->boolean('requires_consent')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->unique(['kind', 'code', 'version']);
            $table->index(['kind', 'published_at']);
            $table->timestamps();
        });
        Schema::create('help_policy_consents', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('article_id')->constrained('help_articles')->restrictOnDelete();
            $table->timestamp('accepted_at');
            $table->primary(['user_id', 'article_id']);
        });
        Schema::create('support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('book_id')->nullable()->constrained('library_books')->nullOnDelete();
            $table->string('kind', 20);
            $table->string('subject', 160);
            $table->text('body');
            $table->string('status', 16)->default('open');
            $table->string('priority', 12)->default('normal');
            $table->string('tag', 50)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'updated_at']);
            $table->index(['status', 'priority']);
        });
        Schema::create('support_replies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_replies');
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('help_policy_consents');
        Schema::dropIfExists('help_articles');
    }
};
