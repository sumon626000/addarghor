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
        $books = DB::table('library_purchases as purchases')
            ->join('library_books as books', 'books.id', '=', 'purchases.book_id')
            ->where('purchases.user_id', $request->attributes->get('adda_user_id'))
            ->orderBy('books.title')->orderBy('books.id')
            ->paginate(30, ['books.id', 'books.title', 'books.format', 'books.page_count']);

        return response()->json($books)->header('Cache-Control', 'no-store');
    }
}
