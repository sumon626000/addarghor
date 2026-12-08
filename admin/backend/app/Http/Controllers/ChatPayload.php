<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

final class ChatPayload
{
    public static function read(Request $request): array
    {
        $data = $request->validate([
            'client_id' => ['required', 'uuid'],
            'body' => ['nullable', 'string', 'max:2000'],
            'sticker' => ['nullable', 'in:laugh,tea,heart,clap'],
            'photo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:3072',
                'dimensions:max_width=1800,max_height=1800'],
        ]);
        $body = trim($data['body'] ?? '');
        $sticker = $data['sticker'] ?? null;
        $photo = $request->file('photo');
        abort_if(($photo && $sticker) || ($body === '' && !$photo && !$sticker), 422);
        $encoded = $digest = null;
        if ($photo) {
            abort_unless(function_exists('imagecreatefromstring'), 503);
            $bytes = file_get_contents($photo->getRealPath());
            $image = @imagecreatefromstring($bytes ?: '');
            abort_unless($image, 422);
            $digest = hash('sha256', $bytes);
            ob_start();
            try {
                $ok = imagejpeg($image, null, 84);
                $jpeg = ob_get_contents();
            } finally {
                ob_end_clean();
            }
            abort_unless($ok && $jpeg && strlen($jpeg) <= 2 * 1024 * 1024, 422);
            $encoded = base64_encode($jpeg);
        }

        return [$data['client_id'], [
            'body' => $body, 'sticker' => $sticker,
            'photo_base64' => $encoded, 'photo_digest' => $digest,
        ]];
    }

    public static function assertRetry(object $stored, array $incoming): void
    {
        abort_unless($stored->body === $incoming['body'] &&
            $stored->sticker === $incoming['sticker'] &&
            $stored->photo_digest === $incoming['photo_digest'], 409);
    }

    public static function image(?string $encoded)
    {
        abort_unless($encoded !== null, 404);
        return response(base64_decode($encoded, true), 200, [
            'Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
