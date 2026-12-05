<?php
declare(strict_types=1);
namespace App\Config;
final class FeaturePolicy {
    public const FEATURES=['guest','registration','login','membership','payment','booking','group_chat','direct_chat','library','music','personal_space','adda','notifications'];
    // This is an additional deny gate, not a replacement for resource authorization.
    public static function allows(string $feature,array $serverFlags,bool $eligible,?bool $userOverride,bool $maintenance): bool {
        if (in_array($feature,['support','legal','owner_recovery'],true)) return $eligible;
        return in_array($feature,self::FEATURES,true) && !$maintenance && ($serverFlags[$feature]??false)===true && $eligible && $userOverride!==false;
    }
    public static function validate(array $config): bool {
        if (count($config)!==count(self::FEATURES)) return false;
        foreach(self::FEATURES as $key) if (!array_key_exists($key,$config)||!is_bool($config[$key])) return false;
        return true;
    }
}
