<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected function casts(): array
    {
        return ['data' => 'array', 'version' => 'integer'];
    }
}
