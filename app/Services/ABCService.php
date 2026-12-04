<?php

namespace App\Services;

use App\Models\Product;

class ABCService
{
    protected int $defaultFastThreshold = 30;

    /**
     * Mengambil laporan kualifikasi seluruh produk berdasarkan stok tersedia
     */
    public function getQualificationReport(): array
    {
        $products = Product::all();

        $qualifiedProducts = $products->filter(function ($p) {
            $cost = (float) ($p->buy_price ?? $p->cost_price ?? 0);
            $sell = (float) ($p->sell_price ?? $p->price ?? 0);
            $stock = (int) ($p->stock_quantity ?? 0);
            return $stock > 0 && ($sell - $cost) > 0;
        });

        $hasDefaultFast = $qualifiedProducts->where('stock_quantity', '>=', $this->defaultFastThreshold)->count() > 0;
        $hasDefaultSlow = $qualifiedProducts->whereBetween('stock_quantity', [1, $this->defaultFastThreshold - 1])->count() > 0;

        $availableStocks = $qualifiedProducts->pluck('stock_quantity')->sort()->values();
        $activeThreshold = ($hasDefaultFast && $hasDefaultSlow)
            ? $this->defaultFastThreshold
            : ($availableStocks->count() >= 2 ? max(2, (int) ceil($availableStocks->median())) : $this->defaultFastThreshold);

        $qualifiedFast = [];
        $qualifiedSlow = [];
        $disqualified = [];

        foreach ($products as $product) {
            $cost = (float) ($product->buy_price ?? $product->cost_price ?? 0);
            $sell = (float) ($product->sell_price ?? $product->price ?? 0);
            $stock = (int) ($product->stock_quantity ?? 0);
            $margin = $sell - $cost;

            if ($stock <= 0) {
                $disqualified[] = [
                    'product_id' => $product->product_id ?? $product->id,
                    'product_name' => $product->product_name ?? $product->name,
                    'sku' => $product->sku ?? '-',
                    'stock' => $stock,
                    'sell_price' => $sell,
                    'buy_price' => $cost,
                    'reason' => 'Stok habis (0 unit)',
                ];
                continue;
            }

            if ($margin <= 0) {
                $disqualified[] = [
                    'product_id' => $product->product_id ?? $product->id,
                    'product_name' => $product->product_name ?? $product->name,
                    'sku' => $product->sku ?? '-',
                    'stock' => $stock,
                    'sell_price' => $sell,
                    'buy_price' => $cost,
                    'reason' => 'Margin tidak positif (Harga jual <= modal)',
                ];
                continue;
            }

            $itemData = [
                'product_id' => $product->product_id ?? $product->id,
                'product_name' => $product->product_name ?? $product->name,
                'sku' => $product->sku ?? '-',
                'stock' => $stock,
                'sell_price' => $sell,
                'buy_price' => $cost,
                'unit_profit' => $margin,
            ];

            if ($stock >= $activeThreshold) {
                $itemData['qualification_type'] = 'Fast-Moving';
                $qualifiedFast[] = $itemData;
            } else {
                $itemData['qualification_type'] = 'Slow-Moving';
                $qualifiedSlow[] = $itemData;
            }
        }

        return [
            'active_threshold' => $activeThreshold,
            'is_dynamic_threshold' => !($hasDefaultFast && $hasDefaultSlow) && $qualifiedProducts->count() >= 2,
            'qualified_fast' => $qualifiedFast,
            'qualified_slow' => $qualifiedSlow,
            'disqualified' => $disqualified,
        ];
    }

