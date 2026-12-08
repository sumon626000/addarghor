<?php

namespace App\Http\Controllers;

use App\Admin\SensitiveAction;
use App\Library\BookFiles;
use App\Library\LibraryPolicy;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

final class OwnerLibraryController
{
    public function index(Request $request)
    {
        $this->owner($request);
        $books = DB::table('library_books')->orderBy('title')->orderBy('id')->paginate(25);
        return response()->view('owner-library', compact('books'))->header('Cache-Control', 'no-store');
    }

    public function editor(Request $request, ?int $id = null)
    {
        $this->owner($request);
        $book = $id === null ? null : DB::table('library_books')->where('id', $id)->first();
        abort_if($id !== null && !$book, 404);
        return response()->view('owner-library', compact('book'))->header('Cache-Control', 'no-store');
    }

    public function save(Request $request, ?int $id = null)
    {
        $this->owner($request);
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'title_bn' => 'nullable|string|max:255',
            'author' => 'nullable|string|max:120',
            'language' => 'required|in:bn,en,other',
            'category' => 'nullable|string|max:40',
            'description_bn' => 'nullable|string|max:5000',
            'description_en' => 'nullable|string|max:5000',
            'format' => 'required|in:pdf,epub',
            'page_count' => 'required|integer|min:1|max:10000',
            'price_minor' => 'required|integer|min:0|max:100000000',
            'license_reference' => 'required|string|max:255',
            'license_until' => 'required|date_format:Y-m-d',
            'operation' => 'required|in:draft,publish,unpublish',
            'cover' => 'nullable|image|mimes:jpeg|max:2048|dimensions:max_width=2000,max_height=3000',
            'preview' => 'nullable|file|max:25600',
            'content' => 'nullable|file|max:25600',
            'reason' => 'required|string|max:500',
            'password' => 'required|string|max:1024',
            'distribution' => 'sometimes|accepted',
        ]);
        SensitiveAction::verify($request->user(), $data['password']);

        $rightsUntil = Carbon::createFromFormat('!Y-m-d', $data['license_until'], 'Asia/Dhaka')->addDay()->timestamp;
        $published = $data['operation'] === 'publish';
        if ($published && !LibraryPolicy::publish($data['format'], $data['license_reference'],
            $request->boolean('distribution'), time(), $rightsUntil)) {
            throw ValidationException::withMessages(['license_until' => __('library.publish_rights')]);
        }
        $format = $data['format'];
        $disk = Storage::disk('local');
        $directory = 'library-editions/'.Str::uuid();
        try {
            $uploads = [];
            foreach (['content' => "book.$format", 'preview' => "preview.$format", 'cover' => 'cover.jpg'] as $field => $name) {
                if ($file = $request->file($field)) {
                    if ($field !== 'cover') {
                        $this->validateBook($file, $format, $field);
                    }
                    $stored = $disk->putFileAs($directory, $file, $name);
                    abort_unless($stored, 503);
                    $uploads[$field.'_path'] = $stored;
                }
            }
            [$bookId, $superseded] = DB::transaction(function () use ($request, $id, $data, $rightsUntil, $published, $uploads, $disk) {
                $before = $id === null ? null : DB::table('library_books')->where('id', $id)->lockForUpdate()->first();
                abort_if($id !== null && !$before, 404);
                if ($before && $before->format !== $data['format']) {
                    throw ValidationException::withMessages(['format' => __('library.new_edition')]);
                }
                $bookId = $id ?? random_int(1000000000000, 9999999999999);
                $change = $uploads + $request->only(['title', 'title_bn', 'author', 'language', 'category',
                    'description_bn', 'description_en', 'format', 'page_count', 'price_minor', 'license_reference'])
                    + ['license_until' => $rightsUntil, 'published' => $published];
                $row = (object) array_replace((array) $before, $change, ['id' => $bookId]);
                if ($published && !$disk->exists(BookFiles::path($row, 'content'))) {
                    throw ValidationException::withMessages(['content' => __('library.content_required')]);
                }
                if ($before) {
                    DB::table('library_books')->where('id', $bookId)->update($change);
                } else {
                    DB::table('library_books')->insert(['id' => $bookId] + $change);
                }
                if ($published && !($before->published ?? false)) {
                    \App\Notifications\InboxAlerts::book($bookId);
                }
                DB::table('admin_action_log')->insert([
                    'admin_id' => $request->user()->id, 'member_id' => 0,
                    'action' => 'library.'.$data['operation'], 'reason' => $data['reason'],
                    'before' => json_encode(['book' => $bookId, 'published' => (bool) ($before->published ?? false)], JSON_THROW_ON_ERROR),
                    'after' => json_encode(['book' => $bookId, 'published' => $published, 'assets' => array_keys($uploads)], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
                $oldPaths = [];
                foreach ($uploads as $field => $_) {
                    $old = $before->{$field} ?? null;
                    if ($old && str_starts_with($old, 'library-editions/')) {
                        $oldPaths[] = $old;
                    }
                }
                return [$bookId, $oldPaths];
            }, 3);
        } catch (\Throwable $failure) {
            if ($uploads ?? []) {
                try {
                    $disk->deleteDirectory($directory);
                } catch (\Throwable $cleanupFailure) {
                    report($cleanupFailure);
                }
            }
            throw $failure;
        }
        foreach ($superseded as $path) {
            try {
                $disk->delete($path);
            } catch (\Throwable $failure) {
                report($failure);
            }
        }
        return redirect()->route('owner.library.edit', $bookId)->with('status', __('library.saved'));
    }

    private function validateBook(UploadedFile $file, string $format, string $field): void
    {
        $path = $file->getRealPath();
        $valid = $format === 'pdf' && file_get_contents($path, false, null, 0, 5) === '%PDF-';
        if ($format === 'epub') {
            abort_unless(class_exists(ZipArchive::class), 503);
            $archive = new ZipArchive();
            if ($archive->open($path, ZipArchive::RDONLY) === true) {
                try {
                    $valid = $archive->getFromName('mimetype', 64) === 'application/epub+zip'
                        && $archive->locateName('META-INF/container.xml') !== false && $archive->numFiles <= 4096;
                    $expanded = 0;
                    for ($i = 0; $valid && $i < $archive->numFiles; $i++) {
                        $expanded += $archive->statIndex($i)['size'] ?? 0;
                        $valid = $expanded <= 80 * 1024 * 1024;
                    }
                } finally {
                    $archive->close();
                }
            }
        }
        if (!$valid) {
            throw ValidationException::withMessages([$field => __('library.invalid_file')]);
        }
    }

    private function owner(Request $request): void
    {
        abort_unless(config('adda.admin_enabled') && $request->user()?->enabled &&
            $request->user()?->role === 'owner', 403);
    }
}
