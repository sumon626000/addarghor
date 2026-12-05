<?php
declare(strict_types=1);
namespace App\Home;
final class HomePolicy {
 public static function visible(array $cards, string $audience, int $now, string $locale): array {
  if (!in_array($audience,['guest','member'],true)||!in_array($locale,['bn','en'],true)) throw new \InvalidArgumentException('invalid_context');
  $out=[];
  foreach($cards as $c){
   if (($c['published']??false)!==true || !in_array($audience,$c['audiences']??[],true) || !is_int($c['start']??null) || $c['start']>$now || (isset($c['end'])&&(!is_int($c['end'])||$c['end']<=$now))) continue;
   if (!is_string($c['id']??null)||!is_int($c['order']??null)||!is_string($c['title'][$locale]??null)||trim($c['title'][$locale])==='') continue;
   $out[]=['id'=>$c['id'],'order'=>$c['order'],'title'=>$c['title'][$locale]];
  }
  usort($out,fn($a,$b)=>($a['order']<=>$b['order'])?:strcmp($a['id'],$b['id'])); return $out;
 }
 public static function youtubeLink(string $url): bool {
  if(filter_var($url,FILTER_VALIDATE_URL)===false)return false;
  $p=parse_url($url); return ($p['scheme']??'')==='https' && in_array(strtolower($p['host']??''),['youtube.com','www.youtube.com','youtu.be'],true) && !isset($p['user'],$p['pass']) && !isset($p['user']) && !isset($p['pass']) && !isset($p['port']);
 }
 public static function remainingSeats(int $capacity,int $occupied): int {if($capacity<0||$occupied<0||$occupied>$capacity)throw new \DomainException('invalid_capacity');return $capacity-$occupied;}
}
