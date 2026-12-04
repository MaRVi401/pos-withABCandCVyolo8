<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ABCService;
use App\Services\ManualBundleService;
use Illuminate\Http\Request;

class ABCController extends Controller
{
    protected ABCService $abcService;
    protected ManualBundleService $manualBundleService;

    public function __construct(ABCService $abcService, ManualBundleService $manualBundleService)
    {
        $this->abcService = $abcService;
        $this->manualBundleService = $manualBundleService;
    }

    /**
     * Endpoint API untuk memicu perhitungan lebah ABC
     * GET /api/v1/abc/generate-bundle
     *
     * Query opsional (semua boleh dikosongkan):
     * - pairs[]  : pasangan produk dari halaman Korelasi Produk, format "idProdukA-idProdukB"
     *              (mis. pairs[]=1-7&pairs[]=2-7). Jika ada, statistik hanya dihitung untuk
     *              pasangan tersebut. Jika kosong, ABCService memilih pasangan secara otomatis.
     * - min_support, min_confidence, min_lift, require_correlation : hanya untuk mode otomatis
     */
    public function generateBundle(Request $request)
    {
        $validated = $request->validate([
            'pairs'               => 'nullable|array|max:50',
            'pairs.*'             => ['string', 'regex:/^\d+-\d+$/'],
            'min_support'         => 'nullable|numeric|min:0|max:1',
            'min_confidence'      => 'nullable|numeric|min:0|max:1',
            'min_lift'            => 'nullable|numeric|min:0',
            'require_correlation' => 'nullable|boolean',
        ]);

        $pairs = $validated['pairs'] ?? [];

        if (!empty($pairs)) {
            // Mode manual: pasangan dari halaman Korelasi Produk
            $result = $this->manualBundleService->optimizePairs($pairs);
        } else {
            // Mode otomatis: perhitungan ABCService apa adanya
            $result = $this->abcService->optimizeBundling(array_diff_key($validated, ['pairs' => true]));
            if ($result['success']) {
                $result['meta'] = array_merge(['mode' => 'auto'], $result['meta'] ?? []);
            }
        }

        if (!$result['success']) {
            return response()->json($result, 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Rekomendasi paket promo lebah ABC berhasil dibuat.',
            'data'    => $result['data'],
            'meta'    => $result['meta'] ?? null,
        ], 200);
    }
}