<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\LibraryBook;
use App\Models\LibraryEdition;
use App\Services\FullStore;
use App\Services\LibraryPdf;
use App\Services\MemberSessions;
use App\Services\Payments\MembershipEntitlements;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LibraryController
{
    public function index(Request $request): JsonResponse
    {
        $this->allow($request);
        $data = $request->validate(['q' => ['sometimes', 'string', 'max:120'], 'category' => ['sometimes', 'string', 'max:70']]);
        $needle = strtr(mb_strtolower($data['q'] ?? ''), ['!' => '!!', '%' => '!%', '_' => '!_']);
        $query = LibraryBook::query()->published()->when(isset($data['category']), fn (Builder $query) => $query->where('category', $data['category']))
            ->when($needle !== '', fn (Builder $query) => $query->whereRaw("(lower(cast(title as text)) like ? escape '!' or lower(author) like ? escape '!')", ['%'.$needle.'%', '%'.$needle.'%']));
        if ($request->boolean('reading')) {
            $query->whereHas('editions', fn (Builder $query) => $query->where('active', true)
                ->whereIn('id', DB::table('library_reading')->where('user_id', $request->user()->id)->select('edition_id')));
        }
        $rows = $query->orderByDesc('pinned')->orderByDesc('publish_at')->orderByDesc('id')->paginate(24);

        return ApiResponse::success(['items' => $rows->items(), 'next_page' => $rows->hasMorePages() ? $rows->currentPage() + 1 : null,
            'categories' => LibraryBook::query()->published()->distinct()->orderBy('category')->pluck('category')]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $this->allow($request);
        $book = LibraryBook::query()->published()->with(['editions' => fn (HasMany $editions) => $editions->where('active', true)])
            ->findOrFail($id);

        $store = app(FullStore::class);
        $product = $store->book($book->id);

        return ApiResponse::success($book->toArray() + ['store' => $product === null ? null : $product->publicProduct() + [
            'owned' => $store->owned($request->user()->id)->where('full_entitlements.product_id', $product->id)->exists(),
        ]]);
    }

    public function grant(Request $request, int $id): JsonResponse
    {
        $input = $request->validate(['offline' => ['sometimes', 'boolean'], 'sample' => ['sometimes', 'boolean']]);
        $sample = (bool) ($input['sample'] ?? false);
        $edition = $this->edition($request, $id, $sample);
        $user = $request->user();
        $session = $request->attributes->get('member_session');
        $offline = $input['offline'] ?? false;
        abort_if($offline && ($sample || ! $edition->book->offline_allowed), 403);
        $expires = now()->addHours(24);
        if ($offline) {
            $expires = $expires->min(Carbon::parse($session->refresh_expires_at));
            if ($edition->book->members_only && app(FullStore::class)->book($edition->book_id) === null) {
                $entitlement = app(MembershipEntitlements::class)->current($user);
                $end = $entitlement === null ? $user->member_access_until : Carbon::parse($entitlement->ends_at);
                abort_if($end === null || ! $end->isFuture(), 403);
                $expires = $expires->min($end);
            }
        }
        $ticket = Str::random(48);
        $count = $sample ? min($edition->page_count, app(FullStore::class)->book($edition->book_id)?->sample_pages ?? 0) : $edition->page_count;
        abort_if($count < 1, 404);
        Cache::put('library-ticket:'.hash('sha256', $ticket), ['session' => $session->id, 'edition' => $id, 'sample' => $sample],
            now()->addMinutes(5));

        return ApiResponse::success([
            'ticket' => $ticket, 'offline_until' => $offline ? $expires->toISOString() : null,
            'server_time' => now()->toISOString(), 'page_count' => $count, 'watermark' => $user->name,
            'last_page' => $sample ? 1 : (DB::table('library_reading')->where('user_id', $user->id)->where('edition_id', $id)->value('page') ?? 1),
        ], headers: ['Cache-Control' => 'no-store']);
    }

    public function page(Request $request, int $id, int $page, LibraryPdf $pdf): BinaryFileResponse
    {
        $token = (string) $request->header('X-Library-Ticket', '');
        abort_unless(preg_match('/\A[A-Za-z0-9]{48}\z/', $token), 403);
        $binding = Cache::get('library-ticket:'.hash('sha256', $token));
        abort_unless(is_array($binding) && $binding['session'] === $request->attributes->get('member_session')->id && $binding['edition'] === $id, 403);
        $sample = (bool) ($binding['sample'] ?? false);
        $edition = $this->edition($request, $id, $sample);
        $this->assertPage($edition, $page);
        abort_if($sample && $page > (app(FullStore::class)->book($edition->book_id)?->sample_pages ?? 0), 404);

        return response()->file($pdf->render($edition, $page), [
            'Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function progress(Request $request, int $id): JsonResponse
    {
        $edition = $this->edition($request, $id);
        $page = (int) $request->validate(['page' => ['required', 'integer', 'min:1']])['page'];
        $this->assertPage($edition, $page);
        DB::table('library_reading')->upsert([['user_id' => $request->user()->id, 'edition_id' => $id,
            'page' => $page, 'updated_at' => now()]], ['user_id', 'edition_id'], ['page', 'updated_at']);

        return ApiResponse::success(['page' => $page]);
    }

    public function annotations(Request $request, int $id): JsonResponse
    {
        $this->edition($request, $id);

        return ApiResponse::success(['items' => DB::table('library_annotations')->where('user_id', $request->user()->id)
            ->where('edition_id', $id)->orderBy('page')->get(['page', 'bookmarked', 'note'])]);
    }

    public function annotate(Request $request, int $id, int $page): JsonResponse
    {
        $edition = $this->edition($request, $id);
        $this->assertPage($edition, $page);
        $data = $request->validate(['bookmarked' => ['required', 'boolean'], 'note' => ['nullable', 'string', 'max:2000']]);
        $key = ['user_id' => $request->user()->id, 'edition_id' => $id, 'page' => $page];
        if (! $data['bookmarked'] && empty($data['note'])) {
            DB::table('library_annotations')->where($key)->delete();
        } else {
            DB::table('library_annotations')->upsert([$key + ['bookmarked' => $data['bookmarked'], 'note' => $data['note'] ?? null]],
                array_keys($key), ['bookmarked', 'note']);
        }

        return ApiResponse::success(['saved' => true]);
    }

    private function edition(Request $request, int $id, bool $sample = false): LibraryEdition
    {
        $this->allow($request);
        $edition = LibraryEdition::query()->where('active', true)->with('book')
            ->whereHas('book', fn (Builder $query) => $query->published())->findOrFail($id);
        $store = app(FullStore::class);
        $product = $store->book($edition->book_id);
        if ($product !== null) {
            abort_unless($sample ? $product->sample_pages > 0
                : $store->owned($request->user()->id)->where('full_entitlements.product_id', $product->id)->exists(), 403);
        } elseif ($sample) {
            abort(404);
        } elseif ($edition->book->members_only) {
            $user = $request->user();
            abort_unless($user->member_access_until?->isFuture() || app(MembershipEntitlements::class)->current($user) !== null, 403);
        }

        return $edition;
    }

    private function allow(Request $request): void
    {
        $account = app(MemberSessions::class)->account($request->user());
        abort_unless($account['status'] === 'active' && $account['profile_complete'], 403);
    }

    private function assertPage(LibraryEdition $edition, int $page): void
    {
        abort_unless($page >= 1 && $page <= $edition->page_count, 404);
    }
}
