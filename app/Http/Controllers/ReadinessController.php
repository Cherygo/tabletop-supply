<?php

namespace App\Http\Controllers;

use App\Services\ReleaseReadiness;
use Illuminate\Http\JsonResponse;

class ReadinessController extends Controller
{
    public function __invoke(ReleaseReadiness $readiness): JsonResponse
    {
        $checks = $readiness->checks();
        $ready = ! in_array(false, $checks, true);

        return response()->json(['status' => $ready ? 'ready' : 'not_ready', 'checks' => $checks], $ready ? 200 : 503)
            ->header('Cache-Control', 'no-store');
    }
}
