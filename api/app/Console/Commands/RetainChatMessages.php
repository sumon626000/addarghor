<?php

namespace App\Console\Commands;

use App\Services\PublicConfiguration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RetainChatMessages extends Command
{
    protected $signature = 'chat:retain';

    protected $description = 'Remove old chat messages according to the retention setting';

    public function handle(PublicConfiguration $configuration): int
    {
        $months = max(1, min(36, (int) ($configuration->formData()['chat_rules']['retention_months'] ?? 12)));
        $cutoff = now()->subMonthsNoOverflow($months);
        foreach (['private_messages', 'discussion_messages'] as $table) {
            $rows = DB::table($table)->where('created_at', '<', $cutoff)->select('id');
            $rows->chunkById(300, function ($page) use ($table, $cutoff): void {
                $ids = $page->pluck('id');
                DB::transaction(function () use ($table, $cutoff, $ids): void {
                    if ($table === 'discussion_messages') {
                        DB::table('discussion_groups')->whereIn('pinned_message_id', $ids)->update(['pinned_message_id' => null]);
                    }
                    DB::table($table)->whereIn('id', $ids)->where('created_at', '<', $cutoff)->delete();
                }, 3);
            });
        }

        return self::SUCCESS;
    }
}
