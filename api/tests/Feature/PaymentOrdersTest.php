<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Mail\MemberPaymentNotice;
use App\Models\FullProduct;
use App\Models\MembershipPackage;
use App\Models\PaymentOrder;
use App\Models\Role;
use App\Models\User;
use App\Services\MemberSessions;
use App\Services\Payments\FakePaymentGateway;
use App\Services\Payments\PaymentOperations;
use App\Services\PublicConfiguration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaymentOrdersTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://payments.example.test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Http::preventStrayRequests();
    }

    public function test_fake_gateway_prices_drafts_idempotency_privacy_and_local_settlement(): void
    {
        config(['payments.gateway' => 'fake']);
        $first = $this->member('01900006101');
        $second = $this->member('01900006102');
        $input = ['package_code' => 'single-adda', 'idempotency_key' => (string) Str::uuid(), 'amount_minor' => 1];
        $this->postJson('/api/v1/orders', $input)->assertUnauthorized();
        $this->postJson('/api/v1/orders', $input, $first)->assertNotFound();

        MembershipPackage::query()->whereIn('code', ['registration', 'single-adda'])->update(['published' => true]);
        $order = $this->postJson('/api/v1/orders', $input, $first)->assertOk()
            ->assertJsonPath('data.amount_minor', 100000)->assertJsonPath('data.status', 'pending')
            ->assertJsonCount(2, 'data.items')->json('data.id');
        $this->postJson('/api/v1/orders', $input, $first)->assertOk()->assertJsonPath('data.id', $order);
        $this->postJson('/api/v1/orders', array_replace($input, ['idempotency_key' => (string) Str::uuid()]), $first)->assertConflict();
        $this->getJson('/api/v1/orders/'.$order, $second)->assertNotFound();
        $this->postJson('/api/v1/orders/'.$order.'/recheck', [], $second)->assertNotFound();
        $this->postJson('/api/v1/orders/'.$order.'/recheck', [], $first)->assertOk()->assertJsonPath('data.status', 'pending');

        $this->artisan('payment:simulate', ['order' => $order])->assertSuccessful();
        $this->artisan('payment:simulate', ['order' => $order])->assertSuccessful();
        $this->assertDatabaseCount('payments', 1);
        $this->getJson('/api/v1/orders/'.$order, $first)->assertOk()->assertJsonPath('data.status', 'paid');
        $this->postJson('/api/v1/orders', array_replace($input, ['idempotency_key' => (string) Str::uuid()]), $first)
            ->assertOk()->assertJsonPath('data.amount_minor', 50000)->assertJsonCount(1, 'data.items');
    }

    public function test_full_store_order_preserves_product_code_and_grants_ownership_once(): void
    {
        config(['payments.gateway' => 'fake']);
        $member = $this->member('01900006109');
        $buyer = User::query()->where('phone', '+8801900006109')->sole();
        $buyer->forceFill(['member_access_until' => now()->addDay()])->save();
        $superAdmin = User::factory()->create([
            'role_id' => Role::query()->where('name', StaffRole::SuperAdmin->value)->value('id'),
        ]);
        $settings = app(PublicConfiguration::class);
        $product = FullProduct::query()->create([
            'code' => 'full-demo-emoji', 'type' => 'emoji', 'section' => 'joy',
            'title' => ['bn' => 'Demo', 'en' => 'Demo'],
            'description' => ['bn' => 'Demo', 'en' => 'Demo'],
            'license_note' => 'Test fixture', 'amount_minor' => 15000, 'published' => true,
        ]);
        $input = ['package_code' => $product->code, 'idempotency_key' => (string) Str::uuid()];
        $this->postJson('/api/v1/orders', $input, $member)->assertNotFound();
        $settings->save($superAdmin, ['launch_profile' => 'FULL', 'flag_overrides' => ['shop_emoji' => false]]);
        $this->postJson('/api/v1/orders', $input, $member)->assertNotFound();

        $settings->save($superAdmin, ['launch_profile' => 'FULL']);
        $order = $this->postJson('/api/v1/orders', $input, $member)->assertOk()
            ->assertJsonPath('data.amount_minor', 15000)->json('data.id');
        $this->assertDatabaseHas('payment_orders', ['id' => $order, 'package_code' => $product->code]);
        $this->postJson('/api/v1/orders', $input, $member)->assertOk()->assertJsonPath('data.id', $order);
        $this->artisan('payment:simulate', ['order' => $order])->assertSuccessful();
        $this->artisan('payment:simulate', ['order' => $order])->assertSuccessful();
        $this->assertDatabaseCount('full_entitlements', 1);
        $this->assertDatabaseHas('full_entitlements', ['user_id' => $buyer->id, 'product_id' => $product->id]);
    }

    public function test_uddoktapay_checks_shared_key_and_verifies_amount_before_marking_paid(): void
    {
        $this->configureMerchant();
        $member = $this->member('01900006103');
        MembershipPackage::query()->where('code', 'membership-6m')->update(['published' => true]);

        $reference = null;
        $amount = '2999.00';
        $invoice = 'test-invoice';
        Http::fake([
            self::BASE.'/api/checkout-v2' => function ($request) use (&$reference) {
                $this->assertSame('3000.00', $request['amount']);
                $this->assertTrue($request->hasHeader('RT-UDDOKTAPAY-API-KEY', 'server-test-key'));
                $reference = $request['metadata']['order_id'];

                return Http::response(['status' => true, 'payment_url' => self::BASE.'/payment/example']);
            },
            self::BASE.'/api/verify-payment' => function ($request) use (&$reference, &$amount) {
                return Http::response([
                    'invoice_id' => $request['invoice_id'], 'amount' => $amount,
                    'status' => 'COMPLETED', 'payment_method' => 'bKash', 'transaction_id' => 'test-charge',
                    'metadata' => ['order_id' => $reference],
                ]);
            },
        ]);

        $key = (string) Str::uuid();
        $input = ['package_code' => 'membership-6m', 'idempotency_key' => $key, 'receipt_email' => 'buyer@example.test'];
        $order = $this->postJson('/api/v1/orders', $input, $member)->assertOk()
            ->assertJsonPath('data.checkout_url', self::BASE.'/payment/example')->json('data.id');
        $this->postJson('/api/v1/orders', $input, $member)->assertOk()->assertJsonPath('data.id', $order);
        $hook = ['invoice_id' => $invoice, 'status' => 'COMPLETED', 'amount' => '3000.00'];
        $this->postJson('/api/v1/payments/uddoktapay/webhook', $hook)->assertUnauthorized();
        Http::assertSentCount(1);
        $auth = ['RT-UDDOKTAPAY-API-KEY' => 'server-test-key'];
        $this->postJson('/api/v1/payments/uddoktapay/webhook', $hook, $auth)->assertConflict();
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseHas('payment_orders', ['id' => $order, 'status' => 'pending']);

        $amount = '3000.00';
        $this->postJson('/api/v1/payments/uddoktapay/webhook', $hook, $auth)->assertOk();
        $this->postJson('/api/v1/payments/uddoktapay/webhook', $hook, $auth)->assertOk();
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['payment_order_id' => $order, 'method' => 'bkash', 'amount_minor' => 300000]);
        $this->postJson('/api/v1/payments/uddoktapay/callback', ['order_id' => $order, 'invoice_id' => $invoice], $member)
            ->assertOk()->assertJsonPath('data.status', 'paid');
        Http::assertSentCount(3);

        $other = $this->postJson('/api/v1/orders', array_replace($input, ['idempotency_key' => (string) Str::uuid()]), $member)
            ->assertOk()->json('data.id');
        $this->postJson('/api/v1/orders/'.$other.'/recheck', ['invoice_id' => 'other-invoice'], $member)->assertConflict();
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_lost_checkout_response_reserves_one_order_for_reconciliation(): void
    {
        $this->configureMerchant();
        $member = $this->member('01900006104');
        MembershipPackage::query()->where('code', 'membership-12m')->update(['published' => true]);
        Http::fake([self::BASE.'/api/checkout-v2' => Http::failedConnection()]);
        $input = [
            'package_code' => 'membership-12m', 'idempotency_key' => (string) Str::uuid(),
            'receipt_email' => 'buyer@example.test',
        ];
        $this->postJson('/api/v1/orders', $input, $member)->assertServiceUnavailable();
        $this->postJson('/api/v1/orders', $input, $member)->assertOk()->assertJsonPath('data.status', 'creating');
        $this->assertDatabaseCount('payment_orders', 1);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_fake_gateway_is_rejected_in_production(): void
    {
        config(['payments.gateway' => 'fake']);
        $member = $this->member('01900006105');
        MembershipPackage::query()->where('code', 'membership-6m')->update(['published' => true]);
        $this->app->instance('env', 'production');

        $this->postJson('/api/v1/orders', [
            'package_code' => 'membership-6m', 'idempotency_key' => (string) Str::uuid(),
        ], $member)->assertServiceUnavailable();
        $this->assertDatabaseCount('payment_orders', 0);
    }

    public function test_receipts_membership_renewal_and_refund_follow_the_verified_ledger(): void
    {
        config(['payments.gateway' => 'fake']);
        MembershipPackage::query()->where('code', 'membership-6m')->update(['published' => true]);
        $member = $this->member('01900006106');
        $other = $this->member('01900006107');
        $buy = fn () => $this->postJson('/api/v1/orders', [
            'package_code' => 'membership-6m', 'idempotency_key' => (string) Str::uuid(),
        ], $member)->assertOk()->json('data.id');
        $first = $buy();
        $this->getJson('/api/v1/receipts/'.$first, $member)->assertNotFound();
        $this->getJson('/api/v1/me', $member)->assertJsonPath('data.membership_required', true);
        $this->artisan('payment:simulate', ['order' => $first])->assertSuccessful();
        $this->getJson('/api/v1/receipts/'.$first, $other)->assertNotFound();
        $this->getJson('/api/v1/receipts/'.$first, $member)->assertOk()->assertJsonPath('data.amount_minor', 300000);
        $this->getJson('/api/v1/me', $member)->assertJsonPath('data.membership_required', false);
        $this->getJson('/api/v1/me/membership', $member)->assertJsonPath('data.booking_total', 6);

        $second = $buy();
        $this->artisan('payment:simulate', ['order' => $second])->assertSuccessful();
        $firstEnd = DB::table('membership_entitlements')->where('payment_order_id', $first)->value('ends_at');
        $this->assertDatabaseHas('membership_entitlements', ['payment_order_id' => $second, 'starts_at' => $firstEnd]);

        $admin = User::factory()->create(['role_id' => Role::query()->where('name', StaffRole::Admin->value)->value('id')]);
        $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->actingAs($admin)->get('/admin/payments')->assertOk();
        $order = PaymentOrder::query()->findOrFail($first);
        $operations = app(PaymentOperations::class);
        $this->assertThrows(fn () => $operations->recordRefund($admin, $order, 'Refund-100', 'Completed'),
            AuthorizationException::class);

        $superAdmin = User::factory()->create(['role_id' => Role::query()->where('name', StaffRole::SuperAdmin->value)->value('id')]);
        Mail::fake();
        $this->assertThrows(fn () => $operations->resendReceipt($admin, $order), AuthorizationException::class);
        $this->assertThrows(fn () => $operations->resendReceipt($superAdmin, $order), ValidationException::class);
        $recipient = User::query()->findOrFail($order->user_id);
        $recipient->forceFill(['email' => 'receipt@example.test', 'email_verified_at' => now()])->save();
        $operations->resendReceipt($superAdmin, $order);
        Mail::assertQueued(MemberPaymentNotice::class, fn ($mail) => $mail->hasTo($recipient->email));
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.receipt_queued']);
        $operations->recordRefund($superAdmin, $order, 'Refund-100', 'Completed through provider');
        $this->assertDatabaseHas('payment_refunds', ['payment_order_id' => $first, 'amount_minor' => 300000]);
        $this->assertNotNull(DB::table('membership_entitlements')->where('payment_order_id', $first)->value('revoked_at'));
        $this->getJson('/api/v1/receipts/'.$first, $member)->assertOk()->assertJsonPath('data.status', 'refunded');
        $this->getJson('/api/v1/me', $member)->assertJsonPath('data.membership_required', true);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.refund_recorded']);
    }

    public function test_scheduler_rechecks_known_local_invoices(): void
    {
        config(['payments.gateway' => 'fake']);
        MembershipPackage::query()->where('code', 'membership-6m')->update(['published' => true]);
        $member = $this->member('01900006108');
        $id = $this->postJson('/api/v1/orders', [
            'package_code' => 'membership-6m', 'idempotency_key' => (string) Str::uuid(),
        ], $member)->assertOk()->json('data.id');
        Cache::put(FakePaymentGateway::key($id), true, 60);
        $this->artisan('payment:recheck')->assertSuccessful();
        $this->assertDatabaseHas('payment_orders', ['id' => $id, 'status' => 'paid']);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_membership_reminder_queues_once_for_the_configured_day(): void
    {
        config(['payments.gateway' => 'fake']);
        Mail::fake();
        MembershipPackage::query()->where('code', 'membership-6m')->update(['published' => true]);
        $member = $this->member('01900006110');
        $id = $this->postJson('/api/v1/orders', [
            'package_code' => 'membership-6m', 'idempotency_key' => (string) Str::uuid(),
        ], $member)->assertOk()->json('data.id');
        $this->artisan('payment:simulate', ['order' => $id])->assertSuccessful();
        $user = User::query()->findOrFail(PaymentOrder::query()->findOrFail($id)->user_id);
        $user->forceFill(['email' => 'expiry@example.test', 'email_verified_at' => now(), 'account_status' => 'active'])->save();
        $this->travelTo(now()->addMonthsNoOverflow(6)->subDays(7));

        $this->artisan('membership:remind')->assertSuccessful();
        $this->artisan('membership:remind')->assertSuccessful();
        Mail::assertQueued(MemberPaymentNotice::class, 1);
        $this->assertDatabaseHas('membership_reminders', ['days_remaining' => 7]);
    }

    private function configureMerchant(): void
    {
        config(['payments.gateway' => 'uddoktapay', 'payments.uddoktapay' => [
            'base_url' => self::BASE, 'api_key' => 'server-test-key',
            'redirect_url' => 'https://app.example.test/return',
            'cancel_url' => 'https://app.example.test/cancel',
            'webhook_url' => 'https://app.example.test/api/v1/payments/uddoktapay/webhook',
        ]]);
    }

    private function member(string $phone): array
    {
        $number = '+88'.$phone;
        $user = User::factory()->create(['role_id' => Role::query()->where('name', StaffRole::Member->value)->value('id')]);
        $user->forceFill(['phone' => $number, 'dob' => '1990-01-01', 'consented_at' => now(), 'email_verified_at' => null])->save();
        $tokens = app(MemberSessions::class)->login($number, (string) Str::uuid(), 'en');

        return ['Authorization' => 'Bearer '.$tokens['access_token']];
    }
}
