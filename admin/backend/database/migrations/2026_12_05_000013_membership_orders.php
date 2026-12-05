<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('adda_membership_orders',function(Blueprint $t){
   $t->uuid('id')->primary(); $t->bigInteger('user_id'); $t->foreign('user_id')->references('id')->on('adda_users')->restrictOnDelete();
   $t->foreignId('package_id')->constrained('adda_package_versions')->restrictOnDelete();
   $t->uuid('request_id'); $t->unique(['user_id','request_id']);
   $t->unsignedBigInteger('amount_minor'); $t->char('currency',3)->default('BDT');
   $t->unsignedInteger('duration_days'); $t->unsignedInteger('total_bookings'); $t->unsignedInteger('monthly_limit');
   $t->string('state',24)->default('awaiting_checkout'); $t->string('provider_invoice')->nullable()->unique();
   $t->timestamps(); $t->index(['user_id','state']);
  });
 }
 public function down(): void {Schema::dropIfExists('adda_membership_orders');}
};
