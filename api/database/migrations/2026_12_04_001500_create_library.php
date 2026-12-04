<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_books', function (Blueprint $table): void {
            $table->id();
            $table->json('title');
            $table->json('description');
            $table->string('author', 160);
            $table->string('category', 70)->index();
            $table->string('license_source', 24);
            $table->text('license_note');
            $table->boolean('members_only')->default(true);
            $table->boolean('offline_allowed')->default(false);
            $table->boolean('pinned')->default(false);
            $table->timestamp('publish_at')->nullable()->index();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('library_editions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('book_id')->constrained('library_books')->cascadeOnDelete();
            $table->string('label', 100);
            $table->string('path', 200)->unique();
            $table->unsignedSmallInteger('page_count');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('library_reading', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('edition_id')->constrained('library_editions')->cascadeOnDelete();
            $table->unsignedSmallInteger('page');
            $table->timestamp('updated_at');
            $table->primary(['user_id', 'edition_id']);
        });
        Schema::create('library_annotations', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('edition_id')->constrained('library_editions')->cascadeOnDelete();
            $table->unsignedSmallInteger('page');
            $table->boolean('bookmarked')->default(false);
            $table->text('note')->nullable();
            $table->primary(['user_id', 'edition_id', 'page']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_annotations');
        Schema::dropIfExists('library_reading');
        Schema::dropIfExists('library_editions');
        Schema::dropIfExists('library_books');
    }
};
