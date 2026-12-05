<?php
namespace App\Health;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
final class HealthSnapshot {
 public static function collect(): array {
  $start=hrtime(true); $db='unavailable'; $ms=null;
  try { DB::select('SELECT 1'); $db='reachable'; $ms=round((hrtime(true)-$start)/1e6,2); } catch(\Throwable $e) {}
  $heartbeat=null; try {$heartbeat=Cache::get('adda.health.cron');}catch(\Throwable $e){}
  $free=@disk_free_space(storage_path()); $total=@disk_total_space(storage_path());
  return ['checked_at'=>gmdate('c'),'database'=>$db,'database_probe_ms'=>$ms,'cron'=>is_int($heartbeat)?(time()-$heartbeat>180?'stale':'recent'):'unknown','cron_last_seen'=>is_int($heartbeat)?gmdate('c',$heartbeat):null,'storage_free_bytes'=>$free===false?null:$free,'storage_total_bytes'=>$total===false?null:$total,'firebase'=>'unknown','r2'=>'unknown','payment'=>'unknown','backup'=>'unknown','external_ssl'=>'unknown','native_crashes'=>'unknown'];
 }
}
