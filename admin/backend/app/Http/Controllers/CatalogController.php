<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Library\BookFiles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class CatalogController
{
    public function index(Request $request)
    {
        if (!config('adda.library_enabled')) {
            return response()->json(['code' => 'feature_disabled'], 403);
        }

        $filters = $request->validate([
            'q' => ['sometimes', 'string', 'max:100'],
            'id' => ['sometimes', 'integer', 'min:1'],
            'category' => ['sometimes', 'string', 'max:40'],
            'locale' => ['sometimes', 'in:bn,en'],
        ]);
        $bangla = ($filters['locale'] ?? 'en') === 'bn';
        $books = DB::table('library_books')->where('published', true)->where('license_until', '>', time());
        if (isset($filters['id'])) $books->where('id', $filters['id']);
        if ($query = trim($filters['q'] ?? '')) {
            $books->where(fn ($builder) => $builder->where('title', 'like', "%$query%")
                ->orWhere('title_bn', 'like', "%$query%")->orWhere('author', 'like', "%$query%"));
        }
        if (isset($filters['category'])) {
            $books->where('category', $filters['category']);
        }
        $rows = $books->orderByDesc('featured')->orderBy('title')->orderBy('id')
            ->paginate(30, [
                'id', 'title', 'format', 'page_count', 'price_minor', 'title_bn',
                'author', 'category', 'description_en', 'description_bn', 'cover_path',
                'preview_path', 'content_path', 'featured', 'language',
            ])->withQueryString()->through(function ($book) use ($bangla) {
                $book->title = $bangla ? ($book->title_bn ?: $book->title) : $book->title;
                $book->description = $bangla ? $book->description_bn : $book->description_en;
                $base = "/api/books/{$book->id}";
                $disk = Storage::disk('local');
                $book->cover_url = $this->publicAsset($book->cover_path)
                    ?? ($disk->exists(BookFiles::path($book, 'cover')) ? "$base/cover" : null);
                $readableFormat = in_array($book->format, ['pdf', 'epub'], true);
                $book->preview_url = $this->publicAsset($book->preview_path)
                    ?? ($readableFormat && $disk->exists(BookFiles::path($book, 'preview')) ? "$base/preview" : null);
                $book->free_read = $readableFormat && (int) $book->price_minor === 0
                    && $disk->exists(BookFiles::path($book, 'content'));
                unset($book->title_bn, $book->description_en, $book->description_bn, $book->cover_path, $book->preview_path, $book->content_path);
                $book->featured = (bool) $book->featured;
                return $book;
            });

        return response()->json($rows);
    }

    public function licensedAsset(int $book, string $kind)
    {
        abort_unless(config('adda.library_enabled'), 404);
        $row = DB::table('library_books')->where('id', $book)->where('published', true)
            ->where('license_until', '>', time())->first(['id', 'format', 'cover_path', 'preview_path']);
        abort_unless($row, 404);
        $cover = $kind === 'cover';
        abort_unless($cover || in_array($row->format, ['pdf', 'epub'], true), 404);
        $path = BookFiles::path($row, $kind);
        $storage = Storage::disk('local');
        abort_unless($storage->exists($path), 404);
        abort_if($storage->size($path) > ($cover ? 2 : 25) * 1024 * 1024, 413);

        return $storage->response($path, basename($path), [
            'Content-Type' => $cover ? 'image/jpeg' : ($row->format === 'pdf' ? 'application/pdf' : 'application/epub+zip'),
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function demoAsset(string $kind, string $file)
    {
        abort_unless(config('demo.enabled') && app()->environment('local', 'testing', 'staging'), 404);
        $path = storage_path("app/demo-library/$kind/$file");
        abort_unless(is_file($path), 404);
        $file = response()->file($path, ['X-Content-Type-Options' => 'nosniff']);
        if ($kind === 'samples') $file->setAutoEtag();
        return $file;
    }

    private function publicAsset(?string $path): ?string
    {
        if ($path === null || !preg_match('~\Ademo-library/(?:covers/[0-9]+\.png|samples/[0-9]+\.(?:pdf|epub))\z~', $path)
            || !config('demo.enabled') || !app()->environment('local', 'testing', 'staging')) {
            return null;
        }

        return '/api/'.$path;
    }
}
