<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {Schema::create('adda_package_versions',function(Blueprint $t){$t->id();$t->string('title_bn');$t->string('title_en');$t->unsignedBigInteger('price_minor');$t->unsignedInteger('duration_days');$t->unsignedInteger('total_bookings');$t->unsignedInteger('monthly_limit');$t->boolean('published')->default(false);$t->timestamps();});}
 public function down(): void {Schema::dropIfExists('adda_package_versions');}
};
