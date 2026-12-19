<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AppUpdateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppUpdateController extends Controller
{
    public function show(Request $request, AppUpdateService $updates): JsonResponse
    {
        $status = $updates->status(
            $updates->clientVersionCode($request),
            $updates->clientVersionName($request)
        );

        return response()->json([
            'status' => 'success',
            'data' => $status,
        ]);
    }
}
