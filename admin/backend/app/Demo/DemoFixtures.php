<?php
namespace App\Demo;
use Illuminate\Support\Facades\DB;
final class DemoFixtures {
 public static function seed(): void {
  if (!app()->environment('local','testing','staging') || !config('demo.enabled') || config('database.default') !== 'mysql' || !str_ends_with(DB::connection()->getDatabaseName(), '_demo')) throw new \RuntimeException('Dedicated nonproduction demo database required');
  DB::transaction(function(){
   $now=time();
   foreach(['active','expired','registered','banned'] as $i=>$state){
    $uid='demo-fixture-'.($i+1); $phone='+9990000000'.($i+1);
    $existing=DB::table('adda_users')->where('phone',$phone)->first();
    if($existing && $existing->firebase_uid!==$uid) throw new \RuntimeException('Fixture identity collision');
    DB::table('adda_users')->updateOrInsert(['firebase_uid'=>$uid],['phone'=>$phone,'account_state'=>$state,'verified'=>false]);
    $id=DB::table('adda_users')->where('firebase_uid',$uid)->value('id');
    $notices = [
     ['নতুন পাঠচক্র','New reading circle','আগামী আড্ডার সময়সূচি দেখুন।','See the schedule for the next gathering.'],
     ['বিশেষ বইয়ের সংগ্রহ','Featured collection','বইয়ের তাক থেকে নতুন নমুনা পড়ুন।','Open a reading sample from the bookshelf.'],
     ['নতুন অনুষ্ঠান','New event','বারান্দায় কবিতার আড্ডা তালিকায় এসেছে।','Poetry on the veranda is on the schedule.'],
     ['বই বদলের দিন','Book swap day','আপনার পছন্দের একটি বই সঙ্গে আনুন।','Bring a book you enjoyed.'],
     ['সদস্যপদ প্যাকেজ','Membership plans','মেয়াদ ও বুকিং সীমা তুলনা করুন।','Compare each plan’s duration and booking limits.'],
    ];
    foreach ($notices as $index => [$titleBn, $titleEn, $bodyBn, $bodyEn]) {
     DB::table('adda_notifications')->updateOrInsert(
      ['user_id' => $id, 'dedup_key' => 'demo-notice-'.$index],
      ['title_bn' => $titleBn, 'title_en' => $titleEn, 'body_bn' => $bodyBn, 'body_en' => $bodyEn,
       'available_at' => now(), 'read_at' => $index < 2 ? now() : null],
     );
    }
   }
   $homeCards = [
    ['featured', 'সপ্তাহের বিশেষ পাঠ', 'Featured reading for the week'],
    ['gathering', 'আসন্ন আড্ডার সময়সূচি', 'Upcoming gatherings'],
    ['question', 'আজকের প্রশ্ন: কোন বইটি বন্ধুকে দেবেন?', 'Question of the day: Which book would you lend a friend?'],
   ];
   foreach ($homeCards as $index => [$key, $bn, $en]) {
    DB::table('adda_home_cards')->updateOrInsert(['id' => 'demo-'.$key], [
     'title_bn' => $bn, 'title_en' => $en, 'audience' => 'both',
     'published' => true, 'starts_at' => $now - 60, 'ends_at' => null, 'sort_order' => $index + 1,
    ]);
   }
   $member = DB::table('adda_users')->where('firebase_uid', 'demo-fixture-1')->value('id');
   $subjects = ['বইয়ের নমুনা খোলার সাহায্য', 'Membership duration question', 'আড্ডার সময় পরিবর্তন'];
   foreach ($subjects as $index => $subject) {
    $request = sprintf('92000000-0000-4000-8000-%012d', $index + 1);
    DB::table('adda_tickets')->updateOrInsert(['user_id' => $member, 'request_id' => $request], [
     'subject' => $subject, 'state' => 'open', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $ticket = DB::table('adda_tickets')->where('user_id', $member)->where('request_id', $request)->value('id');
    DB::table('adda_ticket_messages')->updateOrInsert(['ticket_id' => $ticket, 'request_id' => $request], [
     'actor' => 'member', 'body' => $subject, 'created_at' => now(), 'updated_at' => now(),
    ]);
   }
   DB::table('adda_home_cards')->updateOrInsert(['id'=>'demo-welcome'],['title_bn'=>'ডেমো আড্ডা','title_en'=>'Demo gathering','audience'=>'both','published'=>true,'starts_at'=>$now-60,'ends_at'=>null,'sort_order'=>0]);
   $community = json_decode(file_get_contents(database_path('fixtures/demo-community.json')), true, flags: JSON_THROW_ON_ERROR);
   foreach ($community['events'] as $index => [$bn, $en]) {
    DB::table('adda_events')->updateOrInsert(['id' => 900000001 + $index], [
     'title_bn' => $bn, 'title_en' => $en, 'starts_at' => $now + ($index + 1) * 86400,
     'capacity' => 16 + $index * 3, 'state' => 'published',
    ]);
   }
   $books = json_decode(file_get_contents(database_path('fixtures/demo-books.json')), true, flags: JSON_THROW_ON_ERROR);
   foreach ($books as $book) {
    DB::table('library_books')->updateOrInsert(['id' => $book['id']], [
     'title' => $book['title_en'], 'title_bn' => $book['title_bn'],
     'author' => $book['author'], 'category' => $book['category'],
     'description_en' => $book['description_en'], 'description_bn' => $book['description_bn'],
     'cover_path' => 'demo-library/covers/'.$book['id'].'.png',
     'preview_path' => $book['preview'] ? 'demo-library/samples/'.$book['preview'] : null,
     'featured' => $book['featured'], 'format' => $book['preview'] ? pathinfo($book['preview'], PATHINFO_EXTENSION) : 'pdf',
     'page_count' => 1, 'price_minor' => 0, 'published' => true, 'license_until' => $now + 86400 * 365,
    ]);
   }
   foreach ($community['plans'] as $index => [$bn, $en, $amount, $days, $total, $monthly]) {
    DB::table('adda_package_versions')->updateOrInsert(['id' => 900000001 + $index], [
     'title_bn' => $bn, 'title_en' => $en, 'price_minor' => $amount, 'duration_days' => $days, 'card_style' => \App\Membership\PackageCardStyle::cases()[$index]->value,
     'total_bookings' => $total, 'monthly_limit' => $monthly, 'published' => true,
     'created_at' => now(), 'updated_at' => now(),
    ]);
   }
   foreach ([1 => [900000004, -5, 175, 24, 6], 2 => [900000002, -65, -5, 8, 4]] as $number => [$package, $from, $until, $total, $monthly]) {
    $fixtureMember = DB::table('adda_users')->where('firebase_uid', 'demo-fixture-'.$number)->value('id');
    $order = 'demo-membership-'.$number;
    DB::table('adda_entitlements')->updateOrInsert(['order_id' => $order], [
     'user_id' => $fixtureMember, 'package_version' => (string) $package, 'price_minor' => 0,
     'total_bookings' => $total, 'monthly_limit' => $monthly, 'starts_at' => $now + $from * 86400,
     'ends_at' => $now + $until * 86400, 'cancelled' => false,
    ]);
    if ($number === 1) {
     $entitlement = DB::table('adda_entitlements')->where('order_id', $order)->value('id');
     DB::table('adda_bookings')->updateOrInsert(['user_id' => $fixtureMember, 'event_id' => 900000001], [
      'entitlement_id' => $entitlement, 'month_key' => \App\Membership\Entitlement::monthKey($now),
      'state' => 'confirmed', 'created_at' => $now,
     ]);
    }
   }
   if (config('adda.group_chat_enabled')) {
    $active = DB::table('adda_users')->where('firebase_uid', 'demo-fixture-1')->value('id');
    $groups = [
     ['সন্ধ্যার পাঠচক্র', 'Evening reading circle'], ['চায়ের টেবিল', 'Tea table'],
     ['কবিতার বারান্দা', 'Poetry veranda'], ['নদীর গল্প', 'River stories'],
     ['রবিবারের খাতা', 'Sunday notebook'], ['বই বদল', 'Book swap'],
     ['শোনার আড্ডা', 'Listening circle'], ['ছাদের বাগান', 'Rooftop garden'],
    ];
    foreach ($groups as $index => [$bn, $en]) {
     $group = 920010001 + $index;
     DB::table('adda_chat_groups')->updateOrInsert(['id' => $group], ['name_bn' => $bn, 'name_en' => $en, 'enabled' => true]);
     DB::table('adda_chat_members')->updateOrInsert(['group_id' => $group, 'user_id' => $active]);
     DB::table('adda_chat_messages')->updateOrInsert([
      'group_id' => $group, 'user_id' => $active,
      'client_id' => sprintf('92000000-0000-4000-8000-%012d', $index + 100),
     ], ['body' => 'পরের আড্ডায় '.$bn.' নিয়ে কথা বলি।', 'created_at' => now()]);
    }
   }
   foreach ($community['faq'] as $index => [$bn, $en, $answerBn, $answerEn]) {
    DB::table('adda_faq')->updateOrInsert(['id' => 900000001 + $index], [
     'question_bn' => $bn, 'question_en' => $en, 'answer_bn' => $answerBn, 'answer_en' => $answerEn,
     'published' => true, 'sort_order' => $index,
    ]);
   }
  });
 }
}
