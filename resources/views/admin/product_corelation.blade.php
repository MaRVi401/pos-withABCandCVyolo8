@extends('layouts.admin')

@section('title', 'Custom Bundle & Korelasi Produk - POS System')
@section('page_title', 'Custom Bundle Produk (Manual Kasir & Admin)')

@section('content')
    <div class="min-h-[calc(100vh-8.5rem)] flex flex-col lg:flex-row gap-5" x-data="customBundleApp()" x-init="initApp()">

        <!-- KIRI: Katalog Produk (Pilih 2 Produk untuk Custom Bundle) -->
        <div class="flex-1 bg-white rounded-2xl border border-gray-200 shadow-sm flex flex-col overflow-hidden">

            <div class="p-4 border-b border-gray-200 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <span class="text-lg">🛍️</span>
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Katalog Produk Custom Bundle</h3>
                        <p class="text-[11px] text-gray-500">Pilih dua produk berstok untuk diracik menjadi paket custom bundle.</p>
                    </div>
                </div>

                <input type="text" x-model="searchQuery" placeholder="Cari nama / SKU produk..."
                    class="w-full sm:w-56 text-xs rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div class="flex-1 overflow-y-auto p-4">
                <div x-show="loadingProducts"
                    class="flex flex-col items-center justify-center h-64 text-gray-400 space-y-2">
                    <span class="text-2xl animate-spin">🌀</span>
                    <p class="text-xs">Memuat katalog produk...</p>
                </div>

                <div x-show="!loadingProducts && filteredProducts.length === 0"
                    class="flex flex-col items-center justify-center h-64 text-gray-400 space-y-2" x-cloak>
                    <span class="text-3xl">📦</span>
                    <p class="text-xs font-semibold">Produk tidak ditemukan.</p>
                </div>

                <div x-show="!loadingProducts && filteredProducts.length > 0"
                    class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3.5" x-cloak>
                    <template x-for="product in filteredProducts" :key="product.product_id">
                        <div @click="toggleProduct(product)"
                            :class="[
                                slotOf(product) ? 'border-indigo-500 ring-2 ring-indigo-200 bg-indigo-50/40' : 'border-gray-200 hover:border-indigo-500 bg-white',
                                Number(product.stock_quantity) <= 0 ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer hover:shadow-md'
                            ]"
                            class="border rounded-xl p-3 transition-all flex flex-col justify-between group relative overflow-hidden">

                            <!-- Penanda Produk Terpilih (A / B) -->
                            <span x-show="slotOf(product)" x-cloak
                                class="absolute top-2.5 left-2.5 w-5 h-5 rounded-full bg-indigo-600 text-white text-[10px] font-extrabold flex items-center justify-center"
                                x-text="slotOf(product)"></span>

                            <span
                                :class="Number(product.stock_quantity) <= 0
                                    ? 'bg-rose-100 text-rose-700 border-rose-200'
                                    : (Number(product.stock_quantity) < 10 ? 'bg-amber-100 text-amber-700 border-amber-200' : 'bg-slate-100 text-slate-600 border-slate-200')"
                                class="absolute top-2.5 right-2.5 text-[10px] font-bold px-2 py-0.5 rounded-full border">
                                Stok: <span x-text="product.stock_quantity"></span>
                            </span>

                            <div class="space-y-1 pt-6">
                                <p class="text-[10px] font-bold text-gray-400 uppercase" x-text="product.sku"></p>
                                <h4 class="font-bold text-gray-800 text-xs line-clamp-2 group-hover:text-indigo-600"
                                    x-text="product.product_name"></h4>
                                <p class="text-[10px] text-gray-400"
                                    x-text="'Modal: ' + formatRupiah(product.cost)"></p>
                            </div>

                            <div class="mt-3 pt-2 border-t border-gray-100 flex items-center justify-between">
                                <span class="font-extrabold text-indigo-700 text-xs"
                                    x-text="formatRupiah(product.sell_price)"></span>
                                <span
                                    :class="slotOf(product) ? 'bg-indigo-600 text-white' :
                                        'text-indigo-600 bg-indigo-50 group-hover:bg-indigo-600 group-hover:text-white'"
                                    class="p-1 rounded-lg text-xs w-6 h-6 flex items-center justify-center"
                                    x-text="slotOf(product) ? '✓' : '➕'"></span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- KANAN: Racikan Custom Bundle & Analisis Margin Lengkap -->
        <div class="w-full lg:w-[27rem] bg-white rounded-2xl border border-gray-200 shadow-sm flex flex-col justify-between overflow-hidden">

            <div class="p-4 border-b border-gray-200 bg-slate-50/50 flex justify-between items-center">
                <div class="flex items-center gap-2">
                    <span class="text-lg">🧮</span>
                    <div>
                        <h3 class="font-bold text-gray-800 text-sm">Racikan & Margin Custom Bundle</h3>
                        <p class="text-[10px] text-gray-500">Atur harga paket & cek laba bersih real-time</p>
                    </div>
                </div>
                <button @click="clearSelection()" x-show="productA || productB"
                    class="text-xs text-red-500 hover:text-red-700 font-semibold" x-cloak>Reset</button>
            </div>

            <div class="flex-1 overflow-y-auto p-4 space-y-3.5">

                <!-- Slot Produk A -->
                <template x-if="productA">
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl flex justify-between items-center text-xs gap-2">
                        <div class="space-y-0.5 flex-1 min-w-0">
                            <span class="inline-block text-[10px] font-extrabold uppercase bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded-full">Produk 1</span>
                            <h5 class="font-bold text-gray-800 line-clamp-1" x-text="productA.product_name"></h5>
                            <p class="text-[11px] text-gray-500"
                                x-text="'Jual: ' + formatRupiah(productA.sell_price) + ' · Modal: ' + formatRupiah(productA.cost) + ' · Stok: ' + productA.stock_quantity"></p>
                        </div>
                        <button @click="removeSlot('A')" title="Lepas Produk 1"
                            class="text-gray-400 hover:text-red-600 font-bold text-sm px-1 shrink-0">✕</button>
                    </div>
                </template>
                <template x-if="!productA">
                    <div class="p-3.5 border-2 border-dashed border-gray-300 rounded-xl text-center text-gray-400 text-xs">
                        <p class="font-semibold">+ Pilih Produk Pertama dari katalog</p>
                    </div>
                </template>

                <!-- Slot Produk B -->
                <template x-if="productB">
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl flex justify-between items-center text-xs gap-2">
                        <div class="space-y-0.5 flex-1 min-w-0">
                            <span class="inline-block text-[10px] font-extrabold uppercase bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full">Produk 2</span>
                            <h5 class="font-bold text-gray-800 line-clamp-1" x-text="productB.product_name"></h5>
                            <p class="text-[11px] text-gray-500"
                                x-text="'Jual: ' + formatRupiah(productB.sell_price) + ' · Modal: ' + formatRupiah(productB.cost) + ' · Stok: ' + productB.stock_quantity"></p>
                        </div>
                        <button @click="removeSlot('B')" title="Lepas Produk 2"
                            class="text-gray-400 hover:text-red-600 font-bold text-sm px-1 shrink-0">✕</button>
                    </div>
                </template>
                <template x-if="!productB">
                    <div class="p-3.5 border-2 border-dashed border-gray-300 rounded-xl text-center text-gray-400 text-xs">
                        <p class="font-semibold">+ Pilih Produk Kedua dari katalog</p>
                    </div>
                </template>

                <!-- Pengaturan Harga Custom Bundle -->
                <div x-show="canCalculate" x-cloak class="p-3.5 bg-indigo-50/60 border border-indigo-100 rounded-xl space-y-3">
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold text-gray-700">Set Harga Jual Custom Bundle (Rp)</label>
                        <div class="flex gap-1">
                            <button type="button" @click="applyDiscountPreset(5)"
                                class="px-2 py-0.5 text-[10px] font-bold rounded bg-white border border-indigo-200 text-indigo-700 hover:bg-indigo-600 hover:text-white">-5%</button>
                            <button type="button" @click="applyDiscountPreset(10)"
                                class="px-2 py-0.5 text-[10px] font-bold rounded bg-white border border-indigo-200 text-indigo-700 hover:bg-indigo-600 hover:text-white">-10%</button>
                            <button type="button" @click="applyDiscountPreset(15)"
                                class="px-2 py-0.5 text-[10px] font-bold rounded bg-white border border-indigo-200 text-indigo-700 hover:bg-indigo-600 hover:text-white">-15%</button>
                        </div>
                    </div>

                    <input type="number" x-model.number="customPromoPrice" min="0" step="500"
                        class="w-full rounded-xl border-indigo-300 text-sm font-extrabold text-indigo-800 focus:border-indigo-500 focus:ring-indigo-500">

                    <!-- Rincian Keuntungan & Margin Lengkap -->
                    <div class="space-y-1.5 pt-2 border-t border-indigo-200/80 text-xs">
                        <div class="flex justify-between text-gray-600">
                            <span>Harga Normal Gabungan:</span>
                            <span class="font-bold text-gray-800" x-text="formatRupiah(normalPrice)"></span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>Total Modal Pokok (HPP):</span>
                            <span class="font-bold text-gray-700" x-text="formatRupiah(totalCost)"></span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>Potongan / Hemat Pelanggan:</span>
                            <span class="font-bold text-amber-600"
                                x-text="formatRupiah(discountAmount) + ' (' + discountPercent + '%)'"></span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>Maksimal Paket Bisa Dijual:</span>
                            <span class="font-bold text-gray-800" x-text="maxBundleStock + ' Paket'"></span>
                        </div>

                        <!-- Highlight Net Profit & Margin % -->
                        <div class="mt-2 p-3 rounded-xl border flex items-center justify-between"
                            :class="estimatedProfit > 0 ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900'">
                            <div>
                                <p class="text-[10px] font-extrabold uppercase">Laba Bersih (Net Profit)</p>
                                <p class="text-base font-extrabold" x-text="formatRupiah(estimatedProfit)"></p>
                            </div>
                            <div class="text-right">
                                <p class="text-[10px] font-extrabold uppercase">Profit Margin</p>
                                <p class="text-sm font-extrabold" x-text="profitMarginPercent + '%'"></p>
                                <p class="text-[10px] opacity-80" x-text="'ROI Modal: ' + roiPercent + '%'"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pesan Peringatan -->
                <p x-show="notice" x-cloak
                    class="p-2.5 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl text-[11px] font-semibold"
                    x-text="notice"></p>

                <p x-show="canCalculate && estimatedProfit <= 0" x-cloak
                    class="p-2.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl text-[11px] font-semibold">
                    Peringatan: Harga jual bundle lebih rendah atau sama dengan total modal (rugi). Naikkan harga paket.
                </p>
            </div>

            <div class="p-4 border-t border-gray-200 bg-slate-50/50 space-y-2.5">
                <div class="flex justify-between text-xs text-gray-600">
                    <span>Status Racikan:</span>
                    <span class="font-bold text-gray-800" x-text="selectedCount + ' / 2 Produk Terpilih'"></span>
                </div>

                <button @click="activateCustomBundle()" :disabled="!canSave"
                    class="w-full bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-extrabold text-xs py-3.5 rounded-xl shadow-md transition-all text-center">
                    Aktifkan Custom Bundle ke Kasir (POS) &rarr;
                </button>
            </div>
        </div>

    </div>

    @push('scripts')
        <script>
            const POS_BUNDLE_KEY = 'pos_active_bundle';

            function customBundleApp() {
                return {
                    products: [],
                    searchQuery: '',
                    loadingProducts: false,
                    productA: null,
                    productB: null,
                    customPromoPrice: 0,
                    notice: '',

                    initApp() {
                        this.fetchProducts();
                    },

                    async fetchProducts() {
                        this.loadingProducts = true;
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
                                this.products = result.data.map(p => ({
                                    ...p,
                                    cost: Number(p.buy_price ?? p.cost_price ?? 0),
                                    sell_price: Number(p.sell_price ?? 0),
                                    stock_quantity: Number(p.stock_quantity ?? 0)
                                }));
                            }
                        } catch (e) {
                            console.error('Gagal mengambil produk:', e);
                        } finally {
                            this.loadingProducts = false;
                        }
                    },

                    get filteredProducts() {
                        const q = this.searchQuery.trim().toLowerCase();
                        if (!q) return this.products;
                        return this.products.filter(p =>
                            String(p.product_name || '').toLowerCase().includes(q) ||
                            String(p.sku || '').toLowerCase().includes(q)
                        );
                    },

                    slotOf(product) {
                        const id = Number(product.product_id);
                        if (this.productA && Number(this.productA.product_id) === id) return 'A';
                        if (this.productB && Number(this.productB.product_id) === id) return 'B';
                        return '';
                    },

                    toggleProduct(product) {
                        this.notice = '';
                        if (Number(product.stock_quantity) <= 0) {
                            this.notice = 'Stok produk "' + product.product_name + '" kosong, tidak bisa dimasukkan ke bundle.';
                            return;
                        }

                        const slot = this.slotOf(product);
                        if (slot === 'A') {
                            this.productA = null;
                            return;
                        }
                        if (slot === 'B') {
                            this.productB = null;
                            return;
                        }

                        if (!this.productA) {
                            this.productA = product;
                        } else if (!this.productB) {
                            this.productB = product;
                        } else {
                            this.notice = 'Maksimal dua produk. Lepas salah satu produk dengan tombol ✕ untuk mengganti.';
                            return;
                        }

                        if (this.productA && this.productB) {
                            this.applyDiscountPreset(10);
                        }
                    },

                    removeSlot(slot) {
                        this.notice = '';
                        if (slot === 'A') this.productA = null;
                        if (slot === 'B') this.productB = null;
                    },

                    clearSelection() {
                        this.notice = '';
                        this.productA = null;
                        this.productB = null;
                        this.customPromoPrice = 0;
                    },

                    applyDiscountPreset(percent) {
                        if (!this.canCalculate) return;
                        this.customPromoPrice = Math.round(this.normalPrice * (1 - percent / 100));
                    },

                    get selectedCount() {
                        return (this.productA ? 1 : 0) + (this.productB ? 1 : 0);
                    },

                    get canCalculate() {
                        return !!(this.productA && this.productB);
                    },

                    get normalPrice() {
                        if (!this.canCalculate) return 0;
                        return Number(this.productA.sell_price) + Number(this.productB.sell_price);
                    },

                    get totalCost() {
                        if (!this.canCalculate) return 0;
                        return Number(this.productA.cost) + Number(this.productB.cost);
                    },

                    get discountAmount() {
                        return Math.max(0, this.normalPrice - Number(this.customPromoPrice || 0));
                    },

                    get discountPercent() {
                        if (this.normalPrice <= 0) return 0;
                        return ((this.discountAmount / this.normalPrice) * 100).toFixed(1);
                    },

                    get estimatedProfit() {
                        return Number(this.customPromoPrice || 0) - this.totalCost;
                    },

                    get profitMarginPercent() {
                        const promo = Number(this.customPromoPrice || 0);
                        if (promo <= 0) return '0.0';
                        return ((this.estimatedProfit / promo) * 100).toFixed(1);
                    },

                    get roiPercent() {
                        if (this.totalCost <= 0) return '0.0';
                        return ((this.estimatedProfit / this.totalCost) * 100).toFixed(1);
                    },

                    get maxBundleStock() {
                        if (!this.canCalculate) return 0;
                        return Math.min(Number(this.productA.stock_quantity), Number(this.productB.stock_quantity));
                    },

                    get canSave() {
                        return this.canCalculate && Number(this.customPromoPrice) > 0 && this.estimatedProfit > 0 && this.maxBundleStock > 0;
                    },

                    // Langsung mengaktifkan Custom Bundle ke Kasir (POS) tanpa menimpa mode default ABC
                    activateCustomBundle() {
                        if (!this.canSave) return;

                        const customBundlePayload = {
                            bundle_type: 'custom',
                            fast_product: {
                                product_id: this.productA.product_id,
                                product_name: this.productA.product_name,
                                sku: this.productA.sku,
                                sell_price: Number(this.productA.sell_price),
                                stock: Number(this.productA.stock_quantity)
                            },
                            slow_product: {
                                product_id: this.productB.product_id,
                                product_name: this.productB.product_name,
                                sku: this.productB.sku,
                                sell_price: Number(this.productB.sell_price),
                                stock: Number(this.productB.stock_quantity)
                            },
                            normal_price: this.normalPrice,
                            total_cost: this.totalCost,
                            discount_rate: this.discountPercent + '%',
                            discount_amount: this.discountAmount,
                            promo_price: Number(this.customPromoPrice),
                            estimated_profit: this.estimatedProfit,
                            profit_margin_percent: this.profitMarginPercent
                        };

                        try {
                            localStorage.setItem(POS_BUNDLE_KEY, JSON.stringify(customBundlePayload));
                        } catch (e) {
                            alert('Browser menolak menyimpan paket. Paket tidak bisa dikirim ke Kasir.');
                            return;
                        }

                        alert(
                            'Custom Bundle "' + this.productA.product_name + ' + ' + this.productB.product_name +
                            '" (Laba Bersih: ' + this.formatRupiah(this.estimatedProfit) + ' / Margin ' + this.profitMarginPercent +
                            '%) berhasil diaktifkan untuk Kasir!'
                        );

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