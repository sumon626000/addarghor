<?php
declare(strict_types=1);
namespace App\Library;
use PDO;
use App\Payments\PaymentPolicy;
/** Internal service only: authenticated identity and verified provider data must come from trusted adapters. */
final class LibraryRepository {
 public function __construct(private PDO $db) { $db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION); }
 private function query(string $sql,array $args): \PDOStatement { $s=$this->db->prepare($sql); $s->execute($args); return $s; }
 private function atomic(callable $fn): mixed { $this->db->beginTransaction(); try {$r=$fn();$this->db->commit();return $r;} catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;} }
 public function settle(string $orderId,array $verified): string {
  return $this->atomic(function()use($orderId,$verified){
   $o=$this->query('SELECT * FROM library_orders WHERE id=? FOR UPDATE',[$orderId])->fetch(PDO::FETCH_ASSOC);
   if(!$o)throw new \DomainException('order_not_found');
   $o['order_id']=$o['id'];$o['amount_minor']=(int)$o['amount_minor'];
   $decision=PaymentPolicy::reconcile($o,$verified);
   if(in_array($decision,['mismatch','manual_review'],true)){
    $this->query("INSERT INTO adda_payment_reviews(order_id,reason,state,created_at,updated_at) VALUES(?,?,'open',CURRENT_TIMESTAMP,CURRENT_TIMESTAMP) ON DUPLICATE KEY UPDATE state='open',updated_at=CURRENT_TIMESTAMP",[$orderId,$decision]);
   }
   if($decision!=='apply_once')return $decision;
   $this->query('INSERT INTO library_purchases(user_id,book_id,order_id) VALUES(?,?,?)',[$o['user_id'],$o['book_id'],$orderId]);
   $this->query("UPDATE library_orders SET state='paid' WHERE id=?",[$orderId]);return 'paid';
  });
 }
 private function assertReadable(int $user,int $book,int $position,bool $activeSession,bool $enabled,bool $paidApproved,int $now): void {
  $b=$this->query('SELECT * FROM library_books WHERE id=? FOR UPDATE',[$book])->fetch(PDO::FETCH_ASSOC);
  if(!$b||$position<0||$position>=(int)$b['page_count']||!LibraryPolicy::readerMode($b['format']))throw new \DomainException('invalid_position');
  $paid=(int)$b['price_minor']>0;
  $p=$this->query('SELECT order_id FROM library_purchases WHERE user_id=? AND book_id=?',[$user,$book])->fetchColumn();
  if(!LibraryPolicy::read((bool)$b['published'],(int)$b['license_until']>$now,$activeSession,$enabled,$paid?'paid':'free',false,(bool)$p,$paidApproved))throw new \DomainException('read_denied');
 }
 public function savePosition(int $user,int $book,int $position,bool $session,bool $enabled,bool $approved,int $now): void {
  $this->atomic(function()use($user,$book,$position,$session,$enabled,$approved,$now){$this->assertReadable($user,$book,$position,$session,$enabled,$approved,$now);$this->query('INSERT INTO library_progress(user_id,book_id,position,updated_at) VALUES(?,?,?,CURRENT_TIMESTAMP) ON DUPLICATE KEY UPDATE position=?,updated_at=CURRENT_TIMESTAMP',[$user,$book,$position,$position]);});
 }
 public function bookmark(int $user,int $book,int $position,bool $add,bool $session,bool $enabled,bool $approved,int $now): void {
  $this->atomic(function()use($user,$book,$position,$add,$session,$enabled,$approved,$now){$this->assertReadable($user,$book,$position,$session,$enabled,$approved,$now);if($add)$this->query('INSERT INTO library_bookmarks(user_id,book_id,position) VALUES(?,?,?) ON DUPLICATE KEY UPDATE position=position',[$user,$book,$position]);else $this->query('DELETE FROM library_bookmarks WHERE user_id=? AND book_id=? AND position=?',[$user,$book,$position]);});
 }
}
