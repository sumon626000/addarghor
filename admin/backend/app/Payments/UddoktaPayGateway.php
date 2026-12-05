<?php
namespace App\Payments;

use Illuminate\Support\Facades\Http;
use RuntimeException;

final class UddoktaPayGateway
{
    private function post(string $path, array $payload): array
    {
        $base = rtrim((string)config('services.uddoktapay.base_url'), '/');
        $key = (string)config('services.uddoktapay.key');
        $parts = parse_url($base);
        if (!$parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment']) || $key === '') throw new RuntimeException('Payment provider not configured');
        // No automatic retry: checkout may have succeeded remotely before timeout.
        $response = Http::acceptJson()->asJson()->withHeaders(['RT-UDDOKTAPAY-API-KEY'=>$key])->withOptions(['allow_redirects'=>false])->connectTimeout(5)->timeout(20)->post($base.$path, $payload);
        $data = $response->json();
        if (!$response->successful() || !is_array($data)) throw new RuntimeException('Payment provider response unavailable');
        return $data;
    }

    public function verify(string $invoice): array
    {
        if (!preg_match('/\A[A-Za-z0-9_-]{1,128}\z/', $invoice)) throw new RuntimeException('Invalid invoice reference');
        return $this->post('/api/verify-payment', ['invoice_id'=>$invoice]);
    }

    public function checkout(string $order, int $minor, string $name, string $email, string $return, string $cancel, string $webhook): string
    {
        if ($order === '' || trim($name) === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Customer details required');
        foreach ([$return,$cancel,$webhook] as $url) if (!filter_var($url,FILTER_VALIDATE_URL) || parse_url($url,PHP_URL_SCHEME)!=='https') throw new RuntimeException('HTTPS callback required');
        $data = $this->post('/api/checkout-v2', ['full_name'=>$name,'email'=>$email,'amount'=>UddoktaPayContract::amount($minor),'metadata'=>['order_id'=>$order],'redirect_url'=>$return,'return_type'=>'GET','cancel_url'=>$cancel,'webhook_url'=>$webhook]);
        $url = $data['payment_url'] ?? null;
        $host = parse_url((string)config('services.uddoktapay.base_url'), PHP_URL_HOST);
        if (($data['status'] ?? null)!==true || !is_string($url) || !filter_var($url,FILTER_VALIDATE_URL) || parse_url($url,PHP_URL_SCHEME)!=='https' || parse_url($url,PHP_URL_HOST)!==$host || parse_url($url,PHP_URL_USER)!==null || parse_url($url,PHP_URL_PASS)!==null) throw new RuntimeException('Untrusted checkout response');
        return $url;
    }
}
