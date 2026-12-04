<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\HelpArticle;
use App\Models\MusicPlaylist;
use App\Models\MusicTrack;
use App\Models\User;
use App\Services\DiscussionAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MusicController
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        app(DiscussionAccess::class)->member($user);
        $filter = $request->validate(['q' => ['sometimes', 'string', 'max:100'], 'category' => ['sometimes', 'string', 'max:80']]);
        $query = MusicTrack::query()->playable()->when(isset($filter['category']), fn ($q) => $q->where('category', $filter['category']));
        if (! empty($filter['q'])) {
            $term = '%'.strtr(mb_strtolower($filter['q']), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->whereRaw("(lower(cast(title as text)) like ? escape '!' or lower(artist) like ? escape '!')", [$term, $term]);
        }
        $favorites = DB::table('music_favorites')->where('user_id', $user->id)->select('track_id');
        if ($request->boolean('favorites')) {
            $query->whereIn('id', clone $favorites);
        }
        $page = $query->orderByDesc('published_at')->orderByDesc('id')->paginate(24);

        return ApiResponse::success(['items' => $page->items(), 'favorite_ids' => (clone $favorites)->whereIn('track_id', $page->getCollection()->pluck('id'))->pluck('track_id'),
            'categories' => MusicTrack::query()->playable()->distinct()->orderBy('category')->pluck('category'),
            'next_page' => $page->hasMorePages() ? $page->currentPage() + 1 : null], headers: ['Cache-Control' => 'no-store']);
    }

    public function favorite(Request $request, int $id): JsonResponse
    {
        app(DiscussionAccess::class)->member($request->user());
        $value = $request->validate(['favorite' => ['required', 'boolean']])['favorite'];
        $key = ['user_id' => $request->user()->id, 'track_id' => $id];
        if ($value) {
            MusicTrack::query()->playable()->findOrFail($id);
            DB::table('music_favorites')->insertOrIgnore($key);
        } else {
            DB::table('music_favorites')->where($key)->delete();
        }

        return ApiResponse::success(['favorite' => (bool) $value]);
    }

    public function playlists(Request $request): JsonResponse
    {
        app(DiscussionAccess::class)->member($request->user());
        $rows = $this->visible($request->user()->id)->orderBy('name')->paginate(25);

        return ApiResponse::success(['items' => $rows->items(), 'next_page' => $rows->hasMorePages() ? $rows->currentPage() + 1 : null]);
    }

    public function playlist(Request $request, int $id): JsonResponse
    {
        app(DiscussionAccess::class)->member($request->user());
        $playlist = $this->visible($request->user()->id)->findOrFail($id);

        return ApiResponse::success(['playlist' => $playlist, 'items' => $playlist->tracks()->playable()->get()]);
    }

    public function savePlaylist(Request $request, ?int $id = null): JsonResponse
    {
        $member = $request->user();
        app(DiscussionAccess::class)->member($member);
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'tracks' => ['present', 'array', 'max:100'],
            'tracks.*' => ['integer', 'distinct', 'min:1']]);
        abort_if(MusicTrack::query()->playable()->whereIn('id', $data['tracks'])->count() !== count($data['tracks']), 422);
        $playlist = DB::transaction(function () use ($member, $id, $data): MusicPlaylist {
            User::query()->whereKey($member->id)->lockForUpdate()->firstOrFail();
            $mine = MusicPlaylist::query()->where('user_id', $member->id);
            if ($id === null) {
                abort_if($mine->count() >= 25, 409);
                $playlist = MusicPlaylist::query()->create(['user_id' => $member->id, 'name' => $data['name']]);
            } else {
                $playlist = $mine->lockForUpdate()->findOrFail($id);
                $playlist->update(['name' => $data['name']]);
            }
            $playlist->replaceTracks($data['tracks']);

            return $playlist;
        }, 3);

        return ApiResponse::success($playlist);
    }

    public function deletePlaylist(Request $request, int $id): JsonResponse
    {
        app(DiscussionAccess::class)->member($request->user());
        abort_unless(MusicPlaylist::query()->where('user_id', $request->user()->id)->whereKey($id)->delete(), 404);

        return ApiResponse::success(['deleted' => true]);
    }

    public function ticket(Request $request, int $id): JsonResponse
    {
        app(DiscussionAccess::class)->member($request->user());
        $track = MusicTrack::query()->playable()->findOrFail($id);
        $ticket = Str::random(56);
        $expiry = now()->addHours(2);
        if ($track->rights_end_at !== null) {
            $expiry = $expiry->min($track->rights_end_at);
        }
        Cache::put('music:'.hash('sha256', $ticket), ['track' => $id, 'session' => $request->attributes->get('member_session')->id], $expiry);

        return ApiResponse::success(['ticket' => $ticket], headers: ['Cache-Control' => 'no-store']);
    }

    public function stream(Request $request, int $id): BinaryFileResponse
    {
        $token = (string) $request->query('ticket');
        abort_unless(preg_match('/\A[A-Za-z0-9]{56}\z/', $token), 404);
        $grant = Cache::get('music:'.hash('sha256', $token));
        abort_unless(is_array($grant) && $grant['track'] === $id, 404);
        $member = DB::table('member_sessions')->where('id', $grant['session'])->where('refresh_expires_at', '>', now())->value('user_id');
        abort_if($member === null, 404);
        abort_if(HelpArticle::needsConsent((int) $member), 403);
        app(DiscussionAccess::class)->member(User::query()->findOrFail($member));
        $track = MusicTrack::query()->playable()->findOrFail($id);
        abort_unless(str_starts_with($track->audio_path, 'music/tracks/') && Storage::disk('local')->exists($track->audio_path), 404);

        return response()->file(Storage::disk('local')->path($track->audio_path), [
            'Content-Type' => 'audio/mpeg', 'Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer',
        ]);
    }

    private function visible(int $member): Builder
    {
        return MusicPlaylist::query()->where(fn ($q) => $q->where('user_id', $member)
            ->orWhere(fn ($public) => $public->whereNull('user_id')->where('published', true)));
    }
}
