<?php

namespace App\Services;

use App\Models\Product;

/**
 * Menghitung statistik paket (diskon, profit, fitness) untuk pasangan produk
 * yang dipilih manual di halaman Korelasi Produk.
 *
 * Rumus dan bobot fitness SAMA dengan ABCService supaya hasilnya sebanding.
 * ABCService sendiri tidak diubah: perhitungan otomatis tetap berjalan di sana,
 * dan service ini hanya dipakai bila ada pasangan yang dikirim.
 */
class ManualBundleService
{
    private int $maxIter = 50;

    private const W_CORRELATION = 0.60;
    private const W_URGENCY     = 0.25;
    private const W_MARGIN      = 0.10;
    private const W_ATTRACTIVE  = 0.05;

    private const COLUMNS = ['product_id', 'product_name', 'buy_price', 'sell_price', 'stock_quantity'];

    protected ProductCorrelationService $correlationService;

    public function __construct(ProductCorrelationService $correlationService)
    {
        $this->correlationService = $correlationService;
    }

    /**
     * @param array $rawPairs daftar string "idA-idB", mis. ["1-7", "2-7"]
     */
    public function optimizePairs(array $rawPairs): array
    {
        $pairs = $this->normalizePairs($rawPairs);

        if (empty($pairs)) {
            return [
                'success' => false,
                'message' => 'Pasangan produk yang dikirim tidak valid.',
            ];
        }

        // Ambang 0: pasangan yang pernah dibeli bersamaan tetap mendapat statistik korelasi
        $correlations = $this->correlationService->getCorrelationMap(0.0, 0.0, 0.0);

        [$candidates, $skipped] = $this->buildCandidates($pairs, $correlations);

        if (empty($candidates)) {
            return [
                'success' => false,
                'message' => 'Tidak ada pasangan terpilih yang bisa dihitung. ' . implode(' ', $skipped),
            ];
        }

        // Normalisasi skor korelasi terhadap support tertinggi di antara kandidat
        $maxSupport = 0.0;
        foreach ($candidates as $cand) {
            if ($cand['corr'] !== null) {
                $maxSupport = max($maxSupport, $cand['corr']['support']);
            }
        }

        $best = null;
        $bestFitness = -INF;

        for ($iter = 0; $iter < $this->maxIter; $iter++) {
            foreach ($candidates as $cand) {
                $fast = $cand['fast'];
                $slow = $cand['slow'];
                $corr = $cand['corr'];

                $normalPrice = (float) $fast->sell_price + (float) $slow->sell_price;
                $totalBuyPrice = (float) $fast->buy_price + (float) $slow->buy_price;

                $discountRate = mt_rand(5, 15) / 100;
                $discountAmount = $normalPrice * $discountRate;
                $promoPrice = $normalPrice - $discountAmount;

                $profit = $promoPrice - $totalBuyPrice;

                if ($profit <= 0) {
                    continue;
                }

                $correlationScore = ($corr !== null && $maxSupport > 0) ? $corr['support'] / $maxSupport : 0.0;
                $urgencyScore     = max(0, min(1, (100 - $slow->stock_quantity) / 100));
                $marginScore      = $profit / $promoPrice;
                $attractiveness   = ($discountRate >= 0.08) ? 1.0 : 0.0;

                $fitness = (self::W_CORRELATION * $correlationScore)
                    + (self::W_URGENCY * $urgencyScore)
                    + (self::W_MARGIN * $marginScore)
                    + (self::W_ATTRACTIVE * $attractiveness);

                if ($fitness > $bestFitness) {
                    $bestFitness = $fitness;
                    $best = [
                        'fast_product' => [
                            'product_id'   => $fast->product_id,
                            'product_name' => $fast->product_name,
                            'sell_price'   => (float) $fast->sell_price,
                            'stock'        => $fast->stock_quantity,
                        ],
                        'slow_product' => [
                            'product_id'   => $slow->product_id,
                            'product_name' => $slow->product_name,
                            'sell_price'   => (float) $slow->sell_price,
                            'stock'        => $slow->stock_quantity,
                        ],
                        'normal_price'     => (float) $normalPrice,
                        'discount_rate'    => ($discountRate * 100) . '%',
                        'discount_amount'  => (float) $discountAmount,
                        'promo_price'      => (float) $promoPrice,
                        'estimated_profit' => (float) $profit,
                        'correlation'      => $corr, // null jika pasangan belum pernah dibeli bersamaan
                        'reason'           => $this->buildReason($fast->product_name, $slow->product_name, $corr),
                        'fitness_score'    => round($fitness * 100, 2), // skala 0-100
                    ];
                }
            }
        }

        if (!$best) {
            return [
                'success' => false,
                'message' => 'Semua pasangan terpilih tidak menguntungkan pada diskon 5-15% (harga paket di bawah modal).',
            ];
        }

        return [
            'success' => true,
            'data'    => $best,
            'meta'    => [
                'mode'                => 'manual', // pasangan dari halaman Korelasi Produk
                'correlation_matched' => $best['correlation'] !== null,
                'total_candidates'    => count($candidates),
                'skipped'             => $skipped,
            ],
        ];
    }

