<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Sanctum\PersonalAccessToken;

class MemberAccessToken extends PersonalAccessToken
{
    protected $table = 'member_sessions';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $hidden = ['access_hash', 'refresh_hash'];

    protected $casts = ['access_expires_at' => 'datetime'];

    public function tokenable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function findToken($token): ?static
    {
        if (! is_string($token) || ! preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            return null;
        }

        return static::query()->where('access_hash', hash('sha256', $token))->first();
    }

    protected function expiresAt(): Attribute
    {
        return Attribute::get(fn () => $this->access_expires_at);
    }

    protected function abilities(): Attribute
    {
        return Attribute::get(fn (): array => ['member']);
    }
}
