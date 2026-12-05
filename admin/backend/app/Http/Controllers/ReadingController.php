<?php
namespace App\Http\Controllers;
use App\Library\LibraryRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
final class ReadingController {
 public function write(Request $request,int $book,string $action) {
  if(config('adda.library_enabled')!==true) return response()->json(['code'=>'feature_disabled'],403);
  $data=$request->validate(['position'=>'required|integer|min:0|max:2147483647','add'=>'sometimes|boolean']);
  if($action==='bookmark'&&!array_key_exists('add',$data)) return response()->json(['code'=>'invalid_input'],422);
  $repo=new LibraryRepository(DB::connection()->getPdo());
  $args=[(int)$request->attributes->get('adda_user_id'),$book,(int)$data['position']];
  $tail=[true,true,config('adda.paid_books_approved')===true,time()];
  try { if($action==='progress') $repo->savePosition(...array_merge($args,$tail)); else $repo->bookmark(...array_merge($args,[(bool)$data['add']],$tail)); }
  catch(\DomainException $e){return response()->json(['code'=>'reading_denied'],403);}
  return response()->json(['saved'=>true]);
 }
}
