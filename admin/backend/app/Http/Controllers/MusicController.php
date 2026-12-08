<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use App\Demo\DemoMusic;
final class MusicController {
 private function user(Request $r): int {
  abort_unless(config('adda.music_enabled',false) && !config('adda.adda_mode',false),403);
  $id=(int)$r->attributes->get('adda_user_id');
  abort_unless(DB::table('adda_users')->where('id',$id)->where('account_state','active')->where('verified',true)->exists(),403);
  abort_if(\App\Mode\ModeState::active($id)!==null,403);
  abort_unless(DB::table('adda_entitlements')->where('user_id',$id)->where('cancelled',false)->where('starts_at','<=',time())->where('ends_at','>',time())->exists(),403);
  return $id;
 }
 private function tracks(){return DB::table('music_tracks')->where('music_tracks.published',true)->where('music_tracks.license_until','>',time())->when(!DemoMusic::enabled(), fn ($query) => $query->where('music_tracks.object_key', 'not like', 'demo/%'));}
 public function index(Request $r){$this->user($r);return response()->json($this->tracks()->orderBy('title')->paginate(50,['id','title','artist']));}
 public function grant(Request $r, int $track)
 {
  $id = $this->user($r);
  $row = $this->tracks()->where('id', $track)->first();
  abort_unless($row, 404);
  $end = DB::table('adda_entitlements')->where('user_id', $id)->where('cancelled', false)
   ->where('starts_at', '<=', time())->where('ends_at', '>', time())->max('ends_at');
  $expires = min(time() + 120, (int) $end, (int) $row->license_until);
  abort_if($expires <= time(), 403);
  $deadline = now()->setTimestamp($expires);
  if (DemoMusic::path($row->object_key) !== null) {
   abort_unless(DemoMusic::enabled(), 404);
   $url = URL::temporarySignedRoute('demo.music.stream', $deadline, ['track' => $track]);
  } else {
   $url = Storage::disk('music_private')->temporaryUrl($row->object_key, $deadline);
  }
  return response()->json(['url' => $url, 'expires_at' => $expires])->header('Cache-Control', 'no-store');
 }

 public function demoStream(int $track)
 {
  abort_unless(DemoMusic::enabled() && config('adda.music_enabled') && !config('adda.adda_mode'), 404);
  $row = $this->tracks()->where('id', $track)->first();
  $path = $row ? DemoMusic::path($row->object_key) : null;
  abort_unless($path && is_file($path), 404);
  return response()->file($path, ['Content-Type' => 'audio/wav', 'Cache-Control' => 'private, no-store']);
 }
 public function playlists(Request $r){$id=$this->user($r);$rows=DB::table('music_playlists')->where(fn($q)=>$q->where('user_id',$id)->orWhere(fn($q)=>$q->whereNull('user_id')->where('published',true)))->get();foreach($rows as $row){$row->tracks=$this->tracks()->join('music_playlist_items','music_tracks.id','=','music_playlist_items.track_id')->where('playlist_id',$row->id)->orderBy('position')->get(['music_tracks.id','title','artist']);}return response()->json($rows);}
 public function save(Request $r,?int $playlist=null){$id=$this->user($r);$d=$r->validate(['name'=>'required|string|max:100','tracks'=>'present|array|max:200','tracks.*'=>'integer|distinct']);return DB::transaction(function()use($id,$d,$playlist){if($playlist!==null){abort_unless(DB::table('music_playlists')->where('id',$playlist)->where('user_id',$id)->lockForUpdate()->first(),404);DB::table('music_playlists')->where('id',$playlist)->update(['name'=>$d['name'],'updated_at'=>now()]);}else{$playlist=DB::table('music_playlists')->insertGetId(['user_id'=>$id,'name'=>$d['name'],'created_at'=>now(),'updated_at'=>now()]);}abort_unless($this->tracks()->whereIn('id',$d['tracks'])->count()===count($d['tracks']),422);DB::table('music_playlist_items')->where('playlist_id',$playlist)->delete();foreach($d['tracks'] as $i=>$track)DB::table('music_playlist_items')->insert(['playlist_id'=>$playlist,'track_id'=>$track,'position'=>$i]);return response()->json(['id'=>$playlist]);});}
 public function delete(Request $r,int $playlist){$id=$this->user($r);abort_unless(DB::table('music_playlists')->where('id',$playlist)->where('user_id',$id)->delete(),404);return response()->noContent();}
}
