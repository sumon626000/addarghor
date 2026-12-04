<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_notice_settings', fn (Blueprint $table) => $table->boolean('promos')->default(false));
        Schema::table('users', function (Blueprint $table): void {
            $table->text('profile_avatar')->nullable();
            $table->boolean('email_password_enabled')->default(false);
        });
        Schema::create('email_challenges', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('email_key', 64);
            $table->string('code_hash', 64);
            $table->string('purpose', 12);
            $table->text('candidate')->nullable();
            $table->uuid('device_id');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at')->index();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('created_at');
            $table->index(['email_key', 'created_at']);
        });
        Schema::create('full_products', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 48)->unique();
            $table->string('type', 12);
            $table->string('section', 24)->nullable();
            $table->json('title');
            $table->json('description');
            $table->text('license_note')->nullable();
            $table->string('art_path', 220)->nullable();
            $table->foreignId('book_id')->nullable()->constrained('library_books')->restrictOnDelete();
            $table->json('components')->nullable();
            $table->unsignedTinyInteger('sample_pages')->default(0);
            $table->unsignedInteger('amount_minor');
            $table->unsignedInteger('offer_minor')->nullable();
            $table->timestamp('offer_start')->nullable();
            $table->timestamp('offer_end')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamps();
        });
        Schema::create('full_entitlements', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('full_products')->restrictOnDelete();
            $table->foreignUuid('order_id')->constrained('payment_orders')->restrictOnDelete();
            $table->timestamp('created_at');
            $table->primary(['order_id', 'product_id', 'user_id'], 'full_entitlements_primary');
            $table->index(['user_id', 'product_id']);
        });
        Schema::create('full_wishlist', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('full_products')->cascadeOnDelete();
            $table->primary(['user_id', 'product_id']);
        });
        Schema::create('full_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('full_products')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('body');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'product_id']);
        });
        Schema::create('full_rewards', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->timestamp('created_at');
            $table->primary(['user_id', 'day']);
        });
        Schema::create('full_coupons', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->unsignedTinyInteger('percentage');
            $table->unsignedInteger('limit');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('active')->default(false);
        });
        Schema::create('full_coupon_orders', function (Blueprint $table): void {
            $table->foreignId('coupon_id')->constrained('full_coupons')->restrictOnDelete();
            $table->foreignUuid('order_id')->unique()->constrained('payment_orders')->cascadeOnDelete();
            $table->index('coupon_id');
        });
        Schema::create('full_refund_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('order_id')->unique()->constrained('payment_orders')->restrictOnDelete();
            $table->text('reason');
            $table->string('status', 16)->default('pending');
            $table->timestamps();
        });
        Schema::create('full_referrals', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at');
            $table->index('referrer_id');
        });
        Schema::create('full_reactions', function (Blueprint $table): void {
            $table->foreignId('message_id')->constrained('discussion_messages')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('emoji', 16);
            $table->primary(['message_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('full_reactions');
        Schema::dropIfExists('full_referrals');
        Schema::dropIfExists('full_refund_requests');
        Schema::dropIfExists('full_coupon_orders');
        Schema::dropIfExists('full_coupons');
        Schema::dropIfExists('full_rewards');
        Schema::dropIfExists('full_reviews');
        Schema::dropIfExists('full_wishlist');
        Schema::dropIfExists('full_entitlements');
        Schema::dropIfExists('full_products');
        Schema::dropIfExists('email_challenges');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['profile_avatar', 'email_password_enabled']));
        Schema::table('member_notice_settings', fn (Blueprint $table) => $table->dropColumn('promos'));
    }
};
