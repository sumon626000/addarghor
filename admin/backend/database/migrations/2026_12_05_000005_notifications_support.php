<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
 Schema::create('adda_notifications',function(Blueprint $t){$t->id();$t->bigInteger('user_id');$t->foreign('user_id')->references('id')->on('adda_users');$t->string('dedup_key',100);$t->string('title_bn');$t->string('title_en');$t->text('body_bn');$t->text('body_en');$t->timestamp('available_at');$t->timestamp('read_at')->nullable();$t->unique(['user_id','dedup_key']);$t->index(['user_id','available_at']);});
 Schema::create('adda_faq',function(Blueprint $t){$t->id();$t->string('question_bn');$t->string('question_en');$t->text('answer_bn');$t->text('answer_en');$t->boolean('published')->default(false);$t->integer('sort_order')->default(0);});
 Schema::create('adda_tickets',function(Blueprint $t){$t->id();$t->bigInteger('user_id');$t->foreign('user_id')->references('id')->on('adda_users');$t->uuid('request_id');$t->string('subject',160);$t->string('state',20)->default('open');$t->timestamps();$t->unique(['user_id','request_id']);});
 Schema::create('adda_ticket_messages',function(Blueprint $t){$t->id();$t->foreignId('ticket_id')->constrained('adda_tickets');$t->uuid('request_id');$t->string('actor',20);$t->text('body');$t->timestamps();$t->unique(['ticket_id','request_id']);});
 }
 public function down(): void {foreach(['adda_ticket_messages','adda_tickets','adda_faq','adda_notifications'] as $table) Schema::dropIfExists($table);}
};
