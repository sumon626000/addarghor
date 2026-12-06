<?php
namespace App\Http\Controllers;
use App\Admin\SensitiveAction;
use App\Models\AdminAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
final class OwnerPackageController {
 private function owner(Request $r): void {$u=$r->user();abort_unless(config('adda.admin_enabled') && $u instanceof AdminAccount && AdminAccount::whereKey($u->id)->where('enabled',true)->where('role','owner')->exists(),403);}
 private function audit(Request $r,string $action,array $before,array $after,string $reason): void {DB::table('admin_action_log')->insert(['admin_id'=>$r->user()->id,'member_id'=>0,'action'=>$action,'reason'=>$reason,'before'=>json_encode($before,JSON_THROW_ON_ERROR),'after'=>json_encode($after,JSON_THROW_ON_ERROR),'created_at'=>now()]);}
 public function index(Request $r){$this->owner($r);return view('owner-packages',['packages'=>DB::table('adda_package_versions')->orderByDesc('id')->paginate(20)]);}
 public function create(Request $r){$this->owner($r);$d=$r->validate(['title_bn'=>'required|string|max:255','title_en'=>'required|string|max:255','price_minor'=>'required|integer|min:0|max:100000000','duration_days'=>'required|integer|min:1|max:3660','total_bookings'=>'required|integer|min:1|max:1000','monthly_limit'=>'required|integer|min:1|lte:total_bookings','reason'=>'required|string|max:500','password'=>'required|string|max:1024']);SensitiveAction::verify($r->user(),$d['password']);DB::transaction(function()use($r,$d){$data=\Illuminate\Support\Arr::except($d,['reason','password']);$data['published']=false;$data['created_at']=$data['updated_at']=now();$id=DB::table('adda_package_versions')->insertGetId($data);$this->audit($r,'package.create',[],['id'=>$id]+$data,$d['reason']);});return back()->with('status','admin.status_draft_package');}
 public function publication(Request $r,int $id){$this->owner($r);$d=$r->validate(['published'=>'required|boolean','confirm_id'=>'required|integer','reason'=>'required|string|max:500','password'=>'required|string|max:1024']);abort_unless((int)$d['confirm_id']===$id,422);SensitiveAction::verify($r->user(),$d['password']);DB::transaction(function()use($r,$d,$id){$old=DB::table('adda_package_versions')->where('id',$id)->lockForUpdate()->first();abort_unless($old,404);$change=['published'=>(bool)$d['published'],'updated_at'=>now()];DB::table('adda_package_versions')->where('id',$id)->update($change);$this->audit($r,'package.publication',(array)$old,array_replace((array)$old,$change),$d['reason']);});return back()->with('status','admin.status_package_updated');}
}
