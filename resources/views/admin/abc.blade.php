@extends('layouts.admin')

@section('title', 'Smart Bundling Artificial Bee Colony - POS System')
@section('page_title', 'Smart Optimasi Promo (Artificial Bee Colony)')

@section('content')
<div class="space-y-6" x-data="abcAnalyticsApp()" x-init="initApp()">

    <!-- Header Description -->
    <div class="bg-white p-6 rounded-2xl border border-gray-200 shadow-sm flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div class="space-y-2">
            <div class="flex items-center gap-2.5">
                <span class="text-2xl p-2 bg-amber-100 border border-amber-200 rounded-xl shadow-sm">🐝</span>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-xl font-bold text-gray-800 tracking-tight">Intelligence Swarm Engine</h2>
                        <span class="bg-indigo-100 text-indigo-800 text-[10px] font-extrabold px-2 py-0.5 rounded-full uppercase border border-indigo-200">
                            ABC Algorithm Default
                        </span>
                    </div>
                    <p class="text-xs font-semibold text-amber-700">Modul Optimasi Paket Promo Otomatis Mengikuti Stok Tersedia</p>
                </div>
            </div>

            <p class="text-xs text-gray-600 max-w-2xl leading-relaxed pl-0.5">
                Menggunakan kecerdasan buatan <strong>Artificial Bee Colony (ABC)</strong> untuk memasangkan produk
                <em>fast-moving</em> dan <em>slow-moving</em> secara otomatis berdasarkan <strong>stok yang tersedia</strong>
                dengan potongan harga presisi di rentang <span class="font-bold text-indigo-600 bg-indigo-50 px-1.5 py-0.5 rounded border border-indigo-100">5% – 15%</span> tanpa mengorbankan batas margin toko.
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-2 max-w-2xl">
                <div class="flex items-center gap-2 p-2 bg-slate-50 border border-slate-200 rounded-lg text-[11px] text-slate-700">
                    <span class="text-emerald-500 font-bold">✓</span>
                    <span>Otomatis mengikuti stok tersedia</span>
                </div>
                <div class="flex items-center gap-2 p-2 bg-slate-50 border border-slate-200 rounded-lg text-[11px] text-slate-700">
                    <span class="text-emerald-500 font-bold">✓</span>
                    <span>Mencegah diskon rugi modal</span>
                </div>
                <div class="flex items-center gap-2 p-2 bg-slate-50 border border-slate-200 rounded-lg text-[11px] text-slate-700">
                    <span class="text-emerald-500 font-bold">✓</span>
                    <span>Meningkatkan rotasi stok</span>
                </div>
            </div>
        </div>

        <button @click="generateABC()" :disabled="loading"
            class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs px-5 py-3 rounded-xl shadow-md transition-all flex items-center gap-2 shrink-0 disabled:opacity-50">
            <span x-show="!loading">🔄 Regenerasi Paket Promo</span>
            <span x-show="loading" x-cloak>🐝 Lebah Sedang Mencari Solusi...</span>
        </button>
    </div>

    <!-- Panel Informasi Kualifikasi Produk -->
    <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-100 pb-3">
            <div>
                <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider">Status Kualifikasi Stok Produk untuk Bundling</h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Ambang batas kualifikasi aktif:
                    <span class="font-bold text-indigo-600" x-text="activeThreshold + ' Unit'"></span>
                    <span x-show="isDynamicThreshold" x-cloak
                        class="ml-1.5 bg-amber-100 text-amber-800 text-[10px] font-bold px-2 py-0.5 rounded-full">
                        Menyesuaikan Stok Tersedia
                    </span>
                </p>
            </div>
            <button @click="showQualificationTable = !showQualificationTable"
                class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 self-start sm:self-auto">
                <span x-text="showQualificationTable ? 'Sembunyikan Rincian Produk ▲' : 'Lihat Rincian Produk ▼'"></span>
            </button>
        </div>

        <!-- Ringkasan 3 Kategori Kualifikasi -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-bold text-emerald-700 uppercase">Lolos: Fast-Moving</p>
                    <p class="text-[11px] text-emerald-600 mt-0.5" x-text="'Stok ≥ ' + activeThreshold + ' unit & margin (+)'"></p>
                </div>
                <span class="text-2xl font-extrabold text-emerald-800" x-text="qualifiedFast.length"></span>
            </div>

            <div class="p-3.5 rounded-xl bg-amber-50/70 border border-amber-200 flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-bold text-amber-700 uppercase">Lolos: Slow-Moving</p>
                    <p class="text-[11px] text-amber-600 mt-0.5" x-text="'Stok 1–' + Math.max(1, activeThreshold - 1) + ' unit & margin (+)'"></p>
                </div>
                <span class="text-2xl font-extrabold text-amber-800" x-text="qualifiedSlow.length"></span>
            </div>

            <div class="p-3.5 rounded-xl bg-rose-50/70 border border-rose-200 flex items-center justify-between">
                <div>
                    <p class="text-[11px] font-bold text-rose-700 uppercase">Tidak Memenuhi Syarat</p>
                    <p class="text-[11px] text-rose-600 mt-0.5">Stok kosong (0) atau harga ≤ modal</p>
                </div>
                <span class="text-2xl font-extrabold text-rose-800" x-text="disqualifiedProducts.length"></span>
            </div>
        </div>

        <!-- Tabel Detail Produk Kualifikasi -->
        <div x-show="showQualificationTable" x-cloak class="overflow-x-auto border border-gray-200 rounded-xl">
            <table class="min-w-full divide-y divide-gray-200 text-xs">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-2.5 text-left font-bold text-gray-600">SKU</th>
                        <th class="px-4 py-2.5 text-left font-bold text-gray-600">Nama Produk</th>
                        <th class="px-4 py-2.5 text-center font-bold text-gray-600">Stok Tersedia</th>
                        <th class="px-4 py-2.5 text-right font-bold text-gray-600">Modal</th>
                        <th class="px-4 py-2.5 text-right font-bold text-gray-600">Harga Jual</th>
                        <th class="px-4 py-2.5 text-left font-bold text-gray-600">Status Kualifikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    <template x-for="item in qualifiedFast" :key="'fast-' + item.product_id">
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2 font-mono text-gray-500" x-text="item.sku"></td>
                            <td class="px-4 py-2 font-semibold text-gray-800" x-text="item.product_name"></td>
                            <td class="px-4 py-2 text-center font-bold text-emerald-700" x-text="item.stock_quantity + ' Unit'"></td>
                            <td class="px-4 py-2 text-right text-gray-500" x-text="formatRupiah(item.cost)"></td>
                            <td class="px-4 py-2 text-right font-semibold text-gray-800" x-text="formatRupiah(item.sell_price)"></td>
                            <td class="px-4 py-2">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                    ✓ Memenuhi Syarat (Fast-Moving)
                                </span>
                            </td>
                        </tr>
                    </template>

                    <template x-for="item in qualifiedSlow" :key="'slow-' + item.product_id">
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2 font-mono text-gray-500" x-text="item.sku"></td>
                            <td class="px-4 py-2 font-semibold text-gray-800" x-text="item.product_name"></td>
                            <td class="px-4 py-2 text-center font-bold text-amber-700" x-text="item.stock_quantity + ' Unit'"></td>
                            <td class="px-4 py-2 text-right text-gray-500" x-text="formatRupiah(item.cost)"></td>
                            <td class="px-4 py-2 text-right font-semibold text-gray-800" x-text="formatRupiah(item.sell_price)"></td>
                            <td class="px-4 py-2">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                    ✓ Memenuhi Syarat (Slow-Moving)
                                </span>
                            </td>
                        </tr>
                    </template>

                    <template x-for="item in disqualifiedProducts" :key="'disq-' + item.product_id">
                        <tr class="bg-rose-50/30 text-gray-500">
                            <td class="px-4 py-2 font-mono" x-text="item.sku"></td>
                            <td class="px-4 py-2 font-medium" x-text="item.product_name"></td>
                            <td class="px-4 py-2 text-center font-bold text-rose-600" x-text="item.stock_quantity + ' Unit'"></td>
                            <td class="px-4 py-2 text-right" x-text="formatRupiah(item.cost)"></td>
                            <td class="px-4 py-2 text-right" x-text="formatRupiah(item.sell_price)"></td>
                            <td class="px-4 py-2">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700"
                                    x-text="'✕ ' + item.disqualify_reason"></span>
                            </td>
                        </tr>
                    </template>

                    <tr x-show="allProducts.length === 0">
                        <td colspan="6" class="px-4 py-6 text-center text-gray-400">Memuat data kualifikasi produk...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Error/Notice State -->
    <div x-show="errorMessage" x-cloak class="p-4 bg-red-100 border border-red-300 text-red-800 text-xs rounded-xl"
        x-text="errorMessage"></div>

    <!-- Main Result Grid -->
    <template x-if="bundle">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Card Pasangan Produk -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-200 shadow-sm p-6 space-y-6">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider">Kombinasi Produk Hasil Swarm Intelligence</h3>
                    <span class="text-[11px] font-semibold text-slate-500"
                        x-text="'Maksimal Paket Tersedia: ' + Math.min(bundle?.fast_product?.stock || 0, bundle?.slow_product?.stock || 0) + ' Paket'"></span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Produk Fast Moving -->
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 relative overflow-hidden">
                        <span class="absolute top-3 right-3 text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full">
                            Fast Moving
                        </span>
                        <p class="text-xs text-slate-400 font-bold uppercase">Produk Penopang</p>
                        <h4 class="font-bold text-slate-800 text-base mt-1" x-text="bundle?.fast_product?.product_name"></h4>
                        <div class="mt-4 flex justify-between items-end">
                            <div>
                                <p class="text-[11px] text-slate-500">Harga Jual Normal</p>
                                <p class="text-sm font-extrabold text-slate-800"
                                    x-text="formatRupiah(bundle?.fast_product?.sell_price)"></p>
                            </div>
                            <div class="text-right">
                                <p class="text-[11px] text-slate-500">Sisa Stok</p>
                                <p class="text-xs font-bold text-emerald-600"
                                    x-text="(bundle?.fast_product?.stock || 0) + ' Unit'"></p>
                            </div>
                        </div>
                    </div>

                    <!-- Produk Slow Moving -->
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 relative overflow-hidden">
                        <span class="absolute top-3 right-3 text-[10px] font-bold uppercase bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full">
                            Slow Moving
                        </span>
                        <p class="text-xs text-slate-400 font-bold uppercase">Produk Pendamping</p>
                        <h4 class="font-bold text-slate-800 text-base mt-1" x-text="bundle?.slow_product?.product_name"></h4>
                        <div class="mt-4 flex justify-between items-end">
                            <div>
                                <p class="text-[11px] text-slate-500">Harga Jual Normal</p>
                                <p class="text-sm font-extrabold text-slate-800"
                                    x-text="formatRupiah(bundle?.slow_product?.sell_price)"></p>
                            </div>
                            <div class="text-right">
                                <p class="text-[11px] text-slate-500">Sisa Stok</p>
                                <p class="text-xs font-bold text-amber-600"
                                    x-text="(bundle?.slow_product?.stock || 0) + ' Unit'"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Perhitungan Rincian Harga -->
                <div class="p-4 bg-indigo-50/60 rounded-xl border border-indigo-100 space-y-3 text-xs">
                    <div class="flex justify-between text-slate-600">
                        <span>Total Harga Normal Kedua Produk:</span>
                        <span class="font-bold text-slate-800"
                            x-text="formatRupiah(bundle?.normal_price)"></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Potongan Diskon Lebah ABC (<strong x-text="bundle?.discount_rate || '0%'" class="text-indigo-600"></strong>):</span>
                        <span class="font-bold text-red-600"
                            x-text="'- ' + formatRupiah(bundle?.discount_amount)"></span>
                    </div>
                    <div class="flex justify-between text-sm pt-2 border-t border-indigo-200 font-bold text-slate-900">
                        <span>Harga Bundling Promo Kasir:</span>
                        <span class="text-indigo-700 text-base"
                            x-text="formatRupiah(bundle?.promo_price)"></span>
                    </div>
                </div>
            </div>

            <!-- Card Summary & Profit Fitnes -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-6 flex flex-col justify-between space-y-6">
                <div>
                    <h3 class="text-sm font-bold text-gray-800 uppercase tracking-wider mb-4">Analisis Fitnes Diskon</h3>

                    <div class="text-center p-6 bg-linear-to-br from-indigo-50 to-purple-50 rounded-2xl border border-indigo-100">
                        <p class="text-xs text-indigo-600 font-bold uppercase tracking-wider">Estimasi Margin Keuntungan</p>
                        <h2 class="text-3xl font-extrabold text-indigo-900 mt-2"
                            x-text="formatRupiah(bundle?.estimated_profit)"></h2>
                        <p class="text-[11px] text-gray-500 mt-2">Dihitung dari Harga Promo - Total Modal Produk</p>
                    </div>

                    <div class="mt-6 space-y-3 text-xs text-gray-600">
                        <div class="flex items-center gap-2">
                            <span class="text-emerald-500 font-bold">✓</span>
                            <span>Aman dari batas rugi modal (margin terjamin)</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-emerald-500 font-bold">✓</span>
                            <span>Mendorong rotasi stok slow-moving</span>
                        </div>
                    </div>
                </div>

                <button @click="applyBundleToPOS()"
                    class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs py-3.5 rounded-xl shadow-lg transition-all text-center">
                    Terapkan Paket Ke Kasir (POS) &rarr;
                </button>
            </div>

        </div>
    </template>

