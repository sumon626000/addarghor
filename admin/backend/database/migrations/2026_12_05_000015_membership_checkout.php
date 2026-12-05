<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('adda_membership_orders',function(Blueprint $t){$t->text('checkout_url_encrypted')->nullable();$t->timestamp('checkout_started_at')->nullable();}); }
 public function down(): void { Schema::table('adda_membership_orders',fn(Blueprint $t)=>$t->dropColumn(['checkout_url_encrypted','checkout_started_at'])); }
};
