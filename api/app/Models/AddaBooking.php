<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AddaBooking extends Model
{
    protected $fillable = ['user_id', 'entitlement_id', 'booking_month', 'night_meal', 'cancelled_at'];

    protected function casts(): array
    {
        return ['night_meal' => 'boolean', 'cancelled_at' => 'datetime'];
    }
}
