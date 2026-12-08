<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('adda_chat_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('name_bn', 120);
            $table->string('name_en', 120);
            $table->boolean('enabled')->default(true);
        });
        Schema::create('adda_chat_members', function (Blueprint $table): void {
            $table->foreignId('group_id')->constrained('adda_chat_groups')->cascadeOnDelete();
            $table->bigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('adda_users');
            $table->primary(['group_id', 'user_id']);
        });
        Schema::create('adda_chat_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('group_id')->constrained('adda_chat_groups')->cascadeOnDelete();
            $table->bigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('adda_users');
            $table->uuid('client_id');
            $table->text('body');
            $table->timestamp('created_at');
            $table->unique(['group_id', 'user_id', 'client_id']);
            $table->index(['group_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adda_chat_messages');
        Schema::dropIfExists('adda_chat_members');
        Schema::dropIfExists('adda_chat_groups');
    }
};
