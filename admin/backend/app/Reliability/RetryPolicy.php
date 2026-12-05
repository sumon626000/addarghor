<?php
declare(strict_types=1);
namespace App\Reliability;
final class RetryPolicy {
    // Mutations are never automatically replayed by this policy.
    public static function next(string $operation, string $failure, int $attempt): string {
        if ($attempt < 0) throw new \InvalidArgumentException('Invalid attempt');
        if (!in_array($operation, ['read','mutation','payment'], true)) return 'stop';
        if (!in_array($failure, ['timeout','offline','server','unknown'], true)) return 'stop';
        if ($operation !== 'read') return 'reconcile';
        return $attempt < 3 ? 'retry_read' : 'stop';
    }
}
