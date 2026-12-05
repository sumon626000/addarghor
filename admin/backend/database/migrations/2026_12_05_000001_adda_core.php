<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
  foreach(['identity','library','community'] as $name) {
   $sql=file_get_contents(database_path('sprint/'.$name.'.sql'));
   if ($sql === false) {
    throw new RuntimeException("Cannot read the $name schema.");
   }
   // These schema files use standalone SQL line comments.
   $sql = preg_replace('/^[ \t]*--[ \t][^\r\n]*/m', '', $sql);
   foreach (explode(';', $sql) as $statement) {
    if (trim($statement) !== '') DB::unprepared($statement);
   }
  }
 }
 public function down(): void {
  foreach(['adda_bookings','adda_events','adda_entitlements','adda_home_cards','library_bookmarks','library_progress','library_purchases','library_orders','library_books','adda_sessions','adda_users'] as $table) DB::statement('DROP TABLE IF EXISTS '.$table);
 }
};
