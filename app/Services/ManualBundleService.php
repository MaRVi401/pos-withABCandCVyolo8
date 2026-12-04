<?php

namespace App\Services;

use App\Models\Product;
use App\Models\PromoBundle;
use App\Models\PromoBundleItem;
use Illuminate\Support\Facades\DB;
use Exception;

class ManualBundleService
{
    /**
     * Menghitung preview profit & margin lengkap untuk custom bundle
     */
    public function calculateCustomBundleMetrics(array $items, float $bundlePrice): array
    {
        $normalTotal = 0;
        $costTotal = 0;
        $maxAvailableStock = PHP_INT_MAX;
        $resolvedItems = [];

        foreach ($items as $item) {
            $product = Product::findOrFail($item['product_id']);
            $qty = max(1, (int) ($item['quantity'] ?? 1));

            if ($product->stock_quantity < $qty) {
                throw new Exception("Stok produk '{$product->name}' tidak mencukupi (Tersedia: {$product->stock_quantity}).");
            }

            $possibleBundles = intdiv($product->stock_quantity, $qty);
            $maxAvailableStock = min($maxAvailableStock, $possibleBundles);

            $subPrice = $product->price * $qty;
            $subCost = ($product->cost_price ?? 0) * $qty;

            $normalTotal += $subPrice;
            $costTotal += $subCost;

            $resolvedItems[] = [
                'product_id' => $product->id,
                'name' => $product->name,
                'stock' => $product->stock_quantity,
                'quantity' => $qty,
                'unit_price' => (float) $product->price,
                'unit_cost' => (float) ($product->cost_price ?? 0),
                'subtotal_price' => $subPrice,
                'subtotal_cost' => $subCost,
            ];
        }

        $discountNominal = max(0, $normalTotal - $bundlePrice);
        $discountPercent = $normalTotal > 0 ? round(($discountNominal / $normalTotal) * 100, 2) : 0;
        $netProfit = $bundlePrice - $costTotal;
        $marginPercent = $bundlePrice > 0 ? round(($netProfit / $bundlePrice) * 100, 2) : 0;
        $roiPercent = $costTotal > 0 ? round(($netProfit / $costTotal) * 100, 2) : 0;

        return [
            'items' => $resolvedItems,
            'normal_price' => $normalTotal,
            'total_cost' => $costTotal,
            'bundle_price' => $bundlePrice,
            'discount_nominal' => $discountNominal,
            'discount_percent' => $discountPercent,
            'net_profit' => $netProfit,
            'margin_percent' => $marginPercent,
            'roi_percent' => $roiPercent,
            'max_bundle_stock' => $maxAvailableStock === PHP_INT_MAX ? 0 : $maxAvailableStock,
            'is_profitable' => $netProfit > 0,
        ];
    }

    /**
     * Menyimpan Custom Bundle dari Kasir / Admin ke database
     */
    public function createCustomBundle(string $name, array $items, float $bundlePrice, ?string $description = null): PromoBundle
    {
        if (count($items) < 2) {
            throw new Exception('Custom bundle minimal harus terdiri dari 2 produk.');
        }

        $metrics = $this->calculateCustomBundleMetrics($items, $bundlePrice);

        if (!$metrics['is_profitable']) {
            throw new Exception('Harga bundle lebih rendah atau sama dengan total modal (HPP). Keuntungan harus positif.');
        }

        return DB::transaction(function () use ($name, $bundlePrice, $description, $metrics) {
            $bundle = PromoBundle::create([
                'name' => $name,
                'description' => $description ?? "Custom Bundle (Hemat Rp " . number_format($metrics['discount_nominal'], 0, ',', '.') . ")",
                'bundle_price' => $bundlePrice,
                'original_price' => $metrics['normal_price'],
                'is_active' => true,
                'type' => 'custom', // Penanda bahwa ini dibuat manual oleh kasir/admin
            ]);

            foreach ($metrics['items'] as $item) {
                PromoBundleItem::create([
                    'promo_bundle_id' => $bundle->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                ]);
            }

            return $bundle->load('items.product');
        });
    }
}