<?php
namespace App\Demo;
use Illuminate\Support\Facades\DB;
final class DemoFixtures {
 public static function seed(): void {
  if (!app()->environment('local','testing','staging') || !config('demo.enabled') || !str_ends_with((string)config('database.connections.mysql.database'),'_demo')) throw new \RuntimeException('Dedicated nonproduction demo database required');
  DB::transaction(function(){
   $now=time();
   foreach(['active','expired','registered','banned'] as $i=>$state){
    $uid='demo-fixture-'.($i+1); $phone='+9990000000'.($i+1);
    $existing=DB::table('adda_users')->where('phone',$phone)->first();
    if($existing && $existing->firebase_uid!==$uid) throw new \RuntimeException('Fixture identity collision');
    DB::table('adda_users')->updateOrInsert(['firebase_uid'=>$uid],['phone'=>$phone,'account_state'=>$state,'verified'=>false]);
    $id=DB::table('adda_users')->where('firebase_uid',$uid)->value('id');
    DB::table('adda_notifications')->updateOrInsert(['user_id'=>$id,'dedup_key'=>'demo-welcome'],['title_bn'=>'ডেমো বার্তা','title_en'=>'Demo message','body_bn'=>'পরীক্ষামূলক তথ্য','body_en'=>'Synthetic fixture only','available_at'=>now(),'read_at'=>null]);
   }
   DB::table('adda_home_cards')->updateOrInsert(['id'=>'demo-welcome'],['title_bn'=>'ডেমো আড্ডা','title_en'=>'Demo gathering','audience'=>'both','published'=>true,'starts_at'=>$now-60,'ends_at'=>null,'sort_order'=>0]);
   DB::table('adda_events')->updateOrInsert(
    ['id'=>900000001],
    ['title_bn'=>'ডেমো পাঠচক্র','title_en'=>'Demo reading circle','starts_at'=>$now+86400,'capacity'=>20,'state'=>'published'],
   );
   DB::table('library_books')->updateOrInsert(
    ['id'=>900000001],
    ['title'=>'Adda reading guide (demo catalog entry)','format'=>'pdf','page_count'=>1,'price_minor'=>0,'published'=>true,'license_until'=>$now+86400*30],
   );
   DB::table('adda_package_versions')->updateOrInsert(
    ['id'=>900000001],
    ['title_bn'=>'ডেমো মাসিক সদস্যপদ','title_en'=>'Demo monthly membership','price_minor'=>50000,'duration_days'=>30,'total_bookings'=>4,'monthly_limit'=>4,'published'=>true,'created_at'=>now(),'updated_at'=>now()],
   );
   DB::table('adda_faq')->updateOrInsert(
    ['id'=>900000001],
    ['question_bn'=>'অতিথি হিসেবে কী দেখতে পারি?','question_en'=>'What can I see as a guest?','answer_bn'=>'হোম, অনুষ্ঠান, বইয়ের তালিকা ও সদস্যপদ দেখতে পারবেন।','answer_en'=>'You can browse the home page, events, the book catalog and membership plans.','published'=>true,'sort_order'=>0],
   );
  });
 }
}
