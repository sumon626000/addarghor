<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class ProfileAvatarController
{
    public function show(Request $request)
    {
        $member = (int) $request->attributes->get('adda_user_id');
        $path = DB::table('adda_users')->where('id', $member)->value('avatar_path');

        return $this->serve($path);
    }

    public function upload(Request $request)
    {
        $request->validate(['avatar' => [
            'required', 'image', 'mimes:jpeg,png,webp', 'max:2048',
            'dimensions:max_width=1024,max_height=1024,ratio=1/1',
        ]]);
        abort_unless(function_exists('imagecreatefromstring'), 503);
        $bytes = file_get_contents($request->file('avatar')->getRealPath());
        $image = @imagecreatefromstring($bytes ?: '');
        abort_unless($image, 422);

        ob_start();
        try {
            $result = imagejpeg($image, null, 88);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        abort_unless($result && $output, 422);

        $path = 'profile-avatars/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($path, $output);
        try {
            $previous = $this->replacePath($request, $path);
        } catch (\Throwable $failure) {
            $this->removeFile($path);
            throw $failure;
        }
        $this->removeFile($previous);

        return response()->json(['saved' => true]);
    }

    public function remove(Request $request)
    {
        $this->removeFile($this->replacePath($request, null));

        return response()->json(['saved' => true]);
    }

    public function serve(?string $path)
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, 'avatar.jpg', [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function replacePath(Request $request, ?string $path): ?string
    {
        $member = (int) $request->attributes->get('adda_user_id');

        return DB::transaction(function () use ($member, $path) {
            $query = DB::table('adda_users')->where('id', $member);
            $previous = (clone $query)->lockForUpdate()->first(['avatar_path']);
            abort_unless($previous, 404);
            $query->update(['avatar_path' => $path]);

            return $previous->avatar_path;
        });
    }

    private function removeFile(?string $path): void
    {
        if ($path !== null) {
            try {
                Storage::disk('local')->delete($path);
            } catch (\Throwable $failure) {
                report($failure);
            }
        }
    }
}
