<?php

namespace App\Services;

use RuntimeException;

class BackupCipher
{
    private const BLOCK = 1024 * 1024;

    public function run(string $from, string $to, string $key, bool $encrypt): void
    {
        $input = fopen($from, 'rb');
        if ($input === false) {
            throw new RuntimeException('Backup input unavailable.');
        }
        $output = fopen($to, 'xb');
        if ($output === false) {
            fclose($input);
            throw new RuntimeException('Backup output unavailable.');
        }
        chmod($to, 0600);
        try {
            if ($encrypt) {
                [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
                $this->write($output, $header);
                do {
                    $plain = fread($input, self::BLOCK);
                    if ($plain === false) {
                        throw new RuntimeException('Backup read failed.');
                    }
                    $done = feof($input);
                    $sealed = sodium_crypto_secretstream_xchacha20poly1305_push($state, $plain, '',
                        $done ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE);
                    $this->write($output, pack('N', strlen($sealed)).$sealed);
                } while (! $done);
            } else {
                $header = $this->read($input, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
                $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $key);
                do {
                    $length = unpack('N', $this->read($input, 4))[1];
                    if ($length < 17 || $length > self::BLOCK + 17) {
                        throw new RuntimeException('Invalid backup block.');
                    }
                    $opened = sodium_crypto_secretstream_xchacha20poly1305_pull($state, $this->read($input, $length));
                    if (! is_array($opened)) {
                        throw new RuntimeException('Backup integrity check failed.');
                    }
                    [$plain, $tag] = $opened;
                    $this->write($output, $plain);
                } while ($tag !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);
                if (fread($input, 1) !== '') {
                    throw new RuntimeException('Unexpected bytes after backup.');
                }
            }
        } finally {
            fclose($input);
            fclose($output);
        }
    }

    private function read($stream, int $length): string
    {
        $bytes = '';
        while (strlen($bytes) < $length) {
            $part = fread($stream, $length - strlen($bytes));
            if ($part === false || $part === '') {
                throw new RuntimeException('Truncated backup.');
            }
            $bytes .= $part;
        }

        return $bytes;
    }

    private function write($stream, string $bytes): void
    {
        while ($bytes !== '') {
            $count = fwrite($stream, $bytes);
            if (! $count) {
                throw new RuntimeException('Backup write failed.');
            }
            $bytes = substr($bytes, $count);
        }
    }
}
