<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class HelpArticle extends Model
{
    public const POLICIES = ['privacy', 'terms', 'community', 'payment_refund', 'copyright', 'child_safety',
        'account_data', 'permissions', 'play_data_safety'];

    protected $fillable = ['kind', 'code', 'version', 'category', 'title', 'body', 'requires_consent', 'published_at'];

    protected function casts(): array
    {
        return ['title' => 'array', 'body' => 'array', 'requires_consent' => 'boolean', 'published_at' => 'datetime'];
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('published_at', '<=', now())
            ->whereNotExists(fn ($other) => $other->selectRaw('1')->from('help_articles as replacement')
                ->whereColumn('replacement.kind', 'help_articles.kind')->whereColumn('replacement.code', 'help_articles.code')
                ->whereColumn('replacement.version', '>', 'help_articles.version')->where('replacement.published_at', '<=', now()));
    }

    public static function needsConsent(int $member): bool
    {
        return self::query()->current()->where('kind', 'policy')->where('requires_consent', true)
            ->whereNotIn('id', DB::table('help_policy_consents')->where('user_id', $member)->select('article_id'))->exists();
    }
}
