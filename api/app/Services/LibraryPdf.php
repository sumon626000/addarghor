<?php

namespace App\Services;

use App\Models\LibraryEdition;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class LibraryPdf
{
    public function pages(string $path): int
    {
        try {
            $work = new Process(['pdfinfo', $path], env: ['LC_ALL' => 'C'], timeout: 10);
            $work->mustRun();
        } catch (ProcessFailedException) {
            throw ValidationException::withMessages(['data.pdf' => __('library.invalid_pdf')]);
        }
        if (! preg_match('/^Pages:\s*(\d+)\s*$/m', $work->getOutput(), $matches) || (int) $matches[1] < 1 || (int) $matches[1] > 600) {
            throw ValidationException::withMessages(['data.pdf' => __('library.invalid_pdf')]);
        }

        return (int) $matches[1];
    }

    public function render(LibraryEdition $edition, int $page): string
    {
        $disk = Storage::disk('local');
        $target = 'library/rendered/'.$edition->id.'/'.hash('sha256', $edition->path).'/'.$page.'.jpg';
        if ($disk->exists($target)) {
            return $disk->path($target);
        }

        return Cache::lock('pdf-render:'.$edition->id.':'.$page, 30)->block(12, function () use ($edition, $page, $disk, $target): string {
            if ($disk->exists($target)) {
                return $disk->path($target);
            }
            $source = $disk->path($edition->path);
            abort_unless(is_file($source), 404);
            $destination = $disk->path($target);
            File::ensureDirectoryExists(dirname($destination));
            $temporary = dirname($destination).'/'.Str::uuid();
            try {
                (new Process(['pdftoppm', '-f', (string) $page, '-l', (string) $page,
                    '-scale-to', '1600', '-singlefile', '-jpeg', $source, $temporary], timeout: 10))->mustRun();
                abort_unless(is_file($temporary.'.jpg') && filesize($temporary.'.jpg') > 0, 503);
                abort_unless(rename($temporary.'.jpg', $destination), 503);

                return $destination;
            } finally {
                File::delete($temporary.'.jpg');
            }
        });
    }
}
