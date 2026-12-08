<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('adda_onboarding', function (Blueprint $table): void {
            $table->bigInteger('user_id')->primary();
            $table->foreign('user_id')->references('id')->on('adda_users');
            $table->json('interests');
            $table->timestamp('completed_at')->nullable();
        });
        Schema::table('library_progress', function (Blueprint $table): void {
            $table->timestamp('updated_at')->nullable();
            $table->index(['user_id', 'updated_at']);
        });
        Schema::table('library_orders', fn (Blueprint $table) => $table->timestamp('created_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('library_progress', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'updated_at']);
            $table->dropColumn('updated_at');
        });
        Schema::table('library_orders', fn (Blueprint $table) => $table->dropColumn('created_at'));
        Schema::dropIfExists('adda_onboarding');
    }
};
