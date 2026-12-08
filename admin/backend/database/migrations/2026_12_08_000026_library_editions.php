<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('library_books', function (Blueprint $table): void {
            $table->string('language', 12)->nullable();
            $table->string('license_reference', 255)->nullable();
            $table->string('content_path', 160)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('library_books', fn (Blueprint $table) => $table->dropColumn([
            'language', 'license_reference', 'content_path',
        ]));
    }
};
