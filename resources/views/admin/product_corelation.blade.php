@extends('layouts.admin')

@section('title', 'Korelasi Produk - POS System')
@section('page_title', 'Korelasi Antar Produk')

@section('content')
    <div class="space-y-5" x-data="correlationApp()" x-init="initApp()">

        <!-- HEADER & PENJELASAN ISTILAH -->
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5">
            <div class="flex items-start gap-3">
                <div class="w-11 h-11 rounded-xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-xl shrink-0">
                    🔗
                </div>
                <div class="space-y-1">
                    <h3 class="font-bold text-gray-800 text-sm">Analisis Korelasi Produk (Market Basket)</h3>
                    <p class="text-xs text-gray-500 leading-relaxed">
                        Melihat produk apa saja yang sering dibeli bersamaan dalam satu transaksi, misalnya kopi dengan roti.
                        Hasilnya menjadi dasar penyusunan paket bundling yang masuk akal.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-4">
                <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                    <p class="text-[11px] font-bold text-indigo-700 uppercase">Support</p>
                    <p class="text-[11px] text-gray-600 mt-0.5">Persentase transaksi yang memuat kedua produk sekaligus.</p>
                </div>
                <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                    <p class="text-[11px] font-bold text-indigo-700 uppercase">Confidence</p>
                    <p class="text-[11px] text-gray-600 mt-0.5">Jika pembeli membeli produk A, seberapa besar peluang ia juga membeli produk B.</p>
                </div>
                <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                    <p class="text-[11px] font-bold text-indigo-700 uppercase">Lift</p>
                    <p class="text-[11px] text-gray-600 mt-0.5">Di atas 1 berarti kedua produk memang cenderung dibeli bersamaan, bukan kebetulan.</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

            <!-- FILTER ANALISIS OTOMATIS -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="p-4 border-b border-gray-200 bg-slate-50/50">
                    <h3 class="font-bold text-gray-800 text-sm">Analisis Otomatis</h3>
                    <p class="text-[11px] text-gray-500">Atur ambang batas, lalu hitung pasangan produk yang berkorelasi.</p>
                </div>

                <div class="p-4 space-y-4 text-xs">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Min. Support (%)</label>
                            <input type="number" min="0" max="100" step="0.5" x-model.number="filters.minSupport"
                                class="w-full p-2.5 border border-gray-300 rounded-xl outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Min. Confidence (%)</label>
                            <input type="number" min="0" max="100" step="5" x-model.number="filters.minConfidence"
                                class="w-full p-2.5 border border-gray-300 rounded-xl outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Min. Lift</label>
                            <input type="number" min="0" step="0.1" x-model.number="filters.minLift"
                                class="w-full p-2.5 border border-gray-300 rounded-xl outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Jumlah Tampil</label>
                            <input type="number" min="1" max="100" x-model.number="filters.limit"
                                class="w-full p-2.5 border border-gray-300 rounded-xl outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3 sm:items-end">
                        <div class="flex-1">
                            <label class="block font-bold text-gray-700 mb-1">Fokus ke Produk (opsional)</label>
                            <select x-model="filters.productId"
                                class="w-full p-2.5 border border-gray-300 rounded-xl outline-none focus:ring-2 focus:ring-indigo-500">
                                <option value="">Semua produk</option>
                                <template x-for="p in products" :key="p.product_id">
                                    <option :value="p.product_id" x-text="p.product_name"></option>
                                </template>
                            </select>
                        </div>

                        <button @click="loadCorrelations()" :disabled="loading"
                            class="bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-sm flex items-center justify-center gap-2 shrink-0">
                            <span>📊</span>
                            <span x-text="loading ? 'Menghitung...' : 'Hitung Korelasi'"></span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- CEK MANUAL DUA PRODUK -->
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="p-4 border-b border-gray-200 bg-slate-50/50">
                    <h3 class="font-bold text-gray-800 text-sm">Cek Manual Dua Produk</h3>
                    <p class="text-[11px] text-gray-500">Pilih dua produk untuk melihat seberapa sering keduanya dibeli bersamaan.</p>
                </div>

                <div class="p-4 space-y-3 text-xs">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Produk A</label>
                        <select x-model="manual.a"
                            class="w-full p-2.5 border border-gray-300 rounded-xl outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">Pilih produk...</option>
                            <template x-for="p in products" :key="'a' + p.product_id">
                                <option :value="p.product_id" x-text="p.product_name"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Produk B</label>
                        <select x-model="manual.b"
                            class="w-full p-2.5 border border-gray-300 rounded-xl outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">Pilih produk...</option>
                            <template x-for="p in products" :key="'b' + p.product_id">
                                <option :value="p.product_id" x-text="p.product_name"></option>
                            </template>
                        </select>
                    </div>

                    <button @click="checkManual()" :disabled="manual.loading"
                        class="w-full bg-amber-500 hover:bg-amber-600 disabled:opacity-50 text-white font-bold text-xs py-2.5 rounded-xl shadow-sm">
                        <span x-text="manual.loading ? 'Memeriksa...' : 'Cek Korelasi'"></span>
                    </button>

                    <!-- Hasil cek manual -->
                    <template x-if="manual.done && manual.error">
                        <div class="p-3 bg-red-50 border border-red-200 text-red-700 rounded-xl" x-text="manual.error"></div>
                    </template>

                    <template x-if="manual.done && !manual.error && manual.result && !manual.result.found">
                        <div class="p-3 bg-slate-50 border border-slate-200 text-slate-700 rounded-xl">
                            Kedua produk ini belum pernah dibeli bersamaan dalam satu transaksi.
                        </div>
                    </template>

                    <template x-if="manual.done && !manual.error && manual.result && manual.result.found">
                        <div class="p-3 bg-indigo-50 border border-indigo-100 rounded-xl space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-gray-800">Hasil</span>
                                <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold"
                                    :class="liftClass(manual.result.lift)" x-text="liftLabel(manual.result.lift)"></span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-[11px] text-gray-600">
                                <div>Dibeli bersama: <span class="font-bold text-gray-800"
                                        x-text="manual.result.times + ' transaksi'"></span></div>
                                <div>Support: <span class="font-bold text-gray-800"
                                        x-text="pct(manual.result.support)"></span></div>
                                <div>Lift: <span class="font-bold text-gray-800" x-text="num(manual.result.lift)"></span></div>
                            </div>
                            <p class="text-[11px] text-gray-700 leading-relaxed"
                                x-text="'Dari transaksi yang memuat ' + manual.nameA + ', ' + pct(manual.result.confAB) + ' juga memuat ' + manual.nameB + '. Sebaliknya, dari transaksi yang memuat ' + manual.nameB + ', ' + pct(manual.result.confBA) + ' juga memuat ' + manual.nameA + '.'">
                            </p>
                            <p class="text-[11px] font-semibold"
                                :class="manual.result.lift >= 1.2 ? 'text-emerald-700' : 'text-amber-700'"
                                x-text="manual.result.lift >= 1.2 ? 'Kedua produk cenderung dibeli bersamaan, layak dijadikan paket.' : 'Hubungan keduanya lemah, kemungkinan hanya kebetulan.'">
                            </p>
                            <button @click="openApplyModal(parseInt(manual.a), parseInt(manual.b))"
                                class="w-full bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs py-2 rounded-xl shadow-sm">
                                🛒 Terapkan Paket ke Kasir
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- RINGKASAN -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4" x-show="hasLoaded && !errorMessage" x-cloak>
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4">
                <p class="text-[11px] font-bold text-gray-400 uppercase">Transaksi Dianalisis</p>
                <p class="text-2xl font-extrabold text-gray-800 mt-1" x-text="totalTransactions"></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4">
                <p class="text-[11px] font-bold text-gray-400 uppercase">Pasangan Ditemukan</p>
                <p class="text-2xl font-extrabold text-gray-800 mt-1" x-text="pairs.length"></p>
            </div>
            <div class="bg-white rounded-2xl border border-gray-200 shadow-sm p-4">
                <p class="text-[11px] font-bold text-gray-400 uppercase">Pasangan Terkuat</p>
                <p class="text-xs font-extrabold text-indigo-700 mt-2 leading-snug"
                    x-text="pairs.length ? pairs[0].product_a_name + ' + ' + pairs[0].product_b_name : '-'"></p>
            </div>
        </div>

        <!-- TABEL HASIL -->
        <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-gray-200 bg-slate-50/50">
                <h3 class="font-bold text-gray-800 text-sm">Daftar Pasangan Produk</h3>
                <p class="text-[11px] text-gray-500">Diurutkan dari nilai lift tertinggi.</p>
            </div>

            <!-- Loading -->
            <div x-show="loading" class="flex flex-col items-center justify-center h-48 text-gray-400 space-y-2">
                <span class="text-2xl animate-spin">🌀</span>
                <p class="text-xs">Menghitung korelasi...</p>
            </div>

            <!-- Error / data kosong dari server -->
            <div x-show="!loading && errorMessage" x-cloak
                class="flex flex-col items-center justify-center h-48 text-gray-400 space-y-2 px-6 text-center">
                <span class="text-3xl">📭</span>
                <p class="text-xs font-semibold text-gray-600" x-text="errorMessage"></p>
            </div>

            <!-- Tidak ada pasangan lolos ambang -->
            <div x-show="!loading && !errorMessage && hasLoaded && pairs.length === 0" x-cloak
                class="flex flex-col items-center justify-center h-48 text-gray-400 space-y-2 px-6 text-center">
                <span class="text-3xl">🔍</span>
                <p class="text-xs font-semibold text-gray-600">Tidak ada pasangan yang memenuhi ambang batas.</p>
                <p class="text-[11px]">Coba turunkan Min. Support atau Min. Confidence.</p>
            </div>

            <!-- Tabel -->
            <div x-show="!loading && !errorMessage && pairs.length > 0" x-cloak class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-gray-500 uppercase text-[10px] tracking-wider">
                        <tr>
                            <th class="px-4 py-3 font-bold">#</th>
                            <th class="px-4 py-3 font-bold">Pasangan Produk</th>
                            <th class="px-4 py-3 font-bold text-right">Transaksi</th>
                            <th class="px-4 py-3 font-bold text-right">Support</th>
                            <th class="px-4 py-3 font-bold text-right">Confidence A→B</th>
                            <th class="px-4 py-3 font-bold text-right">Confidence B→A</th>
                            <th class="px-4 py-3 font-bold text-right">Lift</th>
                            <th class="px-4 py-3 font-bold text-center">Kekuatan</th>
                            <th class="px-4 py-3 font-bold text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <template x-for="(pair, index) in pairs" :key="pair.product_a_id + '-' + pair.product_b_id">
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-4 py-3 text-gray-400 font-semibold" x-text="index + 1"></td>
                                <td class="px-4 py-3">
                                    <p class="font-bold text-gray-800" x-text="pair.product_a_name"></p>
                                    <p class="text-[11px] text-gray-500" x-text="'+ ' + pair.product_b_name"></p>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-gray-700" x-text="pair.times_together"></td>
                                <td class="px-4 py-3 text-right text-gray-700" x-text="pct(pair.support)"></td>
                                <td class="px-4 py-3 text-right">
                                    <span class="font-semibold text-gray-700" x-text="pct(pair.confidence_a_to_b)"></span>
                                    <div class="mt-1 h-1 bg-gray-100 rounded-full overflow-hidden ml-auto w-16">
                                        <div class="h-full bg-indigo-500 rounded-full"
                                            :style="'width:' + Math.min(100, pair.confidence_a_to_b * 100) + '%'"></div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <span class="font-semibold text-gray-700" x-text="pct(pair.confidence_b_to_a)"></span>
                                    <div class="mt-1 h-1 bg-gray-100 rounded-full overflow-hidden ml-auto w-16">
                                        <div class="h-full bg-amber-500 rounded-full"
                                            :style="'width:' + Math.min(100, pair.confidence_b_to_a * 100) + '%'"></div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right font-extrabold text-indigo-700" x-text="num(pair.lift)"></td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold"
                                        :class="liftClass(pair.lift)" x-text="liftLabel(pair.lift)"></span>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <button @click="openApplyModal(pair.product_a_id, pair.product_b_id)"
                                        class="bg-amber-500 hover:bg-amber-600 text-white font-bold text-[11px] px-3 py-1.5 rounded-lg shadow-sm whitespace-nowrap">
                                        🛒 Terapkan ke Kasir
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>


        <!-- MODAL TERAPKAN PAKET KE KASIR -->
        <div x-show="apply.show" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 space-y-5" @click.outside="apply.show = false">
                <div class="flex justify-between items-center border-b border-gray-100 pb-3">
                    <h3 class="font-bold text-gray-800 text-sm">Terapkan Paket ke Kasir</h3>
                    <button @click="apply.show = false" class="text-gray-400 hover:text-gray-600 text-lg">✕</button>
                </div>

                <template x-if="applyPreview">
                    <div class="space-y-4 text-xs">
                        <!-- Dua produk dalam paket -->
                        <div class="grid grid-cols-2 gap-3">
                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                                <p class="text-[10px] font-bold text-gray-400 uppercase">Produk Penopang</p>
                                <p class="font-bold text-gray-800" x-text="apply.fast.product_name"></p>
                                <p class="text-[11px] text-gray-500" x-text="formatRupiah(apply.fast.sell_price)"></p>
                                <p class="text-[11px] font-semibold"
                                    :class="apply.fast.stock_quantity > 0 ? 'text-emerald-700' : 'text-red-600'"
                                    x-text="'Stok: ' + apply.fast.stock_quantity"></p>
                            </div>
                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1">
                                <p class="text-[10px] font-bold text-gray-400 uppercase">Produk Pendamping</p>
                                <p class="font-bold text-gray-800" x-text="apply.slow.product_name"></p>
                                <p class="text-[11px] text-gray-500" x-text="formatRupiah(apply.slow.sell_price)"></p>
                                <p class="text-[11px] font-semibold"
                                    :class="apply.slow.stock_quantity > 0 ? 'text-emerald-700' : 'text-red-600'"
                                    x-text="'Stok: ' + apply.slow.stock_quantity"></p>
                            </div>
                        </div>

                        <!-- Diskon -->
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Diskon Paket (%)</label>
                            <div class="flex gap-2">
                                <input type="number" min="1" max="50" step="1" x-model.number="apply.discountPercent"
                                    class="flex-1 p-2.5 border border-gray-300 rounded-xl outline-none focus:ring-2 focus:ring-indigo-500 text-sm font-bold text-gray-800">
                                <template x-for="d in [5, 10, 15]" :key="d">
                                    <button @click="apply.discountPercent = d"
                                        :class="Number(apply.discountPercent) === d ? 'bg-indigo-600 text-white' : 'bg-white text-gray-600 hover:bg-gray-50'"
                                        class="px-3 border border-gray-300 rounded-xl font-bold" x-text="d + '%'"></button>
                                </template>
                            </div>
                        </div>

                        <!-- Pratinjau harga -->
                        <div class="p-3 bg-indigo-50 rounded-xl border border-indigo-100 space-y-1.5">
                            <div class="flex justify-between text-gray-600">
                                <span>Total Harga Normal:</span>
                                <span class="font-bold text-gray-800" x-text="formatRupiah(applyPreview.normal)"></span>
                            </div>
                            <div class="flex justify-between text-red-600">
                                <span>Potongan Diskon:</span>
                                <span class="font-bold" x-text="'- ' + formatRupiah(applyPreview.discount)"></span>
                            </div>
                            <div class="flex justify-between pt-1.5 border-t border-indigo-100 text-sm font-extrabold">
                                <span class="text-gray-800">Harga Paket:</span>
                                <span class="text-indigo-700" x-text="formatRupiah(applyPreview.promo)"></span>
                            </div>
                            <div class="flex justify-between text-[11px]" x-show="applyPreview.profit !== null">
                                <span class="text-gray-500">Estimasi margin keuntungan:</span>
                                <span class="font-bold"
                                    :class="applyPreview.profit > 0 ? 'text-emerald-700' : 'text-red-600'"
                                    x-text="applyPreview.profit !== null ? formatRupiah(applyPreview.profit) : ''"></span>
                            </div>
                        </div>

                        <!-- Peringatan -->
                        <p class="p-2.5 bg-red-50 border border-red-200 text-red-700 rounded-xl font-semibold"
                            x-show="!applyPreview.inStock">
                            Stok salah satu produk habis, paket tidak bisa diterapkan.
                        </p>
                        <p class="p-2.5 bg-red-50 border border-red-200 text-red-700 rounded-xl font-semibold"
                            x-show="applyPreview.profit !== null && applyPreview.profit <= 0">
                            Diskon terlalu besar, harga paket di bawah modal. Turunkan persentase diskon.
                        </p>
                    </div>
                </template>

                <div class="flex gap-2 pt-2">
                    <button @click="apply.show = false"
                        class="flex-1 py-2.5 border border-gray-300 rounded-xl font-bold text-gray-600 hover:bg-gray-50 text-xs">Batal</button>
                    <button @click="confirmApply()" :disabled="!canApply"
                        class="flex-1 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white rounded-xl font-bold shadow-md text-xs">
                        Terapkan ke Kasir (POS) &rarr;
                    </button>
                </div>
            </div>
        </div>

    </div>

    @push('scripts')
        <script>
            function correlationApp() {
                return {
                    products: [],
                    pairs: [],
                    totalTransactions: 0,
                    loading: false,
                    hasLoaded: false,
                    errorMessage: '',

                    // Modal "Terapkan Paket ke Kasir"
                    apply: {
                        show: false,
                        fast: null,
                        slow: null,
                        discountPercent: 10
                    },

                    filters: {
                        minSupport: 2, // dalam persen
                        minConfidence: 20, // dalam persen
                        minLift: 1,
                        productId: '',
                        limit: 20
                    },

                    manual: {
                        a: '',
                        b: '',
                        loading: false,
                        done: false,
                        error: '',
                        result: null,
                        nameA: '',
                        nameB: ''
                    },

                    async initApp() {
                        await this.fetchProducts();
                        await this.loadCorrelations();
                    },

                    authHeaders() {
                        const token = localStorage.getItem('auth_token');
                        return {
                            'Accept': 'application/json',
                            'Authorization': token ? `Bearer ${token}` : ''
                        };
                    },

                    async fetchProducts() {
                        try {
                            const res = await fetch('/api/v1/products', {
                                headers: this.authHeaders()
                            });
                            const result = await res.json();
                            if (result.success) {
                                this.products = result.data;
                            }
                        } catch (e) {
                            console.error('Gagal mengambil produk:', e);
                        }
                    },

                    // Ambil pesan error dari respons API (termasuk error validasi 422)
                    extractError(result, fallback) {
                        if (result && result.errors) {
                            const first = Object.values(result.errors)[0];
                            if (first && first[0]) return first[0];
                        }
                        return (result && result.message) ? result.message : fallback;
                    },

                    clamp(value, min, max, fallback) {
                        const n = Number(value);
                        if (isNaN(n)) return fallback;
                        return Math.min(max, Math.max(min, n));
                    },

                    async loadCorrelations() {
                        this.loading = true;
                        this.errorMessage = '';

                        const params = new URLSearchParams({
                            min_support: this.clamp(this.filters.minSupport, 0, 100, 2) / 100,
                            min_confidence: this.clamp(this.filters.minConfidence, 0, 100, 20) / 100,
                            min_lift: this.clamp(this.filters.minLift, 0, 1000, 1),
                            limit: Math.round(this.clamp(this.filters.limit, 1, 100, 20))
                        });

                        if (this.filters.productId) {
                            params.append('product_id', this.filters.productId);
                        }

                        try {
                            const res = await fetch('/api/v1/correlations?' + params.toString(), {
                                headers: this.authHeaders()
                            });
                            const result = await res.json();

                            if (res.ok && result.success) {
                                this.pairs = result.data;
                                this.totalTransactions = result.total_transactions;
                            } else {
                                this.pairs = [];
                                this.errorMessage = this.extractError(result, 'Gagal menghitung korelasi produk.');
                            }
                        } catch (e) {
                            console.error('Gagal memuat korelasi:', e);
                            this.pairs = [];
                            this.errorMessage = 'Gagal terhubung ke server.';
                        } finally {
                            this.hasLoaded = true;
                            this.loading = false;
                        }
                    },

                    productName(id) {
                        const p = this.products.find(x => Number(x.product_id) === Number(id));
                        return p ? p.product_name : 'Produk #' + id;
                    },

                    async checkManual() {
                        const a = parseInt(this.manual.a);
                        const b = parseInt(this.manual.b);

                        if (!a || !b) {
                            alert('Pilih Produk A dan Produk B terlebih dahulu.');
                            return;
                        }
                        if (a === b) {
                            alert('Pilih dua produk yang berbeda.');
                            return;
                        }

                        this.manual.loading = true;
                        this.manual.done = false;
                        this.manual.error = '';
                        this.manual.result = null;

                        try {
                            // Ambil semua pasangan yang melibatkan produk A tanpa ambang batas,
                            // lalu cari pasangan dengan produk B.
                            const params = new URLSearchParams({
                                product_id: a,
                                min_support: 0,
                                min_confidence: 0,
                                min_lift: 0,
                                limit: 100
                            });

                            const res = await fetch('/api/v1/correlations?' + params.toString(), {
                                headers: this.authHeaders()
                            });
                            const result = await res.json();

                            if (!(res.ok && result.success)) {
                                this.manual.error = this.extractError(result, 'Gagal memeriksa korelasi.');
                                return;
                            }

                            const pair = (result.data || []).find(p =>
                                (Number(p.product_a_id) === a && Number(p.product_b_id) === b) ||
                                (Number(p.product_a_id) === b && Number(p.product_b_id) === a)
                            );

                            this.manual.nameA = this.productName(a);
                            this.manual.nameB = this.productName(b);

                            if (!pair) {
                                this.manual.result = {
                                    found: false
                                };
                            } else {
                                const aIsFirst = Number(pair.product_a_id) === a;
                                this.manual.result = {
                                    found: true,
                                    times: pair.times_together,
                                    support: pair.support,
                                    lift: pair.lift,
                                    // Confidence dari sudut pandang produk yang dipilih sebagai A
                                    confAB: aIsFirst ? pair.confidence_a_to_b : pair.confidence_b_to_a,
                                    confBA: aIsFirst ? pair.confidence_b_to_a : pair.confidence_a_to_b
                                };
                            }
                        } catch (e) {
                            console.error('Gagal cek manual:', e);
                            this.manual.error = 'Gagal terhubung ke server.';
                        } finally {
                            this.manual.loading = false;
                            this.manual.done = true;
                        }
                    },

// Pratinjau harga paket dari diskon yang dipilih
                    get applyPreview() {
                        const fast = this.apply.fast;
                        const slow = this.apply.slow;
                        if (!fast || !slow) return null;

                        const rate = this.clamp(this.apply.discountPercent, 0, 50, 0) / 100;
                        const normal = Number(fast.sell_price) + Number(slow.sell_price);
                        const discount = Math.round(normal * rate);
                        const promo = normal - discount;

                        const hasBuyPrice = fast.buy_price !== undefined && fast.buy_price !== null &&
                            slow.buy_price !== undefined && slow.buy_price !== null;
                        const profit = hasBuyPrice ?
                            promo - (Number(fast.buy_price) + Number(slow.buy_price)) :
                            null;

                        const inStock = Number(fast.stock_quantity) > 0 && Number(slow.stock_quantity) > 0;

                        return { rate, normal, discount, promo, profit, inStock };
                    },

                    get canApply() {
                        const pv = this.applyPreview;
                        if (!pv) return false;
                        if (!pv.inStock || pv.rate <= 0) return false;
                        if (pv.profit !== null && pv.profit <= 0) return false;
                        return true;
                    },

                    openApplyModal(idA, idB) {
                        const p1 = this.products.find(x => Number(x.product_id) === Number(idA));
                        const p2 = this.products.find(x => Number(x.product_id) === Number(idB));

                        if (!p1 || !p2) {
                            alert('Data produk tidak ditemukan di katalog. Pilih kedua produk terlebih dahulu.');
                            return;
                        }

                        // Produk dengan stok lebih banyak menjadi penopang, satunya pendamping
                        const [fast, slow] = Number(p1.stock_quantity) >= Number(p2.stock_quantity) ?
                            [p1, p2] : [p2, p1];

                        this.apply = {
                            show: true,
                            fast: fast,
                            slow: slow,
                            discountPercent: 10
                        };
                    },

                    // Simpan paket sementara lalu buka halaman Kasir (POS)
                    confirmApply() {
                        if (!this.canApply) return;

                        const pv = this.applyPreview;
                        const fast = this.apply.fast;
                        const slow = this.apply.slow;

                        const bundle = {
                            source: 'korelasi',
                            fast_product: {
                                product_id: fast.product_id,
                                product_name: fast.product_name,
                                sell_price: parseFloat(fast.sell_price),
                                stock: fast.stock_quantity
                            },
                            slow_product: {
                                product_id: slow.product_id,
                                product_name: slow.product_name,
                                sell_price: parseFloat(slow.sell_price),
                                stock: slow.stock_quantity
                            },
                            normal_price: pv.normal,
                            discount_rate: Number((pv.rate * 100).toFixed(2)) + '%',
                            discount_amount: pv.discount,
                            promo_price: pv.promo,
                            estimated_profit: pv.profit
                        };

                        try {
                            sessionStorage.setItem('pos_pending_bundle', JSON.stringify(bundle));
                        } catch (e) {
                            alert('Browser menolak menyimpan data sementara. Paket tidak bisa dikirim ke kasir.');
                            return;
                        }

                        window.location.href = '/admin/pos';
                    },

                    formatRupiah(val) {
                        return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
                    },

                    // Format angka
                    pct(v) {
                        return (Number(v || 0) * 100).toLocaleString('id-ID', {
                            maximumFractionDigits: 1
                        }) + '%';
                    },

                    num(v) {
                        return Number(v || 0).toLocaleString('id-ID', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                    },

                    // Label & warna kekuatan korelasi berdasarkan lift
                    liftLabel(lift) {
                        if (lift >= 2) return 'Kuat';
                        if (lift >= 1.2) return 'Sedang';
                        return 'Lemah';
                    },

                    liftClass(lift) {
                        if (lift >= 2) return 'bg-emerald-100 text-emerald-700 border-emerald-200';
                        if (lift >= 1.2) return 'bg-amber-100 text-amber-700 border-amber-200';
                        return 'bg-slate-100 text-slate-600 border-slate-200';
                    }
                }
            }
        </script>
    @endpush
@endsection