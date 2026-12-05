<?php
declare(strict_types=1);
namespace App\Chat;
final class ChatPolicy {
    // Inputs must be loaded from trusted state, never supplied as client claims.
    public static function group(bool $active, bool $member, bool $session, bool $enabled, bool $archived, bool $muted, int $now, int $nextSend): bool {
        return $active && $member && $session && $enabled && !$archived && !$muted && $now >= $nextSend;
    }
    public static function dm(bool $senderActive, bool $recipientActive, bool $session, bool $enabled, string $request, bool $blocked): bool {
        return $senderActive && $recipientActive && $session && $enabled && $request === 'accepted' && !$blocked;
    }
    public static function approveJoin(int $capacity, int $count, bool $authorized, string $state, bool $archived): bool {
        return $authorized && !$archived && $state === 'pending' && $capacity >= 20 && $capacity <= 200 && $count >= 0 && $count < $capacity;
    }
    public static function acceptDM(string $actor, string $recipient, string $state, bool $bothActive, bool $blocked): bool {
        return $actor !== '' && $actor === $recipient && $state === 'pending' && $bothActive && !$blocked;
    }
    public static function textPayload(array $payload, bool $linksEnabled = false): bool {
        if (count($payload) !== 2 || !isset($payload['client_id'], $payload['text']) || !is_string($payload['client_id']) || !is_string($payload['text'])) return false;
        $text = $payload['text'];
        if (!preg_match('/\A[a-zA-Z0-9_-]{16,64}\z/D', $payload['client_id']) || strlen($text) > 16000 || !preg_match('//u', $text) || !preg_match('/[^\s\p{C}]/u', $text)) return false;
        if (!$linksEnabled && preg_match('~(?:https?\s*:\s*/|www\s*\.|[\p{L}\p{N}-]+\.[\p{L}]{2,})~iu', $text)) return false;
        return true;
    }
    public static function reportAccess(bool $moderator, string $requested, string $reported): bool {
        return $moderator && $reported !== '' && $requested === $reported;
    }
}
