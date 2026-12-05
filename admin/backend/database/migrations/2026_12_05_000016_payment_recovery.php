<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('adda_payment_recovery',function(Blueprint $t){
   $t->string('invoice',128)->primary(); $t->string('state',24)->default('queued');
   $t->unsignedInteger('attempts')->default(0); $t->timestamp('next_attempt_at');
   $t->uuid('claim')->nullable(); $t->timestamp('lease_until')->nullable();
   $t->timestamps(); $t->index(['state','next_attempt_at']);
  });
 }
 public function down(): void {Schema::dropIfExists('adda_payment_recovery');}
};
