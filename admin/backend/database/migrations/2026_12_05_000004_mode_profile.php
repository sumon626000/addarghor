<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 Schema::create('adda_mode_sessions',function(Blueprint $t){$t->id();$t->bigInteger('event_id')->unique();$t->foreign('event_id')->references('id')->on('adda_events');$t->bigInteger('starts_at');$t->bigInteger('ends_at');$t->boolean('cancelled')->default(false);$t->string('coordinator_phone',24)->nullable();});
 Schema::create('adda_preferences',function(Blueprint $t){$t->bigInteger('user_id')->primary();$t->foreign('user_id')->references('id')->on('adda_users');$t->string('locale',2)->default('bn');$t->string('theme',8)->default('system');$t->boolean('notifications')->default(true);$t->boolean('show_presence')->default(false);});
 }
 public function down(): void {Schema::dropIfExists('adda_preferences');Schema::dropIfExists('adda_mode_sessions');}
};
