<?php
declare(strict_types=1);
namespace App\Payments;
final class PaymentPolicy {
 // Verification result MUST originate from authenticated server-to-provider lookup, never webhook/client input.
 public static function reconcile(array $order,array $verified): string {
  foreach (['order_id','provider','invoice_id','currency','amount_minor'] as $key) {
   if (!isset($order[$key],$verified[$key]) || $order[$key]!==$verified[$key]) return 'mismatch';
  }
  if (!is_int($order['amount_minor']) || $order['amount_minor']<=0 || $order['currency']!=='BDT') return 'mismatch';
  foreach (['order_id','provider','invoice_id'] as $key) if (!is_string($order[$key]) || trim($order[$key])==='') return 'mismatch';
  if (($verified['status']??null)!=='verified_paid') return 'reconcile_pending';
  return match($order['state']??null) {'paid'=>'already_paid','pending','unknown'=>'apply_once',default=>'manual_review'};
 }
 public static function checkoutAllowed(bool $classificationApproved,bool $channelApproved,bool $enabled): bool {return $classificationApproved && $channelApproved && $enabled;}
 // Pure arithmetic only; persistence must lock account and enforce unique operation ID.
 public static function adjustedBalance(int $current,int $delta): int {
  if ($current<0 || $delta===0 || ($delta>0 && $current>PHP_INT_MAX-$delta) || ($delta<0 && $delta < -$current)) throw new \DomainException('invalid_adjustment');
  return $current+$delta;
 }
}
