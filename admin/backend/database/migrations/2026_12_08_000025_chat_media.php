<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['adda_chat_messages', 'adda_direct_messages'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->mediumText('photo_base64')->nullable();
                $table->char('photo_digest', 64)->nullable();
                $table->string('sticker', 16)->nullable();
            });
        }
        Schema::create('adda_chat_reactions', function (Blueprint $table): void {
            $table->string('scope', 8);
            $table->unsignedBigInteger('message_id');
            $table->bigInteger('user_id');
            $table->string('sticker', 16);
            $table->primary(['scope', 'message_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adda_chat_reactions');
        foreach (['adda_chat_messages', 'adda_direct_messages'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['photo_base64', 'photo_digest', 'sticker']));
        }
    }
};
