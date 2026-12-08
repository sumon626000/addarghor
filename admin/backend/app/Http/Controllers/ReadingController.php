<?php
namespace App\Http\Controllers;
use App\Library\LibraryRepository;
use App\Library\LibraryPolicy;
use App\Library\BookFiles;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
final class ReadingController {
 public function state(Request $request, int $book)
 {
  $this->readable($request, $book);
  $identity = ['user_id' => $request->attributes->get('adda_user_id'), 'book_id' => $book];
  $position = DB::table('library_progress')->where($identity)->value('position');
  return response()->json([
   'position' => (int) $position,
   'has_progress' => $position !== null,
   'bookmarks' => DB::table('library_bookmarks')->where($identity)->orderBy('position')->pluck('position'),
  ])->header('Cache-Control', 'private, no-store');
 }

 public function content(Request $request, int $book)
 {
  $row = $this->readable($request, $book);
  $storage = Storage::disk('local');
  $path = BookFiles::path($row, 'content');
  abort_unless($storage->exists($path), 404);
  abort_if($storage->size($path) > 25 * 1024 * 1024, 413);

  return $storage->response($path, "book.{$row->format}", [
   'Content-Type' => $row->format === 'pdf' ? 'application/pdf' : 'application/epub+zip',
   'Cache-Control' => 'private, no-store',
   'X-Content-Type-Options' => 'nosniff',
  ]);
 }

 private function readable(Request $request, int $book): object
 {
  $row = DB::table('library_books')->where('id', $book)->first();
  abort_unless($row && LibraryPolicy::readerMode($row->format), 404);
  $paid = (int) $row->price_minor > 0;
  $purchased = $paid && DB::table('library_purchases')
   ->where('book_id', $book)->where('user_id', $request->attributes->get('adda_user_id'))->exists();
  abort_unless(LibraryPolicy::read((bool) $row->published, $row->license_until > time(), true,
   (bool) config('adda.library_enabled'), $paid ? 'paid' : 'free', false, $purchased,
   (bool) config('adda.paid_books_approved')), 403);
  return $row;
 }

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
