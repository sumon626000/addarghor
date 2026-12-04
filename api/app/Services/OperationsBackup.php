<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

class OperationsBackup
{
    public function create(): array
    {
        $key = $this->key();
        $connection = config('database.connections.pgsql');
        if (config('database.default') !== 'pgsql' || ! empty($connection['url'])) {
            throw new RuntimeException('Set explicit PostgreSQL connection fields.');
        }
        $name = 'pg-'.now()->format('YmdHis').'-'.Str::lower(Str::random(10)).'.sealed';
        $root = $this->root();
        $work = $this->work();
        try {
            $this->execute('pg_dump', ['--format=custom', '--no-owner', '--no-acl', '--file='.$work.'/data.dump',
                '--dbname='.$connection['database']], [
                    'PGHOST' => $connection['host'], 'PGPORT' => (string) $connection['port'],
                    'PGUSER' => $connection['username'], 'PGPASSWORD' => $connection['password'], 'PGSSLMODE' => $connection['sslmode'] ?? 'prefer',
                ]);
            app(BackupCipher::class)->run($work.'/data.dump', $work.'/data.sealed', $key, true);
            if (! rename($work.'/data.sealed', $root.'/'.$name)) {
                throw new RuntimeException('Backup publication failed.');
            }

            return ['file' => $name, 'bytes' => filesize($root.'/'.$name)];
        } finally {
            File::deleteDirectory($work);
        }
    }

    public function verify(string $name): array
    {
        if (! preg_match('/\Apg-[0-9]{14}-[a-z0-9]{10}\.sealed\z/', $name) || ! config('operations.restore_host') || ! config('operations.restore_user')) {
            throw new RuntimeException('An isolated restore target must be configured.');
        }
        $root = $this->root();
        $source = $root.'/'.$name;
        if (! is_file($source) || is_link($source)) {
            throw new RuntimeException('Backup unavailable.');
        }
        $env = ['PGHOST' => config('operations.restore_host'), 'PGPORT' => config('operations.restore_port'),
            'PGUSER' => config('operations.restore_user'), 'PGPASSWORD' => config('operations.restore_password')];
        $scratch = 'addar_verify_'.bin2hex(random_bytes(8));
        $work = $this->work();
        $created = false;
        try {
            app(BackupCipher::class)->run($source, $work.'/data.dump', $this->key(), false);
            $this->execute('createdb', [$scratch], $env);
            $created = true;
            $this->execute('pg_restore', ['--exit-on-error', '--no-owner', '--no-acl',
                '--dbname='.$scratch, $work.'/data.dump'], $env);
        } finally {
            File::deleteDirectory($work);
            if ($created) {
                $this->execute('dropdb', [$scratch], $env);
            }
        }

        return ['file' => $name, 'verified' => true];
    }

    private function key(): string
    {
        $key = base64_decode((string) config('operations.backup_key'), true);
        if (! function_exists('sodium_crypto_secretstream_xchacha20poly1305_init_push') || ! is_string($key) || strlen($key) !== 32) {
            throw new RuntimeException('The backup key or encryption runtime is unavailable.');
        }

        return $key;
    }

    private function root(): string
    {
        $directory = rtrim(config('operations.backup_directory'), '/\\');
        File::ensureDirectoryExists($directory, 0700);

        return $directory;
    }

    private function work(): string
    {
        $directory = $this->root().'/work-'.Str::uuid();
        File::ensureDirectoryExists($directory, 0700);

        return $directory;
    }

    private function execute(string $program, array $args, array $env): void
    {
        $process = new Process([config('operations.'.$program), '--no-password', ...$args], env: $env, timeout: 240);
        if ($process->disableOutput()->run() !== 0) {
            throw new RuntimeException('PostgreSQL operation failed.');
        }
    }
}
