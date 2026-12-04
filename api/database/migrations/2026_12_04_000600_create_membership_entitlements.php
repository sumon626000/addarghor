<?php

use App\Models\PaymentOrder;
use App\Services\Payments\MembershipEntitlements;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_entitlements', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('payment_order_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 24);
            $table->string('package_code', 48);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->unsignedSmallInteger('booking_total');
            $table->unsignedSmallInteger('booking_per_month')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->index(['user_id', 'kind', 'ends_at']);
        });
        Schema::table('payments', function (Blueprint $table): void {
            $table->json('receipt_company')->nullable();
        });

        PaymentOrder::query()->where('status', 'paid')->whereNotNull('user_id')->orderBy('paid_at')->orderBy('id')
            ->each(fn (PaymentOrder $order) => app(MembershipEntitlements::class)->grant($order));
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('receipt_company'));
        Schema::dropIfExists('membership_entitlements');
    }
};
