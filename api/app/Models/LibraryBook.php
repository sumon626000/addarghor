<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LibraryBook extends Model
{
    protected $fillable = ['title', 'description', 'author', 'category', 'license_source', 'license_note',
        'members_only', 'offline_allowed', 'pinned', 'publish_at'];

    protected $hidden = ['license_note', 'removed_at'];

    protected function casts(): array
    {
        return ['title' => 'array', 'description' => 'array', 'members_only' => 'boolean', 'offline_allowed' => 'boolean',
            'pinned' => 'boolean', 'publish_at' => 'datetime', 'removed_at' => 'datetime'];
    }

    public function editions(): HasMany
    {
        return $this->hasMany(LibraryEdition::class, 'book_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNull('removed_at')->where('publish_at', '<=', now())
            ->whereHas('editions', fn (Builder $edition) => $edition->where('active', true));
    }
}
