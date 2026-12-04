<?php

namespace App\Services\Payments;

use App\Models\PaymentOrder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class UddoktaPayGateway implements PaymentGateway
{
    private const API_HEADER = 'RT-UDDOKTAPAY-API-KEY';

    public function __construct(private readonly array $config)
    {
        abort_unless(self::httpsOrigin($this->config['base_url'] ?? null) !== null
            && parse_url($this->config['base_url'], PHP_URL_QUERY) === null
            && is_string($this->config['api_key'] ?? null) && $this->config['api_key'] !== '', 503);
    }

    public function ensureCheckoutReady(): void
    {
        foreach (['redirect_url', 'cancel_url', 'webhook_url'] as $field) {
            abort_unless(self::httpsOrigin($this->config[$field] ?? null) !== null, 503);
        }
    }

    public function checkout(PaymentOrder $order, string $name, ?string $email): Checkout
    {
        $this->ensureCheckoutReady();
        $callbacks = array_intersect_key($this->config, array_flip(['redirect_url', 'cancel_url', 'webhook_url']));

        $response = $this->post('checkout-v2', $callbacks + [
            'full_name' => $name,
            'email' => $email,
            'amount' => sprintf('%d.%02d', intdiv($order->amount_minor, 100), $order->amount_minor % 100),
            'metadata' => ['order_id' => $order->id],
            'return_type' => 'GET',
        ]);
        $url = $response['payment_url'] ?? null;
        abort_unless(($response['status'] ?? false) === true && self::httpsOrigin($url) === self::httpsOrigin($this->config['base_url']), 503);

        return new Checkout($url);
    }

    public function verify(string $invoice): VerifiedCharge
    {
        $response = $this->post('verify-payment', ['invoice_id' => $invoice]);
        $metadata = $response['metadata'] ?? null;
        $order = is_array($metadata) ? ($metadata['order_id'] ?? null) : null;
        $amount = $response['amount'] ?? null;
        $status = match ($response['status'] ?? null) {
            'COMPLETED' => 'paid',
            'PENDING' => 'pending',
            'ERROR' => 'failed',
            default => null,
        };
        abort_unless(is_string($order) && ($response['invoice_id'] ?? null) === $invoice
            && (is_string($amount) || is_int($amount))
            && preg_match('/\A([0-9]{1,8})(?:\.([0-9]{1,2}))?\z/', (string) $amount, $parts)
            && in_array($response['currency'] ?? 'BDT', ['BDT'], true)
            && $status !== null, 503);

        $method = $response['payment_method'] ?? null;
        $transaction = $response['transaction_id'] ?? null;

        return new VerifiedCharge(
            $order, $invoice, (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0'), $status,
            is_string($method) ? strtolower(trim($method)) : null,
            is_string($transaction) ? trim($transaction) : null,
        );
    }

    public function acceptsWebhook(?string $key): bool
    {
        return $key !== null && hash_equals($this->config['api_key'], $key);
    }

    private function post(string $endpoint, array $payload): array
    {
        try {
            $response = Http::acceptJson()->asJson()
                ->withHeaders([self::API_HEADER => $this->config['api_key']])
                ->withoutRedirecting()->connectTimeout(4)->timeout(12)
                ->post(rtrim($this->config['base_url'], '/').'/api/'.$endpoint, $payload);
        } catch (ConnectionException) {
            abort(503);
        }
        abort_unless($response->successful() && is_array($response->json()), 503);

        return $response->json();
    }

    private static function httpsOrigin(mixed $url): ?string
    {
        $parts = is_string($url) ? parse_url($url) : false;
        if (! is_array($parts) || ($parts['scheme'] ?? null) !== 'https' || empty($parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            return null;
        }

        return strtolower($parts['host']).':'.($parts['port'] ?? 443);
    }
}
