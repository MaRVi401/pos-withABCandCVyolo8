<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ABCService;
use Illuminate\Http\Request;

class ABCController extends Controller
{
    protected ABCService $abcService;

    public function __construct(ABCService $abcService)
    {
        $this->abcService = $abcService;
    }

    /**
     * Endpoint API untuk menjalankan Artificial Bee Colony secara default
     * mengikuti stok produk yang tersedia
     * GET /api/v1/abc/generate-bundle
     */
    public function generateBundle(Request $request)
    {
        $validated = $request->validate([
            'colony_size'    => 'nullable|integer|min:5|max:100',
            'max_iterations' => 'nullable|integer|min:10|max:200',
        ]);

        $result = $this->abcService->optimizeBundling($validated);

        if (!($result['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Gagal menghasilkan rekomendasi paket promo.',
                'meta'    => $result['meta'] ?? null,
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Rekomendasi paket promo lebah ABC berhasil dibuat.',
            'data'    => $result['data'],
            'meta'    => $result['meta'] ?? null,
        ], 200);
    }
}