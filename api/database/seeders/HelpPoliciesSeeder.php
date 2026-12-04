<?php

namespace Database\Seeders;

use App\Models\HelpArticle;
use Illuminate\Database\Seeder;

class HelpPoliciesSeeder extends Seeder
{
    public function run(): void
    {
        $titles = [
            'privacy' => ['en' => 'Privacy', 'bn' => 'গোপনীয়তা'],
            'terms' => ['en' => 'Terms', 'bn' => 'ব্যবহারের শর্তাবলি'],
            'community' => ['en' => 'Community guidelines', 'bn' => 'কমিউনিটি নির্দেশিকা'],
            'payment_refund' => ['en' => 'Payment and refund', 'bn' => 'পেমেন্ট ও রিফান্ড'],
            'copyright' => ['en' => 'Copyright and takedown', 'bn' => 'কপিরাইট ও সরানোর নীতি'],
            'child_safety' => ['en' => 'Age and child safety', 'bn' => 'বয়স ও শিশু নিরাপত্তা'],
            'account_data' => ['en' => 'Account and data', 'bn' => 'অ্যাকাউন্ট ও তথ্য'],
            'permissions' => ['en' => 'App permissions', 'bn' => 'অ্যাপের অনুমতি'],
            'play_data_safety' => ['en' => 'Play Data Safety', 'bn' => 'প্লে ডেটা সেফটি'],
        ];
        foreach (HelpArticle::POLICIES as $code) {
            HelpArticle::query()->firstOrCreate(['kind' => 'policy', 'code' => $code, 'version' => 1], [
                'title' => $titles[$code], 'body' => ['bn' => '', 'en' => ''],
                'requires_consent' => false, 'published_at' => null,
            ]);
        }
    }
}
