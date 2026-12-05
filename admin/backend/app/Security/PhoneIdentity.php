<?php
declare(strict_types=1);
namespace App\Security;
final class PhoneIdentity {
    public static function normalize(string $input): string {
        $input = strtr(trim($input), array_combine(preg_split('//u', '০১২৩৪৫৬৭৮৯', -1, PREG_SPLIT_NO_EMPTY), str_split('0123456789')));
        $input = str_replace([' ', '-'], '', $input);
        if (preg_match('/\A01[3-9][0-9]{8}\z/', $input)) $input = '+88'.$input;
        if (preg_match('/\A8801[3-9][0-9]{8}\z/', $input)) $input = '+'.$input;
        if (!preg_match('/\A\+8801[3-9][0-9]{8}\z/', $input)) throw new \InvalidArgumentException('INVALID_PHONE');
        return $input;
    }
}
