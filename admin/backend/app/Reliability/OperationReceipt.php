<?php
declare(strict_types=1);
namespace App\Reliability;
use Illuminate\Support\Facades\DB;
final class OperationReceipt {
 /** Callback must perform only transactional database effects, never external calls. */
 public static function run(int $actor,string $action,string $key,array $payload,callable $effect): array {
  ksort($payload);$hash=hash('sha256',json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
  return DB::transaction(function()use($actor,$action,$key,$hash,$effect){
   $scope=['actor_id'=>$actor,'action'=>$action,'operation_key'=>$key];
   DB::table('adda_operation_receipts')->upsert([$scope+['payload_hash'=>$hash,'created_at'=>now(),'updated_at'=>now()]],['actor_id','action','operation_key'],['operation_key']);
   $q=DB::table('adda_operation_receipts')->where($scope);$row=$q->lockForUpdate()->first();
   abort_unless(hash_equals($row->payload_hash,$hash),409,'IDEMPOTENCY_PAYLOAD_CONFLICT');
   if($row->result!==null)return json_decode($row->result,true,512,JSON_THROW_ON_ERROR);
   $result=$effect();$q->update(['result'=>json_encode($result,JSON_THROW_ON_ERROR),'updated_at'=>now()]);return $result;
  },3);
 }
}
