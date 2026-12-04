<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\AppRelease;
use App\Services\PublicConfiguration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AppReleaseController
{
    public function latest(Request $request): JsonResponse
    {
        $data = $request->validate(['channel' => 'required|in:direct,play', 'code' => 'required|integer|between:1,2147483647',
            'install' => 'required|uuid']);
        $channel = $data['channel'];
        $hash = hash_hmac('sha256', $channel.':'.strtolower($data['install']), config('app.key'));
        DB::table('app_install_versions')->upsert([['install_hash' => $hash, 'channel' => $channel,
            'version_code' => $data['code'], 'seen_at' => now()]], ['install_hash'], ['version_code', 'seen_at']);
        $bucket = (int) (hexdec(substr($hash, 0, 7)) % 100);
        $release = AppRelease::query()->where('channel', $channel)->where('published_at', '<=', now())
            ->where('rollout', '>', $bucket)->where('version_code', '>', $data['code'])->orderByDesc('version_code')->first();
        if ($release === null || ! $this->enabled()) {
            return ApiResponse::success(['update' => null], headers: ['Cache-Control' => 'no-store']);
        }
        $file = null;
        if ($channel === 'direct') {
            abort_unless($release->apk_path !== null && $release->sha256 !== null, 503);
            $ticket = Str::random(56);
            Cache::put('release:'.hash('sha256', $ticket), $release->id, now()->addMinutes(20));
            $file = '/api/v1/updates/files/'.$release->id.'?ticket='.$ticket;
        }

        return ApiResponse::success(['update' => ['code' => $release->version_code, 'name' => $release->version_name,
            'required' => $data['code'] < $release->minimum_code, 'notes' => $release->notes, 'file' => $file, 'sha256' => $release->sha256]],
            headers: ['Cache-Control' => 'no-store']);
    }

    public function file(Request $request, int $id): BinaryFileResponse
    {
        abort_unless($this->enabled() && ($request->isSecure() || app()->isLocal()), 404);
        $ticket = (string) $request->query('ticket');
        abort_unless(preg_match('/\A[A-Za-z0-9]{56}\z/', $ticket), 404);
        abort_unless(Cache::get('release:'.hash('sha256', $ticket)) === $id, 404);
        $release = AppRelease::query()->where('channel', 'direct')->where('published_at', '<=', now())->where('rollout', '>', 0)->findOrFail($id);
        $path = $release->apk_path;
        abort_unless(is_string($path) && str_starts_with($path, 'updates/direct/') && Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => 'application/vnd.android.package-archive', 'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function enabled(): bool
    {
        return (bool) (app(PublicConfiguration::class)->formData()['automation']['updates'] ?? false);
    }
}
