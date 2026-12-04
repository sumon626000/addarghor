<?php

namespace App\Console\Commands;

use App\Models\CommunityContent;
use App\Models\FullProduct;
use App\Models\MusicTrack;
use App\Services\FullFeatures;
use App\Services\MemberNotices;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class FullPromotions extends Command
{
    protected $signature = 'full:promotions';

    protected $description = 'Queue at most one opted-in FULL promotion per Dhaka calendar day';

    public function handle(FullFeatures $features, MemberNotices $notices): int
    {
        if (! $features->enabled('promo_notifications')) {
            return self::SUCCESS;
        }
        $now = now('Asia/Dhaka');
        $quote = CommunityContent::query()->visibleTo(null)->where('kind', 'quote')->whereNull('target_user_id')
            ->where('publish_at', '>=', $now->copy()->startOfDay()->utc())->latest('publish_at')->first();
        $book = $features->enabled('paid_books_store') ? FullProduct::query()->where('type', 'book')
            ->where('published', true)->where('created_at', '>=', now()->subDay())->latest('id')->first() : null;
        $song = MusicTrack::query()->playable()->where('published_at', '>=', now()->subDay())->latest('published_at')->first();
        $members = DB::table('users')->join('member_notice_settings as prefs', 'prefs.user_id', '=', 'users.id')
            ->where('prefs.promos', true)->where('users.account_status', 'active')->whereNotNull('users.consented_at')
            ->select(['users.id', 'users.dob'])->lazyById(250, 'users.id', 'id');
        foreach ($members as $member) {
            $birthday = $member->dob !== null && Carbon::parse($member->dob)->format('m-d') === $now->format('m-d');
            $offer = $features->enabled('paid_books_store') ? DB::table('full_wishlist')->join('full_products as product', 'product.id', '=', 'full_wishlist.product_id')
                ->where('full_wishlist.user_id', $member->id)->where('product.published', true)->whereNotNull('product.offer_minor')
                ->whereBetween('product.offer_start', [now()->subDay(), now()])->where('product.offer_end', '>', now())->value('product.id') : null;
            $unfinished = DB::table('library_reading')->join('library_editions as edition', 'edition.id', '=', 'library_reading.edition_id')
                ->where('library_reading.user_id', $member->id)->whereColumn('library_reading.page', '<', 'edition.page_count')
                ->whereBetween('library_reading.updated_at', [now()->subDays(8), now()->subDays(7)])->value('edition.book_id');
            [$kind, $reference] = match (true) {
                $birthday => ['full_birthday', null],
                $offer !== null => ['full_offer', (int) $offer],
                $book !== null => ['full_new_book', $book->id],
                $song !== null => ['full_new_song', $song->id],
                $unfinished !== null => ['full_reading', (int) $unfinished],
                $quote !== null => ['full_quote', $quote->id],
                default => [null, null],
            };
            if ($kind !== null) {
                $notices->record($member->id, $kind, 'full-promo:'.$now->toDateString(), $reference);
            }
        }

        return self::SUCCESS;
    }
}
