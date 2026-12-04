<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('community_content', function (Blueprint $table): void {
            $table->dropForeign(['target_user_id']);
            $table->foreign('target_user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('community_content', function (Blueprint $table): void {
            $table->dropForeign(['target_user_id']);
            $table->foreign('target_user_id')->references('id')->on('users')->restrictOnDelete();
        });
    }
};
