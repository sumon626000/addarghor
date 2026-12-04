<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_orders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('idempotency_key');
            $table->string('package_code', 48);
            $table->unsignedBigInteger('amount_minor');
            $table->string('currency', 3)->default('BDT');
            $table->json('items');
            $table->boolean('registers_member');
            $table->string('gateway', 24);
            $table->string('status', 20)->index();
            $table->string('gateway_invoice', 120)->nullable();
            $table->text('checkout_url')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'idempotency_key']);
            $table->unique(['gateway', 'gateway_invoice']);
        });

        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('payment_order_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->string('currency', 3);
            $table->string('gateway', 24);
            $table->string('invoice_id', 120);
            $table->string('method', 40);
            $table->string('transaction_id', 120);
            $table->timestamp('verified_at');
            $table->unique(['gateway', 'invoice_id']);
            $table->unique(['gateway', 'method', 'transaction_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('payment_orders');
    }
};
