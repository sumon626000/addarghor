<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('adda_operation_receipts',function(Blueprint $t){$t->id();$t->unsignedBigInteger('actor_id');$t->string('action',100);$t->uuid('operation_key');$t->char('payload_hash',64);$t->json('result')->nullable();$t->timestamps();$t->unique(['actor_id','action','operation_key'],'adda_operation_scope');});
  Schema::create('adda_payment_reviews',function(Blueprint $t){$t->id();$t->string('order_id',64);$t->string('reason',40);$t->string('state',20)->default('open');$t->timestamps();$t->unique(['order_id','reason']);});
 }
 public function down():void {Schema::dropIfExists('adda_payment_reviews');Schema::dropIfExists('adda_operation_receipts');}
};
