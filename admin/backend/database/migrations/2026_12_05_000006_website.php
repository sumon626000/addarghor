<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
 Schema::create('adda_pages',function(Blueprint $t){$t->id();$t->string('slug',80)->unique();$t->string('title_bn');$t->string('title_en');$t->text('body_bn');$t->text('body_en');$t->string('state',16)->default('draft');$t->unsignedBigInteger('publish_at')->nullable();$t->timestamps();});
 Schema::create('adda_page_revisions',function(Blueprint $t){$t->id();$t->foreignId('page_id')->constrained('adda_pages');$t->unsignedBigInteger('admin_id');$t->json('snapshot');$t->timestamp('created_at');});
 }
 public function down():void {Schema::dropIfExists('adda_page_revisions');Schema::dropIfExists('adda_pages');}
};
