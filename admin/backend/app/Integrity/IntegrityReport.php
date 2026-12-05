<?php
namespace App\Integrity;
use Illuminate\Support\Facades\DB;
final class IntegrityReport {
 public static function counts(): array {
  $checks = [
   'orphan_book_orders' => 'SELECT COUNT(*) AS n FROM library_orders o LEFT JOIN adda_users u ON u.id=o.user_id WHERE u.id IS NULL',
   'orphan_book_purchases' => 'SELECT COUNT(*) AS n FROM library_purchases p LEFT JOIN adda_users u ON u.id=p.user_id WHERE u.id IS NULL',
   'orphan_book_progress' => 'SELECT COUNT(*) AS n FROM library_progress p LEFT JOIN adda_users u ON u.id=p.user_id WHERE u.id IS NULL',
   'orphan_bookmarks' => 'SELECT COUNT(*) AS n FROM library_bookmarks p LEFT JOIN adda_users u ON u.id=p.user_id WHERE u.id IS NULL',
   'purchase_mismatch' => "SELECT COUNT(*) AS n FROM library_purchases p LEFT JOIN library_orders o ON o.id=p.order_id WHERE o.id IS NULL OR o.user_id<>p.user_id OR o.book_id<>p.book_id OR o.state<>'paid'",
   'paid_without_purchase' => "SELECT COUNT(*) AS n FROM library_orders o LEFT JOIN library_purchases p ON p.order_id=o.id WHERE o.state='paid' AND p.order_id IS NULL",
   'booking_owner_mismatch' => 'SELECT COUNT(*) AS n FROM adda_bookings b JOIN adda_entitlements e ON e.id=b.entitlement_id WHERE b.user_id<>e.user_id',
   'negative_entitlement_price' => 'SELECT COUNT(*) AS n FROM adda_entitlements WHERE price_minor<0',
   'progress_out_of_range' => 'SELECT COUNT(*) AS n FROM library_progress p JOIN library_books b ON b.id=p.book_id WHERE p.position<0 OR p.position>=b.page_count',
   'bookmark_out_of_range' => 'SELECT COUNT(*) AS n FROM library_bookmarks p JOIN library_books b ON b.id=p.book_id WHERE p.position<0 OR p.position>=b.page_count',
  ];
  $result=[]; foreach($checks as $key=>$sql) $result[$key]=(int)DB::selectOne($sql)->n; return $result;
 }
}
