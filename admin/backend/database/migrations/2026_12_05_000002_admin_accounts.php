<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('admin_accounts',function(Blueprint $t){$t->id();$t->string('name');$t->string('email')->unique();$t->string('password');$t->string('role')->default('owner');$t->boolean('enabled')->default(true);$t->rememberToken();$t->timestamps();});
  Schema::create('admin_action_log',function(Blueprint $t){$t->id();$t->foreignId('admin_id')->constrained('admin_accounts');$t->unsignedBigInteger('member_id');$t->string('action');$t->text('reason');$t->json('before');$t->json('after');$t->timestamp('created_at');});
  Schema::table('adda_users',fn(Blueprint $t)=>$t->string('nickname',80)->nullable());
 }
 public function down(): void {Schema::table('adda_users',fn(Blueprint $t)=>$t->dropColumn('nickname'));Schema::dropIfExists('admin_action_log');Schema::dropIfExists('admin_accounts');}
};
