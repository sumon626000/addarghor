<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CommunityContent extends Model
{
    protected $table = 'community_content';

    protected $fillable = ['kind', 'title', 'body', 'url', 'starts_at', 'publish_at', 'unpublish_at', 'target_user_id', 'pinned'];

    protected function casts(): array
    {
        return ['title' => 'array', 'body' => 'array', 'pinned' => 'boolean',
            'starts_at' => 'datetime', 'publish_at' => 'datetime', 'unpublish_at' => 'datetime'];
    }

    public function scopeVisibleTo(Builder $query, ?int $member): Builder
    {
        return $query->where('publish_at', '<=', now())
            ->where(fn (Builder $query) => $query->whereNull('unpublish_at')->orWhere('unpublish_at', '>', now()))
            ->where(fn (Builder $query) => $query->whereNull('target_user_id')->orWhere('target_user_id', $member));
    }
}
