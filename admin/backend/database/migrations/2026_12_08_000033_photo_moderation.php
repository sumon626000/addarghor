<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['adda_chat_messages' => 'group_id', 'adda_direct_messages' => 'thread_id'] as $name => $scope) {
            Schema::table($name, function (Blueprint $table) use ($scope): void {
                $table->unsignedBigInteger('photo_hidden_at')->nullable();
                $table->index([$scope, 'photo_hidden_at']);
                $table->index([$scope, 'hidden_at']);
            });
        }
    }

    public function down(): void
    {
        foreach (['adda_chat_messages' => 'group_id', 'adda_direct_messages' => 'thread_id'] as $name => $scope) {
            Schema::table($name, function (Blueprint $table) use ($scope): void {
                $table->dropIndex([$scope, 'photo_hidden_at']);
                $table->dropIndex([$scope, 'hidden_at']);
                $table->dropColumn('photo_hidden_at');
            });
        }
    }
};
