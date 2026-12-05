<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
 Schema::create('adda_contact_requests',function(Blueprint $t){$t->id();$t->uuid('request_id')->unique();$t->string('email');$t->text('message');$t->string('state',20)->default('open');$t->timestamps();});
 Schema::create('adda_deletion_requests',function(Blueprint $t){$t->id();$t->bigInteger('user_id')->unique();$t->foreign('user_id')->references('id')->on('adda_users');$t->string('state',20)->default('pending');$t->timestamps();});
 Schema::create('adda_presence',function(Blueprint $t){$t->bigInteger('user_id')->primary();$t->foreign('user_id')->references('id')->on('adda_users');$t->unsignedBigInteger('seen_at')->index();});
 }
 public function down():void {foreach(['adda_presence','adda_deletion_requests','adda_contact_requests'] as $table)Schema::dropIfExists($table);}
};
