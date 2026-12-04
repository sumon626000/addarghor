<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Adda extends Model
{
    protected $fillable = ['title', 'body', 'venue', 'starts_at', 'booking_closes_at', 'cancellation_closes_at', 'seats', 'night_meal', 'status',
        'ends_at', 'organizer_phone'];

    protected function casts(): array
    {
        return ['title' => 'array', 'body' => 'array', 'venue' => 'array', 'night_meal' => 'boolean',
            'starts_at' => 'datetime', 'booking_closes_at' => 'datetime', 'cancellation_closes_at' => 'datetime',
            'ends_at' => 'datetime', 'mode_until' => 'datetime'];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(AddaBooking::class);
    }

    public function effectiveEnd(): Carbon
    {
        return $this->ends_at ?? $this->starts_at->copy()->addHours(3);
    }
}
