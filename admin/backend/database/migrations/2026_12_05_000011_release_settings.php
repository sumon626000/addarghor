<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::create('adda_release_settings',function(Blueprint $t){$t->id();$t->unsignedInteger('latest_build');$t->unsignedInteger('minimum_build');$t->string('version',40);$t->text('notes_bn');$t->text('notes_en');$t->boolean('distribution_confirmed')->default(false);$t->boolean('enabled')->default(false);$t->unsignedBigInteger('admin_id');$t->timestamps();}); }
 public function down(): void {Schema::dropIfExists('adda_release_settings');}
};
