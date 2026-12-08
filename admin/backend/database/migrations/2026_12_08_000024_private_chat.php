<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('adda_direct_threads', function (Blueprint $table): void {
            $table->id();
            foreach (['first_id', 'second_id', 'requested_by'] as $column) {
                $table->bigInteger($column);
                $table->foreign($column)->references('id')->on('adda_users');
            }
            $table->string('state', 16)->default('pending');
            $table->timestamps();
            $table->unique(['first_id', 'second_id']);
            $table->index(['second_id', 'updated_at']);
        });
        Schema::create('adda_direct_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('thread_id')->constrained('adda_direct_threads')->cascadeOnDelete();
            $table->bigInteger('sender_id');
            $table->foreign('sender_id')->references('id')->on('adda_users');
            $table->uuid('client_id');
            $table->string('body', 2000);
            $table->timestamp('created_at');
            $table->unique(['thread_id', 'sender_id', 'client_id']);
            $table->index(['thread_id', 'id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adda_direct_messages');
        Schema::dropIfExists('adda_direct_threads');
    }
};
