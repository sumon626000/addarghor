<?php

namespace App\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Services\PublicConfiguration;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PublicConfigurationController
{
    public function __invoke(Request $request, PublicConfiguration $configuration): Response
    {
        $response = ApiResponse::success($configuration->snapshot());
        $response->setPublic();
        $response->setMaxAge(300);
        $response->setEtag(hash('sha256', (string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
