<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('music_tracks', function (Blueprint $table): void {
            $table->id();
            $table->json('title');
            $table->string('artist', 160);
            $table->string('category', 80)->index();
            $table->string('license_source', 24);
            $table->text('license_note');
            $table->string('audio_path', 255);
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('rights_end_at')->nullable();
            $table->timestamps();
        });
        Schema::create('music_playlists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->boolean('published')->default(false);
            $table->timestamps();
        });
        Schema::create('music_playlist_tracks', function (Blueprint $table): void {
            $table->foreignId('playlist_id')->constrained('music_playlists')->cascadeOnDelete();
            $table->foreignId('track_id')->constrained('music_tracks')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->primary(['playlist_id', 'track_id']);
        });
        Schema::create('music_favorites', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('track_id')->constrained('music_tracks')->cascadeOnDelete();
            $table->primary(['user_id', 'track_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('music_favorites');
        Schema::dropIfExists('music_playlist_tracks');
        Schema::dropIfExists('music_playlists');
        Schema::dropIfExists('music_tracks');
    }
};
