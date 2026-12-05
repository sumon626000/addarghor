<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('music_tracks',function(Blueprint $t){$t->id();$t->string('title');$t->string('artist');$t->string('object_key')->unique();$t->string('license_reference');$t->unsignedBigInteger('license_until');$t->boolean('published')->default(false);$t->timestamps();});
  Schema::create('music_playlists',function(Blueprint $t){$t->id();$t->bigInteger('user_id')->nullable();$t->foreign('user_id')->references('id')->on('adda_users')->cascadeOnDelete();$t->string('name',100);$t->boolean('published')->default(false);$t->timestamps();});
  Schema::create('music_playlist_items',function(Blueprint $t){$t->foreignId('playlist_id')->constrained('music_playlists')->cascadeOnDelete();$t->foreignId('track_id')->constrained('music_tracks')->cascadeOnDelete();$t->unsignedInteger('position');$t->primary(['playlist_id','track_id']);$t->unique(['playlist_id','position']);});
 }
 public function down(): void {Schema::dropIfExists('music_playlist_items');Schema::dropIfExists('music_playlists');Schema::dropIfExists('music_tracks');}
};
