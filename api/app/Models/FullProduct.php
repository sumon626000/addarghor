<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FullProduct extends Model
{
    public const BOXES = ['joy', 'care', 'tea', 'festival', 'nature'];

    protected $fillable = ['code', 'type', 'section', 'title', 'description', 'license_note', 'art_path',
        'book_id', 'components', 'sample_pages', 'amount_minor', 'offer_minor', 'offer_start', 'offer_end', 'published'];

    protected $hidden = ['art_path', 'license_note'];

    protected function casts(): array
    {
        return ['title' => 'array', 'description' => 'array', 'components' => 'array', 'published' => 'boolean',
            'offer_start' => 'datetime', 'offer_end' => 'datetime'];
    }

    public function price(): int
    {
        return $this->offer_minor !== null && $this->offer_start?->isPast() && $this->offer_end?->isFuture()
            ? $this->offer_minor : $this->amount_minor;
    }

    public function publicProduct(): array
    {
        return $this->toArray() + ['price_minor' => $this->price(), 'has_art' => $this->art_path !== null];
    }
}
