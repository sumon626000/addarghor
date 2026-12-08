<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('adda_member_passwords', function (Blueprint $table) {
            $table->bigInteger('user_id')->primary();
            $table->foreign('user_id')->references('id')->on('adda_users')->cascadeOnDelete();
            $table->string('username', 64)->unique();
            $table->string('password_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adda_member_passwords');
    }
};
