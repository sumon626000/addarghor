<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Models\MembershipPackage;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MembershipPackageController
{
    public function index(Request $request): Response
    {
        return $this->respond($request, [
            'packages' => MembershipPackage::publishedCatalog()->get()->map->publicPayload()->all(),
        ]);
    }

    public function show(Request $request, string $code): Response
    {
        return $this->respond($request, MembershipPackage::publishedCatalog()->where('code', $code)->firstOrFail()->publicPayload());
    }

    private function respond(Request $request, array $data): Response
    {
        $response = ApiResponse::success($data);
        $response->setPublic()->setMaxAge(300)->setEtag(hash('sha256', (string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
