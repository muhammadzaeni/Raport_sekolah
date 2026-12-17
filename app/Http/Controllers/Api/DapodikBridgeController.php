<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\DapodikSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DapodikBridgeController extends Controller
{
    /**
     * Endpoint penerima push data dari komputer Dapodik sekolah menuju VPS Online.
     * Header wajib: X-Sync-Secret: <DAPODIK_SYNC_BRIDGE_SECRET>
     */
    public function push(Request $request, DapodikSyncService $service): JsonResponse
    {
        $expectedSecret = (string) config('dapodik.sync_bridge_secret');
        $providedSecret = (string) $request->header('X-Sync-Secret');

        if ($expectedSecret === '' || ! hash_equals($expectedSecret, $providedSecret)) {
            return response()->json([
                'ok' => false,
                'message' => 'Unauthorized: X-Sync-Secret tidak valid.',
            ], 401);
        }

        $payload = $request->validate([
            'sekolah' => ['nullable', 'array'],
            'gtk' => ['nullable', 'array'],
            'rombel' => ['nullable', 'array'],
            'peserta_didik' => ['nullable', 'array'],
        ]);

        $summary = $service->syncFromPayload($payload);

        return response()->json([
            'ok' => true,
            'message' => 'Data Dapodik berhasil disinkronkan ke server VPS.',
            'summary' => $summary,
        ]);
    }
}
