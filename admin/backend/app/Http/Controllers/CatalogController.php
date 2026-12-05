<?php
namespace App\Http\Controllers;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
final class CatalogController {
 public function index(Request $r){
  if(!config('adda.library_enabled'))return response()->json(['code'=>'feature_disabled'],403);
  $q=$r->validate(['q'=>'sometimes|string|max:100'])['q']??'';
  return response()->json(DB::table('library_books')->where('published',true)->where('license_until','>',time())->when($q!=='',fn($b)=>$b->where('title','like','%'.$q.'%'))->orderBy('title')->orderBy('id')->paginate(30,['id','title','format','page_count','price_minor']));
 }
}
