<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('adda_membership_settlements',function(Blueprint $t){
   $t->uuid('order_id')->primary(); $t->foreign('order_id')->references('id')->on('adda_membership_orders')->restrictOnDelete();
   $t->string('invoice',128)->unique(); $t->string('transaction_id',191)->unique();
   $t->unsignedBigInteger('amount_minor'); $t->string('state',24); $t->string('review_reason',64)->nullable(); $t->timestamps();
  });
 }
 public function down(): void {Schema::dropIfExists('adda_membership_settlements');}
};
