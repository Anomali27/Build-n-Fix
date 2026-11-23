@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 lg:px-8 py-8"
     x-data="{
         purchaseModal: false,
         modalSupplierId: null,
         modalSupplierName: '',
         purchaseProducts: [],
         purchaseProductSearch: '',
         purchaseProductId: '',
         purchaseBranchId: '{{ $branches->first()?->id ?? 1 }}',
         purchaseQty: 25,
         purchaseUnitCost: 0,
         historyProductSearch: '',
         initialSearch: {{ Js::from($search) }},
         get filteredPurchaseProducts() {
             const q = this.purchaseProductSearch.trim().toLowerCase();
             if (!q) return this.purchaseProducts;
             const tokens = q.split(/\s+/).filter(Boolean);
             return this.purchaseProducts.filter(p => {
                 const text = (p.name + ' ' + (p.sku || '')).toLowerCase();
                 return text.includes(q) || (tokens.length > 0 && tokens.some(t => text.includes(t)));
             });
         },
         openPurchaseModal(supplierId, supplierName, productsList, prefillSearch = '') {
             this.modalSupplierId = supplierId;
             this.modalSupplierName = supplierName;
             this.purchaseProducts = productsList;
             this.purchaseProductSearch = prefillSearch;
             this.purchaseQty = 25;
             const list = this.filteredPurchaseProducts.length > 0 ? this.filteredPurchaseProducts : productsList;
             if (list.length > 0) {
                 this.purchaseProductId = list[0].id;
                 this.purchaseUnitCost = list[0].cost_price;
             } else {
                 this.purchaseProductId = '';
                 this.purchaseUnitCost = 0;
             }
             this.purchaseModal = true;
         },
         onPurchaseSearchInput() {
             const list = this.filteredPurchaseProducts;
             if (list.length > 0 && !list.some(p => String(p.id) === String(this.purchaseProductId))) {
                 this.purchaseProductId = list[0].id;
                 this.purchaseUnitCost = list[0].cost_price;
             }
         },
         onPurchaseProductChange() {
             const found = this.purchaseProducts.find(p => String(p.id) === String(this.purchaseProductId));
             if (found) {
                 this.purchaseUnitCost = found.cost_price;
             }
         }
     }">
    
    <!-- 1. BREADCRUMB -->
    <nav class="flex items-center gap-2 text-xs font-semibold text-gray-500 mb-6">
        <a href="{{ route('dashboard') }}" class="hover:text-[#F97316] transition-colors">Dashboard</a>
        <span class="text-gray-400">&gt;</span>
        <span class="text-[#F97316] font-bold">Pemasok & Pembelian Stok (Suppliers)</span>
    </nav>

    <!-- FLASH MESSAGES -->
    @if(session('success'))
        <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center justify-between">
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center justify-between">
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- 2. PAGE HEADER -->
    <div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="px-2.5 py-0.5 rounded-full {{ $role === 'admin' ? 'bg-emerald-100 text-emerald-800' : 'bg-purple-100 text-purple-800' }} font-extrabold text-[11px] uppercase tracking-wider">
                    {{ $role === 'admin' ? 'Admin Supplier Management' : 'Owner Supplier & Stock Procurement' }}
                </span>
                <span class="text-xs text-gray-400">•</span>
                <span class="text-xs text-gray-500 font-semibold">1 Card = 1 Pemasok (Full Width)</span>
            </div>
            <h1 class="text-2xl md:text-3xl font-black text-gray-900 tracking-tight">
                {{ $role === 'owner' ? 'Pemasok & Pemesanan Stok Produk' : 'Daftar Pemasok & Mitra Material' }}
            </h1>
            <p class="text-xs md:text-sm text-gray-500 mt-1">
                {{ $role === 'owner'
                    ? 'Pesan produk langsung dari pemasok untuk menambah stok cabang dan mencatat harga modal (HPP) produk.'
                    : 'Kelola data kontak distributor, produsen pabrik semen, besi, pipa, cat, dan daftar produk pasokan.' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @if(($pendingRequestsCount ?? 0) > 0)
                <a href="{{ route('stock.index') }}"
                   class="px-4 py-2.5 rounded-2xl bg-amber-100 hover:bg-amber-200 text-amber-900 font-extrabold text-xs border border-amber-300 flex items-center gap-2 transition-all">
                    <span>🔔 {{ $pendingRequestsCount }} Request Restock Admin Menunggu</span>
                </a>
            @endif

            @if($role === 'admin')
                <a href="{{ route('suppliers.create') }}" 
                   class="px-5 py-3 rounded-2xl bg-[#F97316] hover:bg-[#EA580C] text-white font-extrabold text-xs shadow-lg shadow-orange-500/25 flex items-center gap-2 transition-all w-fit shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Tambah Pemasok Baru</span>
                </a>
            @endif
        </div>
    </div>

    <!-- 3. FILTER & SEARCH BAR -->
    <div class="bg-white p-4 rounded-2xl border border-gray-200/80 shadow-xs mb-8 flex flex-col md:flex-row items-center justify-between gap-4">
        <form method="GET" action="{{ route('suppliers.index') }}" class="flex flex-col sm:flex-row items-center gap-3 w-full md:w-auto flex-1">
            <div class="relative w-full sm:w-96">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input type="text" name="q" value="{{ $search }}" 
                       placeholder="Cari produk yang ingin dibeli (misal: batu bata, semen, pipa) atau nama pemasok..." 
                       class="w-full pl-10 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
            </div>

            <select name="status" onchange="this.form.submit()" 
                    class="w-full sm:w-44 px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua Status</option>
                <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Aktif</option>
                <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Non-Aktif</option>
            </select>

            <button type="submit" class="px-4 py-2 bg-gray-900 hover:bg-black text-white font-bold text-xs rounded-xl shadow-xs">
                Cari Supplier / Produk
            </button>

            @if($search !== '' || $status !== 'all')
                <a href="{{ route('suppliers.index') }}" class="text-xs font-bold text-gray-500 hover:text-rose-600">
                    Reset
                </a>
            @endif
        </form>

        <div class="text-xs text-gray-500 font-semibold">
            Menampilkan: <strong class="text-gray-900">{{ count($suppliers) }} Pemasok</strong>
        </div>
    </div>

    <!-- 4. SUPPLIERS LIST (1 COLUMN GRID) -->
    @php
        $allProductsFallback = $allProducts->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku,
            'unit' => $p->unit ?? 'Unit',
            'sell_price' => $p->price,
            'cost_price' => $p->resolvedCostPrice(),
        ])->values()->all();
    @endphp

    <div class="grid grid-cols-1 gap-5 mb-10">
        @forelse($suppliers as $s)
            @php
                $supProducts = $s->products->isNotEmpty()
                    ? $s->products->map(fn ($p) => [
                        'id' => $p->id,
                        'name' => $p->name,
                        'sku' => $p->sku,
                        'unit' => $p->unit ?? 'Unit',
                        'sell_price' => $p->price,
                        'cost_price' => (int) ($p->pivot?->supply_price ?: $p->resolvedCostPrice()),
                    ])->values()->all()
                    : $allProductsFallback;
            @endphp
            <div class="bg-white rounded-3xl border border-gray-200/80 p-6 shadow-xs hover:shadow-md transition-all">
                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-6">
                    <!-- Left: Supplier Profile & Contacts -->
                    <div class="lg:w-1/3 space-y-3">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-1 rounded-lg bg-gray-100 font-mono font-bold text-xs text-gray-700">
                                {{ $s['code'] }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black {{ $s['status'] === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                                {{ strtoupper($s['status']) }}
                            </span>
                            <span class="text-xs font-bold text-amber-500 flex items-center gap-0.5">
                                ★ {{ $s['rating'] ?? 5.0 }}
                            </span>
                        </div>

                        <div>
                            <h2 class="text-lg font-black text-gray-900 hover:text-[#F97316] transition-colors">
                                <a href="{{ route('suppliers.show', $s['id']) }}">{{ $s['name'] }}</a>
                            </h2>
                            <p class="text-xs text-gray-500 font-medium mt-0.5">
                                📍 {{ $s['address'] }} • {{ $s['city'] }}
                            </p>
                        </div>

                        <div class="grid grid-cols-3 gap-3 pt-3 border-t border-gray-100 text-xs">
                            <div>
                                <span class="text-[10px] font-bold text-gray-400 uppercase block">Kontak PIC</span>
                                <span class="font-bold text-gray-800">{{ $s['contact_person'] }}</span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold text-gray-400 uppercase block">Telepon / WA</span>
                                <span class="font-bold text-gray-800">{{ $s['phone'] }}</span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold text-gray-400 uppercase block">Total Belanja</span>
                                <span class="font-black text-emerald-700">
                                    Rp {{ number_format((int) ($s->total_purchase_spend ?? 0), 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Middle: Supplied Products Chips -->
                    @php
                        $searchTokens = array_values(array_filter(preg_split('/\s+/', strtolower(trim($search))) ?: []));
                        $sortedProducts = collect($s['products'] ?? [])->sortByDesc(function ($pItem) use ($search, $searchTokens): int {
                            if (trim($search) === '') {
                                return 0;
                            }
                            $haystack = strtolower($pItem['name'].' '.$pItem['sku'].' '.($pItem['brand'] ?? ''));
                            if (str_contains($haystack, strtolower(trim($search)))) {
                                return 2;
                            }
                            foreach ($searchTokens as $tok) {
                                if (str_contains($haystack, $tok)) {
                                    return 1;
                                }
                            }
                            return 0;
                        })->values();
                    @endphp
                    <div class="lg:flex-1 lg:border-l lg:border-gray-100 lg:pl-6">
                        <div class="flex items-center justify-between mb-2.5">
                            <span class="text-[11px] font-extrabold text-gray-600 uppercase tracking-wider">
                                Daftar Produk yang Disuplai ({{ count($s['products'] ?? []) }} Produk)
                            </span>
                            @if(trim($search) !== '')
                                <span class="text-[10px] font-bold text-[#F97316]">
                                    Hasil pencarian: "{{ $search }}"
                                </span>
                            @endif
                        </div>

                        <div class="flex flex-wrap gap-1.5 max-h-28 overflow-y-auto pr-1">
                            @forelse($sortedProducts as $pItem)
                                @php
                                    $itemCost = (int) ($pItem->pivot?->supply_price ?: $pItem->resolvedCostPrice());
                                    $haystack = strtolower($pItem['name'].' '.$pItem['sku'].' '.($pItem['brand'] ?? ''));
                                    $isMatched = trim($search) !== '' && (
                                        str_contains($haystack, strtolower(trim($search))) ||
                                        collect($searchTokens)->contains(fn ($tok) => str_contains($haystack, $tok))
                                    );
                                @endphp
                                <span @if($role === 'owner')
                                          @click="openPurchaseModal({{ $s->id }}, @js($s->name), @js($supProducts), @js($pItem['name']))"
                                          title="Klik untuk langsung memesan produk ini"
                                      @endif
                                      class="px-2.5 py-1 rounded-xl border text-[11px] font-bold transition-all {{ $role === 'owner' ? 'cursor-pointer hover:border-[#F97316]' : '' }} {{ $isMatched ? 'bg-[#F97316] text-white border-[#F97316] shadow-xs' : 'bg-orange-50/70 border-orange-100 text-gray-800' }}">
                                    📦 {{ $pItem['name'] }}
                                    <span class="{{ $isMatched ? 'text-orange-100' : 'text-emerald-700' }} font-extrabold">
                                        (Modal Rp {{ number_format($itemCost, 0, ',', '.') }})
                                    </span>
                                </span>
                            @empty
                                <span class="text-[11px] text-gray-400 italic">Tidak ada produk.</span>
                            @endforelse
                        </div>
                    </div>

                    <!-- Right: Action Buttons -->
                    <div class="lg:w-52 shrink-0 flex flex-row lg:flex-col items-center lg:items-stretch justify-between lg:justify-center gap-2.5 pt-4 lg:pt-0 border-t lg:border-t-0 lg:border-l border-gray-100 lg:pl-6">
                        @if($role === 'owner')
                            <button type="button"
                                    @click="openPurchaseModal({{ $s->id }}, @js($s->name), @js($supProducts), initialSearch)"
                                    class="px-4 py-2.5 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-extrabold text-xs shadow-md shadow-orange-500/20 flex items-center justify-center gap-1.5 transition-all">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                <span>Pesan / Beli Stok</span>
                            </button>
                        @endif

                        <a href="{{ route('suppliers.show', $s['id']) }}" 
                           class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-800 font-bold text-xs text-center transition-colors">
                            Lihat Detail & Produk &rarr;
                        </a>

                        @if($role === 'admin')
                            <div class="flex items-center gap-2">
                                <a href="{{ route('suppliers.edit', $s['id']) }}" 
                                   class="flex-1 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold text-xs border border-amber-200 text-center transition-colors">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('suppliers.destroy', $s['id']) }}" onsubmit="return confirm('Hapus pemasok ini?');" class="flex-1">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-full py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-xs border border-rose-200 transition-colors">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white p-12 rounded-3xl border border-gray-200 text-center space-y-3">
                <p class="text-sm font-bold text-gray-500">Tidak ada pemasok yang cocok.</p>
                <a href="{{ route('suppliers.index') }}" class="inline-block px-4 py-2 rounded-xl bg-gray-900 text-white font-bold text-xs">
                    Reset Filter
                </a>
            </div>
        @endforelse
    </div>

    <!-- 5. RECENT SUPPLIER PURCHASES TABLE (COMPACT OVERVIEW) -->
    <div class="bg-white rounded-3xl border border-gray-200/80 shadow-xs overflow-hidden">
        <div class="p-6 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="font-black text-base text-gray-900">Riwayat Pembelian Stok dari Supplier Terbaru</h3>
                <p class="text-xs text-gray-500 mt-0.5">Catatan pemesanan produk oleh Owner beserta harga modal (HPP) dan cabang penerima</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative w-full sm:w-64">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input type="text" x-model="historyProductSearch"
                           placeholder="Filter nama produk di riwayat..."
                           class="w-full pl-8 pr-3 py-1.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                </div>
                <a href="{{ route('stock.index') }}" class="text-xs font-bold text-[#F97316] hover:underline whitespace-nowrap">
                    Buka Halaman Stok & Request &rarr;
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-gray-50 text-gray-400 font-bold uppercase text-[10px] border-b border-gray-100">
                        <th class="py-3.5 px-6">No. PO / Request</th>
                        <th class="py-3.5 px-4">Pemasok (Supplier)</th>
                        <th class="py-3.5 px-4">Produk & Cabang</th>
                        <th class="py-3.5 px-4 text-center">Qty Masuk</th>
                        <th class="py-3.5 px-4 text-right">Harga Beli / Unit</th>
                        <th class="py-3.5 px-6 text-right">Total Modal Belanja</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($recentPurchases as $po)
                        <tr x-show="!historyProductSearch.trim() || {{ Js::from(strtolower(($po->product?->name ?? '').' '.($po->product?->sku ?? '').' '.($po->supplier?->name ?? ''))) }}.includes(historyProductSearch.trim().toLowerCase())"
                            class="hover:bg-gray-50/80 transition-colors">
                            <td class="py-3.5 px-6 font-mono font-bold text-gray-900">
                                <div>{{ $po->request_number }}</div>
                                <div class="text-[10px] font-sans text-gray-400">{{ $po->processed_at?->format('d M Y, H:i') }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-bold text-gray-800">
                                {{ $po->supplier?->name ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-extrabold text-gray-900">{{ $po->product?->name ?? '-' }}</div>
                                <div class="text-[11px] text-[#F97316] font-bold">Cabang {{ $po->branch?->name ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-black text-emerald-700">
                                +{{ number_format($po->approved_qty ?: $po->requested_qty, 0, ',', '.') }} {{ $po->product?->unit ?? 'Unit' }}
                            </td>
                            <td class="py-3.5 px-4 text-right font-semibold text-gray-700">
                                Rp {{ number_format($po->unit_cost, 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-6 text-right font-black text-gray-900">
                                Rp {{ number_format($po->total_cost, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-gray-400 text-xs">
                                Belum ada transaksi pembelian stok ke supplier.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 6. OWNER PURCHASE PRODUCT FROM SUPPLIER MODAL -->
    @if($role === 'owner')
        <div x-show="purchaseModal" x-cloak 
             class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.away="purchaseModal = false" 
                 class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
                
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded bg-orange-100 text-[#F97316]">Purchase Order Supplier</span>
                        <h3 class="font-black text-base text-gray-900 mt-1" x-text="'Pesan Stok dari ' + modalSupplierName"></h3>
                    </div>
                    <button type="button" @click="purchaseModal = false" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" :action="'/suppliers/' + modalSupplierId + '/purchase'" class="space-y-4">
                    @csrf
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-bold text-gray-700 uppercase">Pilih Produk yang Dipesan</label>
                            <span class="text-[11px] font-semibold text-gray-400" x-text="filteredPurchaseProducts.length + ' produk cocok'"></span>
                        </div>
                        <div class="relative mb-2">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </span>
                            <input type="text"
                                   x-model="purchaseProductSearch"
                                   @input="onPurchaseSearchInput()"
                                   placeholder="Ketik filter nama produk / SKU (misal: Semen, Pipa)..."
                                   class="w-full pl-9 pr-8 py-2 bg-orange-50/50 border border-orange-200 rounded-xl text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                            <button type="button"
                                    x-show="purchaseProductSearch.length > 0"
                                    @click="purchaseProductSearch = ''; onPurchaseSearchInput()"
                                    class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-gray-400 hover:text-gray-600 text-xs font-bold">
                                &times;
                            </button>
                        </div>
                        <select name="product_id" x-model="purchaseProductId" @change="onPurchaseProductChange()" required
                                class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                            <template x-for="prod in filteredPurchaseProducts" :key="prod.id">
                                <option :value="prod.id" x-text="prod.name + ' (' + prod.sku + ') — Jual: Rp ' + Number(prod.sell_price).toLocaleString('id-ID')"></option>
                            </template>
                        </select>
                        <p x-show="filteredPurchaseProducts.length === 0" class="text-[11px] text-rose-600 font-bold mt-1">
                            Tidak ada produk yang cocok dengan pencarian tersebut.
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Cabang Penerima Stok</label>
                        <select name="branch_id" x-model="purchaseBranchId" required
                                class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}">Cabang {{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Jumlah Pesan (Qty)</label>
                            <input type="number" name="quantity" x-model="purchaseQty" min="1" required
                                   class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-black text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Harga Beli / Unit (Rp)</label>
                            <input type="number" name="unit_cost" x-model="purchaseUnitCost" min="1" required
                                   class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-black text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                        </div>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center justify-between text-xs">
                        <span class="font-bold text-emerald-800">Total Modal Pembelian:</span>
                        <span class="font-black text-sm text-emerald-900" x-text="'Rp ' + ((Number(purchaseQty) || 0) * (Number(purchaseUnitCost) || 0)).toLocaleString('id-ID')"></span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Catatan Pembelian (Opsional)</label>
                        <input type="text" name="notes" placeholder="Contoh: Pengiriman PO reguler bulanan"
                               class="w-full px-4 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-900">
                    </div>

                    <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                        <button type="button" @click="purchaseModal = false" class="px-4 py-2 rounded-xl border border-gray-200 text-xs font-bold text-gray-700 hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#F97316] hover:bg-orange-600 text-white font-black text-xs shadow-md shadow-orange-500/20">
                            Beli & Tambah Stok Cabang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

</div>
@endsection
