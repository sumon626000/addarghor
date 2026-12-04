<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DiscussionGroup extends Model
{
    protected $fillable = ['title', 'description', 'capacity', 'slow_seconds', 'published'];

    protected function casts(): array
    {
        return ['title' => 'array', 'description' => 'array', 'published' => 'boolean'];
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'discussion_members', 'group_id', 'user_id')
            ->withPivot('status', 'muted_until')->withTimestamps();
    }
}
