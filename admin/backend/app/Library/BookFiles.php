<?php

namespace App\Library;

final class BookFiles
{
    public static function path(object $book, string $kind): string
    {
        $format = LibraryPolicy::readerMode($book->format) ? $book->format : 'pdf';
        [$field, $filename, $fallback] = match ($kind) {
            'content' => ['content_path', "book.$format", "library-content/{$book->id}.$format"],
            'preview' => ['preview_path', "preview.$format", "library-samples/{$book->id}.$format"],
            'cover' => ['cover_path', 'cover.jpg', "library-covers/{$book->id}.jpg"],
        };
        $path = $book->{$field} ?? '';
        return preg_match('~\Alibrary-editions/[a-f0-9-]{36}/'.preg_quote($filename, '~').'\z~', $path)
            ? $path : $fallback;
    }
}
