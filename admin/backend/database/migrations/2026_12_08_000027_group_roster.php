<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('adda_chat_members', fn (Blueprint $table) => $table->string('role', 16)->default('member'));
        Schema::create('adda_chat_join_requests', function (Blueprint $table): void {
            $table->foreignId('group_id')->constrained('adda_chat_groups')->cascadeOnDelete();
            $table->bigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('adda_users');
            $table->string('state', 16)->default('pending');
            $table->timestamps();
            $table->primary(['group_id', 'user_id']);
            $table->index(['state', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adda_chat_join_requests');
        Schema::table('adda_chat_members', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
