<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'code', 'kind', 'name_bn', 'name_en', 'description_bn', 'description_en', 'price_bdt',
    'duration_months', 'booking_total', 'booking_per_month', 'includes_registration', 'published', 'sort_order',
])]
class MembershipPackage extends Model
{
    public const KINDS = ['registration', 'single_adda', 'membership', 'meal'];

    public static function publishedCatalog(): Builder
    {
        return self::query()->where('published', true)->orderBy('sort_order')->orderBy('id');
    }

    public function publicPayload(): array
    {
        return [
            'code' => $this->code,
            'kind' => $this->kind,
            'name' => ['bn' => $this->name_bn, 'en' => $this->name_en],
            'description' => ['bn' => $this->description_bn, 'en' => $this->description_en],
            'price_bdt' => $this->price_bdt,
            'currency' => 'BDT',
            'duration_months' => $this->duration_months,
            'booking_total' => $this->booking_total,
            'booking_per_month' => $this->booking_per_month,
            'includes_registration' => $this->includes_registration,
        ];
    }

    protected function casts(): array
    {
        return [
            'price_bdt' => 'integer',
            'duration_months' => 'integer',
            'booking_total' => 'integer',
            'booking_per_month' => 'integer',
            'published' => 'boolean',
            'includes_registration' => 'boolean',
        ];
    }
}
