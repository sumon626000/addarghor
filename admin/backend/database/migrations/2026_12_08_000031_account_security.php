<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('adda_sessions', function (Blueprint $table): void {
            $table->uuid('public_id')->nullable()->unique();
            $table->char('device_digest', 64)->nullable();
            $table->string('device_label', 80)->nullable();
            $table->unsignedBigInteger('last_seen_at')->nullable();
            $table->unsignedBigInteger('revoked_at')->nullable();
            $table->index(['user_id', 'device_digest']);
        });
        Schema::create('adda_identity_change_requests', function (Blueprint $table): void {
            $table->id();
            $table->bigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('adda_users');
            $table->string('kind', 16);
            $table->text('encrypted_value');
            $table->string('state', 16)->default('pending');
            $table->timestamps();
            $table->unique(['user_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adda_identity_change_requests');
        Schema::table('adda_sessions', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'device_digest']);
            $table->dropUnique(['public_id']);
            $table->dropColumn(['public_id', 'device_digest', 'device_label', 'last_seen_at', 'revoked_at']);
        });
    }
};
