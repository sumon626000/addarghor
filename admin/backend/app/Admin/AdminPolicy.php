<?php
declare(strict_types=1);
namespace App\Admin;
final class AdminPolicy {
    private const ROLES = [
        'owner'=>['users.view','users.edit','users.suspend','users.erase','admins.manage','membership.manage','balance.adjust','finance.reconcile','finance.refund','config.publish','config.secrets','content.manage','events.manage','reports.moderate','support.manage','users.export'],
        'administrator'=>['users.view','users.edit','users.suspend','membership.manage','content.manage','events.manage','reports.moderate','support.manage'],
        'finance'=>['finance.reconcile','balance.adjust'], 'moderator'=>['reports.moderate'], 'content'=>['content.manage'], 'event'=>['events.manage'], 'support'=>['support.manage'],
    ];
    private const SENSITIVE=['users.edit','users.suspend','users.erase','admins.manage','membership.manage','balance.adjust','finance.refund','config.publish','config.secrets','users.export'];
    // All identity, scope, owner count and reauthentication inputs must come from trusted server records.
    public static function allows(string $role,string $action,bool $active,bool $mfa,bool $scope,bool $reauth,string $reason,bool $lastOwner=false): bool {
        if (!$active || !$mfa || !$scope || !in_array($action,self::ROLES[$role]??[],true)) return false;
        if ($lastOwner && in_array($action,['users.edit','users.suspend','users.erase','admins.manage'],true)) return false;
        return !in_array($action,self::SENSITIVE,true) || ($reauth && trim($reason)!=='');
    }
}
