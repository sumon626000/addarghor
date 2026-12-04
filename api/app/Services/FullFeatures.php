<?php

namespace App\Services;

use App\Models\User;

class FullFeatures
{
    public function enabled(string $flag): bool
    {
        $config = app(PublicConfiguration::class)->snapshot();

        return $config['launch_profile'] === 'FULL' && ($config['flags'][$flag] ?? false) === true;
    }

    public function authorize(User $member, string $flag): void
    {
        abort_unless($this->enabled($flag), 404);
        app(DiscussionAccess::class)->member($member);
    }
}
