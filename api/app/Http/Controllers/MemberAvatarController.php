<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Services\FullFeatures;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberAvatarController
{
    public function show(Request $request, FullFeatures $features): JsonResponse
    {
        $features->authorize($request->user(), 'avatar_upload');

        return ApiResponse::success(['image' => $request->user()->profile_avatar], headers: ['Cache-Control' => 'no-store']);
    }

    public function save(Request $request, FullFeatures $features): JsonResponse
    {
        $member = $request->user();
        $features->authorize($member, 'avatar_upload');
        abort_unless(function_exists('imagecreatefromstring'), 503);
        $data = $request->validate(['image' => ['required', 'string', 'max:2796204']]);
        $bytes = base64_decode($data['image'], true);
        abort_if($bytes === false || strlen($bytes) > 2 * 1024 * 1024, 422);
        $size = @getimagesizefromstring($bytes);
        abort_if($size === false || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > 8000000, 422);
        $source = @imagecreatefromstring($bytes);
        abort_if($source === false, 422);
        $output = imagecreatetruecolor(256, 256);
        abort_if($output === false, 503);
        $side = min($size[0], $size[1]);
        imagecopyresampled($output, $source, 0, 0, (int) (($size[0] - $side) / 2), (int) (($size[1] - $side) / 2), 256, 256, $side, $side);
        ob_start();
        try {
            abort_unless(imagejpeg($output, null, 85), 503);
            $encoded = base64_encode(ob_get_contents());
        } finally {
            ob_end_clean();
        }
        $member->forceFill(['profile_avatar' => $encoded])->save();

        return ApiResponse::success(['image' => $encoded], headers: ['Cache-Control' => 'no-store']);
    }

    public function destroy(Request $request, FullFeatures $features): JsonResponse
    {
        $member = $request->user();
        $features->authorize($member, 'avatar_upload');
        $member->forceFill(['profile_avatar' => null])->save();

        return ApiResponse::success(['removed' => true]);
    }
}
