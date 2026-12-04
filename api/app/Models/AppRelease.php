<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppRelease extends Model
{
    protected $fillable = ['channel', 'version_code', 'minimum_code', 'version_name', 'notes', 'rollout', 'apk_path', 'published_at'];

    protected $hidden = ['apk_path'];

    protected function casts(): array
    {
        return ['notes' => 'array', 'published_at' => 'datetime'];
    }
}
