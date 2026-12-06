<?php

namespace App\Admin;

use Illuminate\Support\Facades\Lang;

final class InterfaceLabels
{
    public static function state(string|int|float $state): string
    {
        $key = 'admin.'.$state;

        return Lang::has($key) ? __($key) : (string) $state;
    }
}
