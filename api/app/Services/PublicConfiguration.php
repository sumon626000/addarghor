<?php

namespace App\Services;

use App\Enums\StaffPermission;
use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PublicConfiguration
{
    public const HOME_SECTIONS = ['membership', 'addas', 'live', 'question', 'good_work', 'announcement', 'quote'];

    public const CLIENT_FLAGS = [
        'auth_method' => 'mobile_otp',
        'membership_required' => true,
        'single_device' => true,
        'avatar_upload' => false,
        'min_age' => 18,
        'member_can_create_groups' => false,
        'shop_emoji' => false,
        'paid_books_store' => false,
        'gamification' => false,
        'promo_notifications' => false,
        'dark_theme' => false,
        'nav_style' => 'six_tabs',
        'adda_mode' => true,
        'unicode_emoji' => true,
    ];

    public const FULL_OVERRIDES = [
        'auth_method' => 'email_otp',
        'membership_required' => false,
        'single_device' => false,
        'avatar_upload' => true,
        'min_age' => 13,
        'member_can_create_groups' => true,
        'shop_emoji' => true,
        'paid_books_store' => true,
        'gamification' => true,
        'promo_notifications' => true,
        'dark_theme' => true,
    ];

    public function snapshot(): array
    {
        return $this->publicData(AppSetting::query()->findOrFail(1));
    }

    public function formData(): array
    {
        return AppSetting::query()->findOrFail(1)->data + [
            'launch_profile' => 'CLIENT',
            'maintenance' => ['enabled' => false],
            'demo_badge' => true,
            'home_sections' => self::HOME_SECTIONS,
        ];
    }

    public function homeSections(): array
    {
        return array_values(array_intersect($this->formData()['home_sections'] ?? [], self::HOME_SECTIONS));
    }

    public function save(User $actor, array $data): void
    {
        abort_unless($actor->hasPermissionTo(StaffPermission::ManageSettings), 403);

        DB::transaction(function () use ($actor, $data): void {
            $settings = AppSetting::query()->lockForUpdate()->findOrFail(1);
            $before = $settings->data;
            $settings->data = $data;
            if (! $settings->isDirty('data')) {
                return;
            }

            $settings->version++;
            $settings->save();
            app(AuditLogger::class)->record('settings.updated', $settings, $before, $data, $actor);
        });
    }

    private function publicData(AppSetting $settings): array
    {
        $data = $settings->data;
        $profile = $data['launch_profile'] ?? 'CLIENT';
        $defaults = $profile === 'FULL' ? array_replace(self::CLIENT_FLAGS, self::FULL_OVERRIDES) : self::CLIENT_FLAGS;
        $overrides = array_filter($data['flag_overrides'] ?? [], static fn ($value): bool => $value !== null && $value !== '');

        return [
            'version' => $settings->version,
            'launch_profile' => $profile,
            'flags' => array_replace($defaults, array_intersect_key($overrides, $defaults)),
            'company' => (object) array_intersect_key($data['company'] ?? [], array_flip(['name', 'address', 'email', 'phone'])),
            'texts' => (object) array_intersect_key($data['texts'] ?? [], array_flip(['bn', 'en'])),
            'maintenance' => (object) array_replace(['enabled' => false], array_intersect_key($data['maintenance'] ?? [], array_flip(['enabled', 'message_bn', 'message_en']))),
            'demo_badge' => app()->environment('local', 'testing') && (bool) ($data['demo_badge'] ?? true),
        ];
    }
}