    /**
     * Bentuk kandidat dari pasangan terpilih.
     * Produk dengan stok lebih banyak menjadi penopang, yang lebih sedikit menjadi pendamping.
     *
     * @return array [candidates, skipped]
     */
    private function buildCandidates(array $pairs, array $correlations): array
    {
        $ids = array_unique(array_merge(...$pairs));

        $products = Product::select(self::COLUMNS)
            ->whereIn('product_id', $ids)
            ->get()
            ->keyBy('product_id');

        $candidates = [];
        $skipped = [];

        foreach ($pairs as [$a, $b]) {
            $p1 = $products->get($a);
            $p2 = $products->get($b);

            if (!$p1 || !$p2) {
                $skipped[] = "Produk #{$a} atau #{$b} tidak ditemukan.";
                continue;
            }

            if ($p1->stock_quantity <= 0 || $p2->stock_quantity <= 0) {
                $skipped[] = "{$p1->product_name} + {$p2->product_name}: stok habis.";
                continue;
            }

            [$fast, $slow] = $p1->stock_quantity >= $p2->stock_quantity ? [$p1, $p2] : [$p2, $p1];

            $candidates[] = [
                'fast' => $fast,
                'slow' => $slow,
                'corr' => $correlations[min($a, $b) . '-' . max($a, $b)] ?? null,
            ];
        }

        return [$candidates, $skipped];
    }

    /**
     * Ubah ["1-7", "7-1", "2-7"] menjadi [[1,7],[2,7]] (tanpa duplikat, id kecil dulu).
     */
    private function normalizePairs(array $raw): array
    {
        $pairs = [];

        foreach ($raw as $item) {
            if (!preg_match('/^(\d+)-(\d+)$/', trim((string) $item), $m)) {
                continue;
            }

            $a = (int) $m[1];
            $b = (int) $m[2];

            if ($a <= 0 || $b <= 0 || $a === $b) {
                continue;
            }

            $pairs[min($a, $b) . '-' . max($a, $b)] = [min($a, $b), max($a, $b)];
        }

        return array_values($pairs);
    }

    private function buildReason(string $nameA, string $nameB, ?array $corr): string
    {
        if ($corr === null) {
            return "{$nameA} + {$nameB} dipasangkan manual (belum ada data transaksi yang membeli keduanya bersamaan).";
        }

        return sprintf(
            '%s + %s dibeli bersamaan di %s%% transaksi (peluang beli bersama %s%%, lift %s).',
            $nameA,
            $nameB,
            round($corr['support'] * 100, 1),
            round($corr['confidence'] * 100),
            round($corr['lift'], 2)
        );
    }
}