</div>

@push('scripts')
    <script>
        const POS_BUNDLE_KEY = 'pos_active_bundle';

        function abcAnalyticsApp() {
            return {
                bundle: null,
                allProducts: [],
                loading: false,
                errorMessage: '',
                showQualificationTable: true,

                initApp() {
                    this.fetchProductsForQualification();
                    this.generateABC();
                },

                async fetchProductsForQualification() {
                    const token = localStorage.getItem('auth_token');
                    try {
                        const res = await fetch('/api/v1/products', {
                            headers: {
                                'Accept': 'application/json',
                                'Authorization': token ? `Bearer ${token}` : ''
                            }
                        });
                        const result = await res.json();
                        if (result.success && Array.isArray(result.data)) {
                            this.allProducts = result.data.map(p => {
                                const cost = Number(p.buy_price ?? p.cost_price ?? 0);
                                const sell = Number(p.sell_price ?? 0);
                                return {
                                    ...p,
                                    cost,
                                    sell_price: sell,
                                    stock_quantity: Number(p.stock_quantity ?? 0),
                                    unit_profit: sell - cost
                                };
                            });
                        }
                    } catch (e) {
                        console.error('Gagal memuat daftar kualifikasi produk:', e);
                    }
                },

                get activeThreshold() {
                    const hasDefaultFast = this.allProducts.some(p => p.stock_quantity >= 30 && p.unit_profit > 0);
                    const hasDefaultSlow = this.allProducts.some(p => p.stock_quantity > 0 && p.stock_quantity < 30 && p.unit_profit > 0);

                    if (hasDefaultFast && hasDefaultSlow) return 30;

                    const availableStocks = this.allProducts
                        .filter(p => p.stock_quantity > 0 && p.unit_profit > 0)
                        .map(p => p.stock_quantity)
                        .sort((a, b) => a - b);

                    if (availableStocks.length >= 2) {
                        const mid = Math.floor(availableStocks.length / 2);
                        return Math.max(2, availableStocks[mid]);
                    }
                    return 30;
                },

                get isDynamicThreshold() {
                    const hasDefaultFast = this.allProducts.some(p => p.stock_quantity >= 30 && p.unit_profit > 0);
                    const hasDefaultSlow = this.allProducts.some(p => p.stock_quantity > 0 && p.stock_quantity < 30 && p.unit_profit > 0);
                    return !(hasDefaultFast && hasDefaultSlow) && this.allProducts.filter(p => p.stock_quantity > 0).length >= 2;
                },

                get qualifiedFast() {
                    return this.allProducts.filter(p => p.stock_quantity >= this.activeThreshold && p.unit_profit > 0);
                },

                get qualifiedSlow() {
                    return this.allProducts.filter(p => p.stock_quantity > 0 && p.stock_quantity < this.activeThreshold && p.unit_profit > 0);
                },

                get disqualifiedProducts() {
                    return this.allProducts
                        .filter(p => p.stock_quantity <= 0 || p.unit_profit <= 0)
                        .map(p => ({
                            ...p,
                            disqualify_reason: p.stock_quantity <= 0
                                ? 'Stok habis (0 unit)'
                                : 'Margin tidak positif (Harga jual ≤ modal)'
                        }));
                },

                async generateABC() {
                    this.loading = true;
                    this.errorMessage = '';
                    const token = localStorage.getItem('auth_token');

                    try {
                        // Selalu jalan secara default mengikuti stok produk yang tersedia
                        const response = await fetch('/api/v1/abc/generate-bundle', {
                            headers: {
                                'Accept': 'application/json',
                                'Authorization': token ? `Bearer ${token}` : ''
                            }
                        });
                        const result = await response.json();

                        if (result.success) {
                            this.bundle = result.data;
                        } else {
                            this.errorMessage = result.message || 'Belum cukup variasi stok produk untuk membentuk paket otomatis.';
                        }
                    } catch (error) {
                        this.errorMessage = 'Gagal terhubung ke API ABC.';
                        console.error(error);
                    } finally {
                        this.loading = false;
                    }
                },

                applyBundleToPOS() {
                    if (!this.bundle) return;

                    try {
                        localStorage.setItem(POS_BUNDLE_KEY, JSON.stringify(this.bundle));
                    } catch (e) {
                        alert('Browser menolak menyimpan paket. Paket tidak bisa dikirim ke Kasir.');
                        return;
                    }

                    alert("Paket promo " + this.bundle.fast_product.product_name + " + " + this.bundle.slow_product.product_name + " berhasil diaktifkan untuk Kasir!");
                    window.location.href = '/admin/pos';
                },

                formatRupiah(val) {
                    return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
                }
            }
        }
    </script>
@endpush
@endsection