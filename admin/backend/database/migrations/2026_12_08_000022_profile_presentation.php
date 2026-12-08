<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('adda_users', function (Blueprint $table): void {
            $table->string('bio', 240)->nullable();
            $table->string('avatar_path', 120)->nullable();
            $table->string('avatar_visibility', 16)->default('private');
        });
    }

    public function down(): void
    {
        Schema::table('adda_users', fn (Blueprint $table) =>
            $table->dropColumn(['bio', 'avatar_path', 'avatar_visibility']));
    }
};
