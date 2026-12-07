<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('adda_navigation_versions', function (Blueprint $table): void {
            $table->id();
            $table->json('configuration');
            $table->string('action', 20);
            $table->foreignId('admin_id')->constrained('admin_accounts');
            $table->string('reason', 500);
            $table->unsignedBigInteger('source_id')->nullable();
            $table->timestamp('created_at');
        });

        Schema::create('adda_navigation_state', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->foreignId('published_id')->nullable()->constrained('adda_navigation_versions');
            $table->foreignId('draft_id')->nullable()->constrained('adda_navigation_versions');
        });
        DB::table('adda_navigation_state')->insert(['id' => 1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('adda_navigation_state');
        Schema::dropIfExists('adda_navigation_versions');
    }
};
