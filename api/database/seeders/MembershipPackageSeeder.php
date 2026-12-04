<?php

namespace Database\Seeders;

use App\Models\MembershipPackage;
use Illuminate\Database\Seeder;

class MembershipPackageSeeder extends Seeder
{
    public function run(): void
    {
        $drafts = [
            ['code' => 'registration', 'kind' => 'registration', 'price_bdt' => 500,
                'name_bn' => 'নিবন্ধন ফি', 'name_en' => 'Registration fee',
                'description_bn' => 'প্রথমবার এক আড্ডার পাসে প্রযোজ্য।', 'description_en' => 'Applies on a first single-adda pass.'],
            ['code' => 'single-adda', 'kind' => 'single_adda', 'price_bdt' => 500, 'booking_total' => 1,
                'name_bn' => 'এক আড্ডার পাস', 'name_en' => 'Single-adda pass',
                'description_bn' => 'একটি আড্ডার জন্য একটি বুকিং।', 'description_en' => 'One booking for one adda.'],
            ['code' => 'membership-6m', 'kind' => 'membership', 'price_bdt' => 3000,
                'duration_months' => 6, 'booking_total' => 6, 'booking_per_month' => 1, 'includes_registration' => true,
                'name_bn' => 'ছয় মাসের সদস্যপদ', 'name_en' => 'Six-month membership',
                'description_bn' => 'নিবন্ধন ফি ছাড়াই মোট ছয়টি আড্ডা, মাসে সর্বোচ্চ একটি।',
                'description_en' => 'Registration included. Six bookings in total, one per month.'],
            ['code' => 'membership-12m', 'kind' => 'membership', 'price_bdt' => 5000,
                'duration_months' => 12, 'booking_total' => 12, 'booking_per_month' => 1, 'includes_registration' => true,
                'name_bn' => 'এক বছরের সদস্যপদ', 'name_en' => 'Annual membership',
                'description_bn' => 'নিবন্ধন ফি ছাড়াই মোট বারোটি আড্ডা, মাসে সর্বোচ্চ একটি।',
                'description_en' => 'Registration included. Twelve bookings in total, one per month.'],
            ['code' => 'night-meal', 'kind' => 'meal', 'price_bdt' => 500,
                'name_bn' => 'রাতের খাবার', 'name_en' => 'Night meal',
                'description_bn' => 'যোগ্য আড্ডার জন্য ঐচ্ছিক খাবার।', 'description_en' => 'Optional meal for an eligible adda.'],
        ];

        foreach ($drafts as $index => $draft) {
            MembershipPackage::query()->firstOrCreate(['code' => $draft['code']], $draft + ['sort_order' => ($index + 1) * 10]);
        }
    }
}
