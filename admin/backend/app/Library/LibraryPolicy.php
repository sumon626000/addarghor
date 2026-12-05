<?php
declare(strict_types=1);
namespace App\Library;
final class LibraryPolicy {
    public static function publish(string $format,string $license,bool $distribution,int $now,int $rightsUntil): bool {
        return in_array($format,['pdf','epub'],true) && trim($license)!=='' && $distribution && $rightsUntil>$now;
    }
    // Paid purchase policy remains disabled until owner and billing approval.
    public static function read(bool $published,bool $licensed,bool $session,bool $enabled,string $access,bool $member,bool $verifiedPurchase,bool $paidPolicyApproved): bool {
        return $published && $licensed && $session && $enabled && match($access){'free'=>true,'member'=>$member,'paid'=>$paidPolicyApproved && $verifiedPurchase,default=>false};
    }
    public static function offline(bool $readAllowed,bool $offlineRights,bool $watermarkRights,bool $integrity,int $now,int $grantUntil,int $rightsUntil,int $entitlementUntil): bool {
        return $readAllowed && $offlineRights && $watermarkRights && $integrity && $now<min($grantUntil,$rightsUntil,$entitlementUntil);
    }
    public static function readerMode(string $format): ?string { return match($format){'pdf'=>'fixed_zoom','epub'=>'reflow',default=>null}; }
}
