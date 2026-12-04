<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MusicTrack extends Model
{
    protected $fillable = ['title', 'artist', 'category', 'license_source', 'license_note', 'audio_path', 'published_at', 'rights_end_at'];

    protected $hidden = ['audio_path', 'license_note'];

    protected function casts(): array
    {
        return ['title' => 'array', 'published_at' => 'datetime', 'rights_end_at' => 'datetime'];
    }

    public function scopePlayable(Builder $query): Builder
    {
        return $query->where('published_at', '<=', now())->where(fn ($q) => $q->whereNull('rights_end_at')->orWhere('rights_end_at', '>', now()));
    }
}
