<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('library_books', function (Blueprint $table): void {
            $table->string('title_bn', 255)->nullable();
            $table->string('author', 120)->nullable();
            $table->string('category', 40)->nullable();
            $table->text('description_en')->nullable();
            $table->text('description_bn')->nullable();
            $table->string('cover_path', 160)->nullable();
            $table->string('preview_path', 160)->nullable();
            $table->boolean('featured')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('library_books', fn (Blueprint $table) => $table->dropColumn([
            'title_bn', 'author', 'category', 'description_en', 'description_bn',
            'cover_path', 'preview_path', 'featured',
        ]));
    }
};
