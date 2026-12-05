<?php
declare(strict_types=1);
namespace App\Moderation;
final class ModerationPolicy {
    // All permissions and scope must be resolved from trusted server records.
    public static function transition(string $from,string $to,bool $authorized,bool $assigned,string $reason): bool {
        return $authorized && $assigned && trim($reason)!=='' && in_array($to, match($from){'submitted'=>['reviewing'],'reviewing'=>['resolved','dismissed'],default=>[]},true);
    }
    public static function sanction(string $role,string $action,bool $authorized,bool $scope,bool $reauth,string $reason): bool {
        if (!$authorized || !$scope || trim($reason)==='') return false;
        if (!in_array($role,['moderator','administrator','owner'],true)) return false;
        return in_array($action,['warn','mute24h','remove_reported'],true) || ($reauth && in_array($role,['administrator','owner'],true) && in_array($action,['suspend','ban','unban'],true));
    }
    public static function muted(int $now,int $until): bool { return $until>$now; }
    public static function evidenceAccess(bool $authorized,bool $assigned,string $requested,string $reported): bool {
        return $authorized && $assigned && $reported!=='' && $requested===$reported;
    }
}
