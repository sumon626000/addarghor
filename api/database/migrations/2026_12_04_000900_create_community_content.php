<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addas', function (Blueprint $table): void {
            $table->id();
            $table->json('title');
            $table->json('body');
            $table->json('venue');
            $table->timestamp('starts_at')->index();
            $table->timestamp('booking_closes_at');
            $table->timestamp('cancellation_closes_at');
            $table->unsignedInteger('seats');
            $table->boolean('night_meal')->default(false);
            $table->string('status', 16)->index();
            $table->timestamps();
        });
        Schema::create('adda_bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('adda_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('entitlement_id')->constrained('membership_entitlements')->restrictOnDelete();
            $table->char('booking_month', 7);
            $table->boolean('night_meal')->default(false);
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['adda_id', 'user_id']);
            $table->index(['user_id', 'booking_month', 'cancelled_at']);
            $table->index(['entitlement_id', 'cancelled_at']);
        });
        Schema::create('community_content', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 20);
            $table->json('title');
            $table->json('body');
            $table->string('url', 2048)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('publish_at')->nullable();
            $table->timestamp('unpublish_at')->nullable();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->boolean('pinned')->default(false);
            $table->index(['kind', 'publish_at']);
            $table->timestamps();
        });
        Schema::create('announcement_reads', function (Blueprint $table): void {
            $table->foreignId('content_id')->constrained('community_content')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('read_at');
            $table->primary(['user_id', 'content_id']);
            $table->index('content_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_reads');
        Schema::dropIfExists('community_content');
        Schema::dropIfExists('adda_bookings');
        Schema::dropIfExists('addas');
    }
};
