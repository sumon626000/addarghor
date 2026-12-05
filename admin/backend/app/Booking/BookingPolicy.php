<?php
declare(strict_types=1);
namespace App\Booking;
final class BookingPolicy {
 // Caller must hold event and entitlement locks; this policy alone is not atomic.
 public static function reserve(bool $authorized,bool $eligible,string $eventState,int $capacity,int $occupied,bool $existing): string {
  if(!$authorized)return 'forbidden'; if($existing)return 'existing_booking';
  if($eventState!=='published')return 'event_unavailable'; if(!$eligible)return 'ineligible';
  if($capacity<0||$occupied<0||$occupied>$capacity)throw new \DomainException('invalid_capacity');
  return $occupied===$capacity?'sold_out':'reserve_under_lock';
 }
 public static function checkIn(bool $scannerAuthorized,string $event,string $ticketEvent,string $state,int $expires,int $now,bool $used): string {
  if(!$scannerAuthorized)return 'forbidden'; if($event===''||$event!==$ticketEvent)return 'wrong_event';
  if($used||$state==='checked_in')return 'already_used'; if($state!=='confirmed')return 'invalid_ticket';
  return $now >= $expires?'expired':'check_in_under_lock';
 }
 public static function token(): string {return bin2hex(random_bytes(32));}
 public static function tokenHash(string $token): string {if(!preg_match('/\A[a-f0-9]{64}\z/',$token))throw new \InvalidArgumentException('invalid_token');return hash('sha256',$token);}
 public static function expiredHold(string $state,int $expires,int $now): bool {return $state==='hold'&&$now >= $expires;}
}
