<?php
declare(strict_types=1);
namespace App\Security;
final class SessionPolicy {
    // Inputs must originate from verified server identity and persisted records, never request claims.
    public static function allows(string $accountState, bool $verified, bool $revoked, int $expiresAt, int $now): bool {
        return $verified && !$revoked && $expiresAt > $now && in_array($accountState, ['registered','active','expired'], true);
    }
    public static function tokenDigest(string $token): string {
        return hash('sha256', $token);
    }
    public static function issueToken(): string {
        return bin2hex(random_bytes(32));
    }
}
