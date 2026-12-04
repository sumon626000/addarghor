<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('payment_order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('staff_user_id')->constrained('users')->restrictOnDelete();
            $table->string('gateway', 24);
            $table->string('reference', 120);
            $table->unsignedBigInteger('amount_minor');
            $table->string('reason', 300);
            $table->timestamp('recorded_at');
            $table->unique(['gateway', 'reference']);
        });
        Schema::table('payment_orders', function (Blueprint $table): void {
            $table->timestamp('last_recheck_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payment_orders', fn (Blueprint $table) => $table->dropColumn('last_recheck_at'));
        Schema::dropIfExists('payment_refunds');
    }
};
