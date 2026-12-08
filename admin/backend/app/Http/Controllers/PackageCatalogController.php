<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
final class PackageCatalogController {
 public function index(Request $r) {
  abort_unless(config('adda.membership_enabled'),403);
  $r->validate(['page'=>'sometimes|integer|min:1|max:10000']);
  $page=DB::table('adda_package_versions')->where('published',true)->orderBy('price_minor')->orderBy('id')->paginate(20,['id','title_bn','title_en','price_minor','duration_days','total_bookings','monthly_limit','card_style']);
  return response()->json(array_merge($page->toArray(),['checkout_enabled'=>(bool)config('adda.membership_checkout_enabled')]))->header('Cache-Control','no-store');
 }
}
