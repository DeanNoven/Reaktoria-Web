<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ConfigReleaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BootstrapController extends Controller
{
    public function __invoke(Request $request, ConfigReleaseService $configReleaseService): JsonResponse
    {
        $platform = (string) $request->query('platform', 'desktop');
        if (! in_array($platform, ['all', 'mobile', 'desktop', 'web'], true)) {
            $platform = 'desktop';
        }

        return response()->json(
            $configReleaseService->getBootstrapPayload($platform)
        );
    }
}
