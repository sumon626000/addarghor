<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 private const TABLES=['library_orders','library_purchases','library_progress','library_bookmarks'];
 public function up():void {
  foreach(self::TABLES as $table) {
   if(DB::table($table.' as p')->leftJoin('adda_users as u','u.id','=','p.user_id')->whereNull('u.id')->exists()) throw new RuntimeException('Orphan user references: '.$table.'; repair explicitly before migration');
  }
  foreach(self::TABLES as $table) Schema::table($table,function(Blueprint $t) use($table){$t->foreign('user_id',$table.'_user_fk')->references('id')->on('adda_users')->restrictOnDelete();});
 }
 public function down():void {foreach(array_reverse(self::TABLES) as $table) Schema::table($table,function(Blueprint $t) use($table){$t->dropForeign($table.'_user_fk');});}
};
