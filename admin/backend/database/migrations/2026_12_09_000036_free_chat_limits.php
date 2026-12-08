<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('adda_chat_access_settings', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->boolean('free_enabled')->default(true);
            $table->integer('daily_limit')->default(100);
        });
        DB::table('adda_chat_access_settings')->insert(['id' => 1, 'free_enabled' => true, 'daily_limit' => 100]);
        Schema::create('adda_chat_daily_usage', function (Blueprint $table) {
            $table->bigInteger('user_id');
            $table->date('day');
            $table->integer('sent')->default(0);
            $table->primary(['user_id', 'day']);
            $table->foreign('user_id')->references('id')->on('adda_users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adda_chat_daily_usage');
        Schema::dropIfExists('adda_chat_access_settings');
    }
};
