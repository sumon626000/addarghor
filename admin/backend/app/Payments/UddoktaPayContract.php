<?php
namespace App\Payments;

use InvalidArgumentException;

final class UddoktaPayContract
{
    public static function minor(string $amount): int
    {
        if (!preg_match('/\A(0|[1-9][0-9]{0,8})(?:\.([0-9]{1,2}))?\z/', $amount, $m)) {
            throw new InvalidArgumentException('Invalid gateway amount');
        }
        return (int)$m[1] * 100 + (int)str_pad($m[2] ?? '', 2, '0');
    }

    public static function amount(int $minor): string
    {
        if ($minor <= 0 || $minor > 99999999999) throw new InvalidArgumentException('Invalid order amount');
        return intdiv($minor, 100).'.'.str_pad((string)($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function matches(array $data, string $invoice, string $order, int $minor): bool
    {
        if (($data['status'] ?? null) !== 'COMPLETED' || ($data['invoice_id'] ?? null) !== $invoice || $invoice === '' || $order === '' || $minor <= 0) return false;
        if (!is_array($data['metadata'] ?? null) || ($data['metadata']['order_id'] ?? null) !== $order) return false;
        if (!is_string($data['transaction_id'] ?? null) || trim($data['transaction_id']) === '') return false;
        if (!is_string($data['amount'] ?? null)) return false;
        try { return self::minor($data['amount']) === $minor; } catch (InvalidArgumentException) { return false; }
    }
}