    /**
     * Method utama yang dipanggil oleh ABCController::generateBundle()
     * Menjalankan Artificial Bee Colony secara default mengikuti stok yang tersedia
     */
    public function optimizeBundling(array $options = []): array
    {
        $colonySize = (int) ($options['colony_size'] ?? 20);
        $maxIterations = (int) ($options['max_iterations'] ?? 50);

        $report = $this->getQualificationReport();
        $fastPool = $report['qualified_fast'];
        $slowPool = $report['qualified_slow'];

        // Fallback jika semua produk berstok berada di satu sisi threshold
        if (empty($fastPool) || empty($slowPool)) {
            $allQualified = array_merge($fastPool, $slowPool);

            if (count($allQualified) < 2) {
                return [
                    'success' => false,
                    'message' => 'Minimal dibutuhkan 2 produk dengan stok tersedia (> 0) dan margin positif untuk membentuk paket promo.',
                    'meta' => [
                        'qualification' => $report,
                    ],
                ];
            }

            usort($allQualified, fn($a, $b) => $b['stock'] <=> $a['stock']);
            $half = (int) ceil(count($allQualified) / 2);
            $fastPool = array_slice($allQualified, 0, $half);
            $slowPool = array_slice($allQualified, $half);
        }

        // Inisialisasi Food Sources (Solusi Awal Lebah)
        $foodSources = [];
        for ($i = 0; $i < $colonySize; $i++) {
            $f = $fastPool[array_rand($fastPool)];
            $s = $slowPool[array_rand($slowPool)];

            if ($f['product_id'] === $s['product_id']) {
                continue;
            }

            $discount = rand(5, 15);
            $foodSources[] = $this->evaluateFitness($f, $s, $discount);
        }

        if (empty($foodSources)) {
            $foodSources[] = $this->evaluateFitness($fastPool[0], $slowPool[0], 10);
        }

        // Siklus Employed Bees & Onlooker Bees
        for ($iter = 0; $iter < $maxIterations; $iter++) {
            foreach ($foodSources as $idx => $current) {
                $candFast = (rand(0, 1) === 1) ? $fastPool[array_rand($fastPool)] : $current['fast_product'];
                $candSlow = (rand(0, 1) === 1) ? $slowPool[array_rand($slowPool)] : $current['slow_product'];

                if ($candFast['product_id'] === $candSlow['product_id']) {
                    continue;
                }

                $candDiscount = max(5, min(15, $current['discount_int'] + rand(-2, 2)));
                $candidate = $this->evaluateFitness($candFast, $candSlow, $candDiscount);

                if ($candidate['fitness'] > $current['fitness']) {
                    $foodSources[$idx] = $candidate;
                }
            }
        }

        // Urutkan berdasarkan nilai fitness tertinggi
        usort($foodSources, fn($a, $b) => $b['fitness'] <=> $a['fitness']);
        $best = $foodSources[0];

        unset($best['fitness'], $best['discount_int']);

        return [
            'success' => true,
            'data' => $best,
            'meta' => [
                'mode' => 'auto',
                'active_threshold' => $report['active_threshold'],
                'is_dynamic_threshold' => $report['is_dynamic_threshold'],
                'qualified_fast_count' => count($report['qualified_fast']),
                'qualified_slow_count' => count($report['qualified_slow']),
                'disqualified_count' => count($report['disqualified']),
            ],
        ];
    }

    private function evaluateFitness(array $fast, array $slow, int $discountPercent): array
    {
        $fastBuy = (float) ($fast['buy_price'] ?? 0);
        $slowBuy = (float) ($slow['buy_price'] ?? 0);
        $fastSell = (float) ($fast['sell_price'] ?? 0);
        $slowSell = (float) ($slow['sell_price'] ?? 0);
        $fastStock = (int) ($fast['stock'] ?? 0);
        $slowStock = (int) ($slow['stock'] ?? 0);

        $normalPrice = $fastSell + $slowSell;
        $totalCost = $fastBuy + $slowBuy;
        $discountAmount = round($normalPrice * ($discountPercent / 100), 0);
        $promoPrice = $normalPrice - $discountAmount;
        $estimatedProfit = $promoPrice - $totalCost;

        $maxBundleStock = min($fastStock, $slowStock);
        $marginPercent = $promoPrice > 0 ? ($estimatedProfit / $promoPrice) * 100 : 0;

        // Fungsi objektif (Fitness): profit positif + rotasi stok tersedia + margin sehat
        $fitness = ($estimatedProfit > 0)
            ? ($estimatedProfit * 0.6) + ($maxBundleStock * 120) + ($marginPercent * 15)
            : -999999;

        return [
            'fast_product' => [
                'product_id' => $fast['product_id'],
                'product_name' => $fast['product_name'],
                'sku' => $fast['sku'] ?? '-',
                'buy_price' => $fastBuy,
                'sell_price' => $fastSell,
                'stock' => $fastStock,
            ],
            'slow_product' => [
                'product_id' => $slow['product_id'],
                'product_name' => $slow['product_name'],
                'sku' => $slow['sku'] ?? '-',
                'buy_price' => $slowBuy,
                'sell_price' => $slowSell,
                'stock' => $slowStock,
            ],
            'normal_price' => $normalPrice,
            'total_cost' => $totalCost,
            'discount_int' => $discountPercent,
            'discount_rate' => $discountPercent . '%',
            'discount_amount' => $discountAmount,
            'promo_price' => $promoPrice,
            'estimated_profit' => $estimatedProfit,
            'max_bundle_stock' => $maxBundleStock,
            'fitness' => round($fitness, 2),
        ];
    }
}