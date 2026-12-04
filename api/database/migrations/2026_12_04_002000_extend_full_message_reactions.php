<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('full_reactions', fn (Blueprint $table) => $table->foreignId('product_id')->nullable()->constrained('full_products')->nullOnDelete());
        Schema::create('full_private_reactions', function (Blueprint $table): void {
            $table->foreignId('message_id')->constrained('private_messages')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('full_products')->nullOnDelete();
            $table->string('emoji', 16);
            $table->primary(['message_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('full_private_reactions');
        Schema::table('full_reactions', fn (Blueprint $table) => $table->dropConstrainedForeignId('product_id'));
    }
};
