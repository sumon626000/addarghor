<?php

namespace App\Console\Commands;

use App\Services\DemoMembers;
use Illuminate\Console\Command;

class SeedDemoData extends Command
{
    protected $signature = 'demo:seed';

    protected $description = 'Seed Addar Ghor demo members into a local database';

    public function handle(DemoMembers $members): int
    {
        if (! $members->available()) {
            $this->error('Demo seeding is available only in local or testing environments.');

            return self::FAILURE;
        }

        $this->info('Demo members created: '.$members->seed());

        return self::SUCCESS;
    }
}
