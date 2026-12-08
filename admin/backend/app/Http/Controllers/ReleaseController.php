<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Admin\SensitiveAction;
final class ReleaseController {
 private function current(){return DB::table('adda_release_settings')->orderByDesc('id')->first();}
 public function status(Request $r){$d=$r->validate(['build'=>'required|integer|min:1|max:2147483647','locale'=>'sometimes|in:bn,en']);$v=$this->current();$active=$v && $v->enabled && $v->distribution_confirmed;return response()->json(['status'=>!$active?'none':($d['build']<$v->minimum_build?'required':($d['build']<$v->latest_build?'optional':'none')), 'maintenance'=>\App\Health\RuntimeMaintenance::enabled(),'version'=>$active?$v->version:null,'notes'=>$active?($d['locale']??'bn')==='en'?$v->notes_en:$v->notes_bn:null,'url'=>$active?'https://play.google.com/store/apps/details?id=com.uddarghor.net':null])->header('Cache-Control','no-store');}
 public function editor(Request $r){abort_unless(config('adda.admin_enabled') && $r->user()?->enabled && $r->user()?->role==='owner',403);return response()->view('release-settings',['release'=>$this->current()])->header('Cache-Control','no-store');}
 public function save(Request $r){SensitiveAction::verify($r->user(),$r->input('password'));$d=$r->validate(['latest_build'=>'required|integer|min:1|max:2147483647','minimum_build'=>'required|integer|min:1|lte:latest_build','version'=>'required|string|max:40','notes_bn'=>'required|string|max:4000','notes_en'=>'required|string|max:4000','distribution_confirmed'=>'required|boolean','enabled'=>'required|boolean']);abort_if($d['enabled']&&!$d['distribution_confirmed'],422);DB::table('adda_release_settings')->insert($d+['admin_id'=>$r->user()->id,'created_at'=>now(),'updated_at'=>now()]);return redirect('/owner/releases');}
}
