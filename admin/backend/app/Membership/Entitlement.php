<?php
declare(strict_types=1);
namespace App\Membership;
final readonly class Entitlement {
 public function __construct(public string $orderId, public string $packageVersion, public int $priceMinor, public int $totalBookings, public int $monthlyLimit, public int $startsAt, public int $endsAt) {
  if ($orderId==='' || $packageVersion==='' || $priceMinor<0 || $totalBookings<1 || $monthlyLimit<1 || $monthlyLimit>$totalBookings || $endsAt<=$startsAt) throw new \InvalidArgumentException('invalid_snapshot');
 }
 public function active(int $serverTime,bool $cancelled): bool {return !$cancelled && $serverTime >= $this->startsAt && $serverTime < $this->endsAt;}
 public function canBook(int $serverTime,bool $cancelled,int $totalUsed,int $monthUsed): bool {return $this->active($serverTime,$cancelled) && $totalUsed>=0 && $monthUsed>=0 && $monthUsed<=$totalUsed && $totalUsed<$this->totalBookings && $monthUsed<$this->monthlyLimit;}
 public static function monthKey(int $timestamp): string {return (new \DateTimeImmutable('@'.$timestamp))->setTimezone(new \DateTimeZone('Asia/Dhaka'))->format('Y-m');}
}
