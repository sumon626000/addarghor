<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
final class WebsiteFollowupController {
 public function contact(Request $r){return view('contact',['lang'=>$r->query('lang')==='en'?'en':'bn','requestId'=>(string)Str::uuid()]);}
 public function submit(Request $r){$d=$r->validate(['request_id'=>'required|uuid','email'=>'required|email|max:254','message'=>'required|string|max:4000']);DB::table('adda_contact_requests')->insertOrIgnore($d+['state'=>'open','created_at'=>now(),'updated_at'=>now()]);return back()->with('submitted',true);}
 public function sitemap(){ $urls=[url('/'),url('/events'),url('/faq'),url('/contact')];foreach(DB::table('adda_pages')->whereIn('state',['published','scheduled'])->where('publish_at','<=',time())->pluck('slug') as $slug)$urls[]=url('/pages/'.$slug);$xml='<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';foreach($urls as $u)$xml.='<url><loc>'.htmlspecialchars($u,ENT_XML1|ENT_QUOTES,'UTF-8').'</loc></url>';return response($xml.'</urlset>',200,['Content-Type'=>'application/xml']);}
 public function deletion(Request $r){$r->validate(['confirm'=>'required|accepted']);$id=$r->attributes->get('adda_user_id');DB::table('adda_deletion_requests')->insertOrIgnore(['user_id'=>$id,'state'=>'pending','created_at'=>now(),'updated_at'=>now()]);return response()->json(['state'=>DB::table('adda_deletion_requests')->where('user_id',$id)->value('state')],202);}
 public function heartbeat(Request $r){DB::table('adda_presence')->upsert([['user_id'=>$r->attributes->get('adda_user_id'),'seen_at'=>time()]],['user_id'],['seen_at']);return response()->noContent();}
 public function inbox(Request $r){abort_unless(config('adda.admin_enabled',false)&&$r->user()?->enabled&&$r->user()?->role==='owner',403);return response()->view('website-inbox',['contacts'=>DB::table('adda_contact_requests')->latest('id')->paginate(20),'deletions'=>DB::table('adda_deletion_requests')->latest('id')->limit(100)->get()])->header('Cache-Control','no-store');}
}
