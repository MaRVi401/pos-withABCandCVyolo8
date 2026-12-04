@extends('layouts.admin')

@section('title', 'Korelasi Produk - POS System')
@section('page_title', 'Korelasi Antar Produk')

@section('content')
    <div class="h-[calc(100vh-8.5rem)] flex flex-col lg:flex-row gap-5" x-data="correlationApp()" x-init="initApp()">

        <!-- KIRI: Katalog Produk (klik untuk memilih dua produk) -->
        <div class="flex-1 bg-white rounded-2xl border border-gray-200 shadow-sm flex flex-col overflow-hidden">

            <div class="p-4 border-b border-gray-200 bg-slate-50/50 flex items-center gap-2">
                <span class="text-lg">🔗</span>
                <div>
                    <h3 class="font-bold text-gray-800 text-sm">Pilih Produk</h3>
                    <p class="text-[11px] text-gray-500">Klik dua produk yang akan dijadikan satu paket korelasi.</p>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-4">
                <div x-show="loadingProducts"
                    class="flex flex-col items-center justify-center h-64 text-gray-400 space-y-2">
                    <span class="text-2xl animate-spin">🌀</span>
                    <p class="text-xs">Memuat katalog produk...</p>
                </div>

                <div x-show="!loadingProducts && products.length === 0"
                    class="flex flex-col items-center justify-center h-64 text-gray-400 space-y-2" x-cloak>
                    <span class="text-3xl">📦</span>
                    <p class="text-xs font-semibold">Produk tidak ditemukan.</p>
                </div>

                <div x-show="!loadingProducts && products.length > 0"
                    class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3.5" x-cloak>
                    <template x-for="product in products" :key="product.product_id">
                        <div @click="toggleProduct(product)"
                            :class="slotOf(product) ? 'border-indigo-500 ring-2 ring-indigo-200 bg-indigo-50/40' :
                                'border-gray-200 hover:border-indigo-500 bg-white'"
                            class="border rounded-xl p-3 cursor-pointer transition-all hover:shadow-md flex flex-col justify-between group relative overflow-hidden">

                            <!-- Penanda produk terpilih (A / B) -->
                            <span x-show="slotOf(product)" x-cloak
                                class="absolute top-2.5 left-2.5 w-5 h-5 rounded-full bg-indigo-600 text-white text-[10px] font-extrabold flex items-center justify-center"
                                x-text="slotOf(product)"></span>

                            <span
                                :class="product.stock_quantity < 10 ? 'bg-red-100 text-red-700 border-red-200' :
                                    'bg-slate-100 text-slate-600 border-slate-200'"
                                class="absolute top-2.5 right-2.5 text-[10px] font-bold px-2 py-0.5 rounded-full border">
                                Stok: <span x-text="product.stock_quantity"></span>
                            </span>

                            <div class="space-y-1.5 pt-6">
                                <p class="text-[10px] font-bold text-gray-400 uppercase" x-text="product.sku"></p>
                                <h4 class="font-bold text-gray-800 text-xs line-clamp-2 group-hover:text-indigo-600"
                                    x-text="product.product_name"></h4>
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

        <!-- KANAN: Pasangan Korelasi -->
        <div
            class="w-full lg:w-96 bg-white rounded-2xl border border-gray-200 shadow-sm flex flex-col justify-between overflow-hidden">

            <div class="p-4 border-b border-gray-200 bg-slate-50/50 flex justify-between items-center">
                <div class="flex items-center gap-2">
                    <span class="text-lg">🧩</span>
                    <h3 class="font-bold text-gray-800 text-sm">Pasangan Korelasi</h3>
                </div>
                <button @click="clearSelection()" x-show="productA || productB"
                    class="text-xs text-red-500 hover:text-red-700 font-semibold" x-cloak>Kosongkan</button>
            </div>

            <div class="flex-1 overflow-y-auto p-4 space-y-3">

                <!-- Slot Produk A -->
                <template x-if="productA">
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl flex justify-between items-center text-xs gap-2">
                        <div class="space-y-1 flex-1 min-w-0">
                            <span class="inline-block text-[10px] font-extrabold uppercase bg-indigo-100 text-indigo-700 px-2 py-0.5 rounded-full">Produk A</span>
                            <h5 class="font-bold text-gray-800 line-clamp-1" x-text="productA.product_name"></h5>
                            <p class="text-[11px] text-gray-500"
                                x-text="productA.sku + ' · ' + formatRupiah(productA.sell_price)"></p>
                        </div>
                        <button @click="removeSlot('A')" title="Lepas Produk A"
                            class="text-gray-400 hover:text-red-600 font-bold text-sm px-1 shrink-0">✕</button>
                    </div>
                </template>
                <template x-if="!productA">
                    <div class="p-4 border-2 border-dashed border-gray-300 rounded-xl text-center text-gray-400 text-xs space-y-1">
                        <span class="text-2xl block">🛍️</span>
                        <p class="font-semibold">Pilih Produk A dari katalog</p>
                    </div>
                </template>

                <!-- Penghubung -->
                <div class="flex items-center justify-center">
                    <span class="w-7 h-7 rounded-full bg-indigo-50 border border-indigo-100 text-indigo-600 font-bold flex items-center justify-center text-sm">+</span>
                </div>

                <!-- Slot Produk B -->
                <template x-if="productB">
                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl flex justify-between items-center text-xs gap-2">
                        <div class="space-y-1 flex-1 min-w-0">
                            <span class="inline-block text-[10px] font-extrabold uppercase bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full">Produk B</span>
                            <h5 class="font-bold text-gray-800 line-clamp-1" x-text="productB.product_name"></h5>
                            <p class="text-[11px] text-gray-500"
                                x-text="productB.sku + ' · ' + formatRupiah(productB.sell_price)"></p>
                        </div>
                        <button @click="removeSlot('B')" title="Lepas Produk B"
                            class="text-gray-400 hover:text-red-600 font-bold text-sm px-1 shrink-0">✕</button>
                    </div>
                </template>
                <template x-if="!productB">
                    <div class="p-4 border-2 border-dashed border-gray-300 rounded-xl text-center text-gray-400 text-xs space-y-1">
                        <span class="text-2xl block">🛍️</span>
                        <p class="font-semibold">Pilih Produk B dari katalog</p>
                    </div>
                </template>

                <!-- Pesan singkat -->
                <p x-show="notice" x-cloak
                    class="p-2.5 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl text-[11px] font-semibold"
                    x-text="notice"></p>
            </div>

            <div class="p-4 border-t border-gray-200 bg-slate-50/50 space-y-3">
                <div class="space-y-1.5 text-xs text-gray-600">
                    <div class="flex justify-between">
                        <span>Produk dipilih:</span>
                        <span class="font-bold text-gray-800" x-text="selectedCount + ' / 2'"></span>
                    </div>
                    <div class="pt-2 border-t border-gray-200 text-[11px] text-gray-500 leading-relaxed">
                        Pasangan ini akan dikirim ke Smart Bundling (ABC) untuk dihitung diskonnya.
                    </div>
                </div>

                <button @click="addCorrelation()" :disabled="!canAdd"
                    class="w-full bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-extrabold text-xs py-3.5 rounded-xl shadow-md text-center">
                    Tambahkan Korelasi &rarr;
                </button>
            </div>
        </div>

    </div>

    @push('scripts')
        <script>
            // Kunci penyimpanan yang dibaca halaman Smart Bundling (ABC)
            const ABC_PAIRS_KEY = 'abc_selected_pairs';

            function correlationApp() {
                return {
                    products: [],
                    loadingProducts: false,
                    productA: null, // objek produk yang dipilih sebagai A
                    productB: null, // objek produk yang dipilih sebagai B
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
                            if (result.success) {
                                this.products = result.data;
                            } else {
                                console.warn('Respons produk tidak sukses:', result);
                            }
                        } catch (e) {
                            console.error('Gagal mengambil produk:', e);
                        } finally {
                            this.loadingProducts = false;
                        }
                    },

                    // Mengembalikan 'A', 'B', atau '' (belum dipilih)
                    slotOf(product) {
                        const id = Number(product.product_id);
                        if (this.productA && Number(this.productA.product_id) === id) return 'A';
                        if (this.productB && Number(this.productB.product_id) === id) return 'B';
                        return '';
                    },

                    // Klik produk: pilih ke slot kosong, atau lepas jika sudah terpilih
                    toggleProduct(product) {
                        this.notice = '';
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
                            this.notice = 'Maksimal dua produk. Lepas salah satu dengan tombol ✕ untuk menggantinya.';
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
                    },

                    get selectedCount() {
                        return (this.productA ? 1 : 0) + (this.productB ? 1 : 0);
                    },

                    get canAdd() {
                        return !!(this.productA && this.productB);
                    },

                    // Simpan pasangan produk lalu pindah ke halaman Smart Bundling (ABC)
                    addCorrelation() {
                        if (!this.canAdd) return;

                        const a = Number(this.productA.product_id);
                        const b = Number(this.productB.product_id);

                        if (!a || !b || a === b) {
                            alert('Pilih dua produk yang berbeda.');
                            return;
                        }

                        try {
                            // Pasangan baru ditambahkan ke daftar yang sudah ada (tanpa duplikat)
                            const raw = localStorage.getItem(ABC_PAIRS_KEY);
                            const list = raw ? JSON.parse(raw) : [];
                            const pairs = Array.isArray(list) ? list : [];

                            const lo = Math.min(a, b);
                            const hi = Math.max(a, b);
                            const exists = pairs.some(p => Math.min(Number(p.a), Number(p.b)) === lo &&
                                Math.max(Number(p.a), Number(p.b)) === hi);

                            if (!exists) {
                                pairs.push({
                                    a: lo,
                                    b: hi
                                });
                            }

                            localStorage.setItem(ABC_PAIRS_KEY, JSON.stringify(pairs));
                        } catch (e) {
                            alert('Browser menolak menyimpan data. Korelasi tidak bisa dikirim ke Smart Bundling.');
                            return;
                        }

                        window.location.href = '/admin/abc';
                    },

                    formatRupiah(val) {
                        return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
                    }
                }
            }
        </script>
    @endpush
@endsection