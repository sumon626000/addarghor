<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class NavigationContentController
{
    public function page(Request $request, string $slug)
    {
        $locale = $request->query('locale') === 'en' ? 'en' : 'bn';
        $page = DB::table('adda_pages')->where('slug', $slug)
            ->whereIn('state', ['published', 'scheduled'])->where('publish_at', '<=', time())
            ->first(["title_$locale as title", "body_$locale as body"]);
        abort_unless($page, 404);

        return response()->json($page);
    }

    public function purchasedBooks(Request $request)
    {
        $filters = $request->validate([
            'section' => 'sometimes|in:purchased,reading,bookmarks',
            'locale' => 'sometimes|in:bn,en',
            'page' => 'sometimes|integer|min:1|max:10000',
        ]);
        $section = $filters['section'] ?? 'purchased';
        $uid = $request->attributes->get('adda_user_id');
        $books = DB::table('library_books as books')
            ->leftJoin('library_progress as progress', fn ($join) => $join->on('progress.book_id', '=', 'books.id')
                ->where('progress.user_id', $uid));
        if ($section === 'purchased') {
            $books->join('library_purchases as purchases', 'books.id', '=', 'purchases.book_id')
                ->where('purchases.user_id', $uid);
        } else {
            $books->where('books.published', true)->where('books.license_until', '>', time())
                ->where(function ($scope) use ($uid) {
                    $scope->where('books.price_minor', 0);
                    if (config('adda.paid_books_approved')) {
                        $scope->orWhereExists(fn ($q) => $q->selectRaw('1')->from('library_purchases')
                            ->whereColumn('book_id', 'books.id')->where('user_id', $uid));
                    }
                });
            if ($section === 'reading') {
                $books->whereNotNull('progress.position');
            } else {
                $books->whereExists(fn ($q) => $q->selectRaw('1')->from('library_bookmarks')
                    ->whereColumn('book_id', 'books.id')->where('user_id', $uid));
            }
        }
        $page = $books->orderBy('books.title')->orderBy('books.id')
            ->paginate(30, ['books.id', 'books.title', 'books.title_bn', 'books.format', 'books.page_count', 'progress.position'])
            ->withQueryString();
        $bookmarks = $section === 'bookmarks' ? DB::table('library_bookmarks')->where('user_id', $uid)
            ->whereIn('book_id', $page->getCollection()->pluck('id'))->orderBy('position')
            ->get(['book_id', 'position'])->groupBy('book_id') : collect();
        $books = $page->through(function ($row) use ($filters, $bookmarks) {
            if (($filters['locale'] ?? null) === 'bn' && $row->title_bn) {
                $row->title = $row->title_bn;
            }
            unset($row->title_bn);
            $row->bookmarks = $bookmarks->get($row->id, collect())->pluck('position')->values();
            return $row;
        });

        return response()->json($books)->header('Cache-Control', 'no-store');
    }
}
