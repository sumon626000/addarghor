<?php

namespace App\Console\Commands;

use App\Services\OperationsAnalytics;
use App\Services\OperationsBackup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class RunOperations extends Command
{
    protected $signature = 'ops:run {kind : backup, verify, cleanup, weekly, monthly or queued}';

    protected $description = 'Run a controlled maintenance operation and record its outcome';

    public function handle(): int
    {
        $lock = Cache::lock('operations:runner', 1400);
        if (! $lock->get()) {
            return self::SUCCESS;
        }
        try {
            $kind = $this->argument('kind');
            DB::table('operations_runs')->where('status', 'running')->where('created_at', '<', now()->subHour())
                ->update(['status' => 'failed', 'summary' => '{"reason":"interrupted"}']);
            if ($kind === 'queued') {
                $row = DB::table('operations_runs')->where('status', 'queued')->orderBy('id')->first();
                if ($row === null) {
                    return self::SUCCESS;
                }
                $kind = $row->kind;
                $id = $row->id;
                DB::table('operations_runs')->where('id', $id)->update(['status' => 'running']);
            } else {
                if (! in_array($kind, ['backup', 'verify', 'cleanup', 'weekly', 'monthly'], true)) {
                    return self::INVALID;
                }
                $id = DB::table('operations_runs')->insertGetId(['kind' => $kind, 'status' => 'running', 'created_at' => now()]);
            }
            try {
                $backup = app(OperationsBackup::class);
                $summary = match ($kind) {
                    'backup' => $backup->create(),
                    'verify' => $backup->verify($this->lastBackup()),
                    'cleanup' => $this->cleanup(),
                    'weekly', 'monthly' => $this->report($kind === 'weekly' ? 7 : 30),
                    default => throw new RuntimeException('Unknown operation.'),
                };
                DB::table('operations_runs')->where('id', $id)->update(['status' => 'complete', 'summary' => json_encode($summary, JSON_THROW_ON_ERROR)]);

                return self::SUCCESS;
            } catch (Throwable $error) {
                DB::table('operations_runs')->where('id', $id)->update(['status' => 'failed',
                    'summary' => json_encode(['reason' => 'operation_failed'], JSON_THROW_ON_ERROR)]);
                $this->error('Operation '.$id.' failed.');
                $email = config('operations.report_email');
                if (in_array($kind, ['backup', 'verify'], true) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    try {
                        Mail::raw('Database operation '.$id.' failed. Review the Operations panel.', fn ($mail) => $mail->to($email)->subject('Addar Ghor database operation failed'));
                    } catch (Throwable) {
                        $this->error('The failure notice could not be sent.');
                    }
                }

                return self::FAILURE;
            }
        } finally {
            $lock->release();
        }
    }

    private function lastBackup(): string
    {
        $result = DB::table('operations_runs')->where('kind', 'backup')->where('status', 'complete')->latest('id')->value('summary');

        return (string) (json_decode($result ?? '{}', true)['file'] ?? '');
    }

    private function cleanup(): array
    {
        return [
            'otp' => DB::table('otp_codes')->where('expires_at', '<', now()->subDay())->delete(),
            'email_otp' => DB::table('email_challenges')->where('expires_at', '<', now()->subDay())->delete(),
            'sessions' => DB::table('member_sessions')->where('refresh_expires_at', '<', now())->delete(),
            'activity' => DB::table('member_activity_days')->where('day', '<', now('Asia/Dhaka')->subDays(100)->toDateString())->delete(),
            'versions' => DB::table('app_install_versions')->where('seen_at', '<', now()->subDays(100))->delete(),
        ];
    }

    private function report(int $days): array
    {
        $data = app(OperationsAnalytics::class)->summary($days);
        $email = config('operations.report_email');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('A validated reports recipient is required.');
        }
        $content = collect($data['metrics'])->map(fn ($value, $label) => $label.': '.($value ?? 'suppressed'))->implode("\n");
        Mail::raw($content, fn ($mail) => $mail->to($email)->subject('Addar Ghor '.$days.'-day operations report'));

        return ['days' => $days, 'sent' => true];
    }
}
