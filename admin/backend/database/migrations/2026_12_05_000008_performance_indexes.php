<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 private array $indexes=['adda_home_cards'=>['published','starts_at','sort_order'],'adda_events'=>['state','starts_at'],'adda_bookings'=>['event_id','state'],'adda_entitlements'=>['user_id','cancelled','ends_at'],'library_books'=>['published','title'],'adda_sessions'=>['user_id','revoked'],'adda_tickets'=>['user_id','id']];
 public function up():void {foreach($this->indexes as $table=>$columns) Schema::table($table,fn(Blueprint $t)=>$t->index($columns,'perf_'.$table));}
 public function down(): void {
  foreach ($this->indexes as $table => $columns) {
   $performanceIndex = 'perf_'.$table;
   if (!Schema::hasIndex($table, $performanceIndex)) continue;

   // InnoDB can replace an implicit foreign-key index with this composite index.
   if (in_array($table, ['adda_bookings', 'adda_entitlements', 'adda_sessions'], true)) {
    $column = $columns[0];
    $alternate = collect(Schema::getIndexes($table))->contains(
     fn (array $index) => $index['name'] !== $performanceIndex
      && $index['columns'][0] === $column,
    );
    if (!$alternate) {
     DB::statement("ALTER TABLE `$table` ADD INDEX `{$table}_{$column}_index` (`$column`), DROP INDEX `$performanceIndex`");
     continue;
    }
   }

   Schema::table($table, fn (Blueprint $t) => $t->dropIndex($performanceIndex));
  }
 }
};
