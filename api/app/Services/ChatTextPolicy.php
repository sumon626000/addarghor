<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Validation\ValidationException;

class ChatTextPolicy
{
    public function validate(string $text, User $member): void
    {
        app(FullStore::class)->validateEmoji($text, $member);
        $config = app(PublicConfiguration::class);
        $settings = $config->formData()['chat_rules'] ?? [];
        if (($settings['links'] ?? false) && preg_match('/(?:\b[a-z][a-z0-9+.-]*:\/\/|\bwww\.|\b[a-z0-9-]+\.(?:com|net|org|io|bd|app)\b)/iu', $text)) {
            $this->reject();
        }
        if (($settings['phones'] ?? false) && preg_match('/(?<![0-9০-৯])(?:\+?[0-9০-৯][ ().-]*){8,15}(?![0-9০-৯])/u', $text)) {
            $this->reject();
        }
        if ($settings['words'] ?? false) {
            $needles = preg_split('/\R/u', $settings['banned_words'] ?? '', -1, PREG_SPLIT_NO_EMPTY);
            foreach ($needles ?: [] as $needle) {
                $term = trim($needle);
                if ($term !== '' && mb_stripos($text, $term) !== false) {
                    $this->reject();
                }
            }
        }
        if (! $config->snapshot()['flags']['unicode_emoji'] &&
            preg_match('/[\p{Extended_Pictographic}\p{Regional_Indicator}\x{20E3}]/u', $text)) {
            $this->reject();
        }
    }

    private function reject(): never
    {
        throw ValidationException::withMessages(['body' => __('groups.text_only')]);
    }
}
