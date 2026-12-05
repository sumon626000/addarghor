<?php
namespace App\Security;
final class LocalePolicy {
    public static function validate(string $locale): string {
        if (!in_array($locale, ['bn', 'en'], true)) {
            throw new \InvalidArgumentException('invalid_locale');
        }
        return $locale;
    }
}
