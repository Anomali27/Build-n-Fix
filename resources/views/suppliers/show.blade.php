@extends('layouts.app')

@section('content')
@php
    $suppliedPayload = $suppliedProducts->isNotEmpty()
        ? $suppliedProducts->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku,
            'unit' => $p->unit ?? 'Unit',
            'sell_price' => $p->price,
            'cost_price' => (int) ($p->pivot?->supply_price ?: $p->resolvedCostPrice()),
        ])->values()->all()
        : $allProducts->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku,
            'unit' => $p->unit ?? 'Unit',
            'sell_price' => $p->price,
            'cost_price' => $p->resolvedCostPrice(),
        ])->values()->all();
@endphp

<div class="container mx-auto px-4 lg:px-8 py-8"
     x-data="{
         assignModal: false,
         purchaseModal: false,
         purchaseProducts: @js($suppliedPayload),
         purchaseProductSearch: '',
         purchaseProductId: '{{ $suppliedPayload[0]['id'] ?? '' }}',
         purchaseBranchId: '{{ $branches->first()?->id ?? 1 }}',
         purchaseQty: 25,
         purchaseUnitCost: {{ (int) ($suppliedPayload[0]['cost_price'] ?? 0) }},
         assignProductSearch: '',
         historyProductSearch: '',
         get filteredPurchaseProducts() {
             const q = this.purchaseProductSearch.trim().toLowerCase();
             if (!q) return this.purchaseProducts;
             return this.purchaseProducts.filter(p =>
                 p.name.toLowerCase().includes(q) ||
                 (p.sku && p.sku.toLowerCase().includes(q))
             );
         },
         openPurchaseForProduct(productId, costPrice) {
             this.purchaseProductSearch = '';
             this.purchaseProductId = productId;
             this.purchaseUnitCost = costPrice;
             this.purchaseQty = 25;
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
    
    <!-- Breadcrumb -->
    <nav class="flex items-center gap-2 text-xs font-semibold text-gray-500 mb-6">
        <a href="{{ route('dashboard') }}" class="hover:text-[#F97316] transition-colors">Dashboard</a>
        <span class="text-gray-400">&gt;</span>
        <a href="{{ route('suppliers.index') }}" class="hover:text-[#F97316] transition-colors">Pemasok</a>
        <span class="text-gray-400">&gt;</span>
        <span class="text-[#F97316] font-bold">{{ $supplier['name'] }}</span>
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

    <!-- Top Supplier Profile Card -->
    <div class="bg-white rounded-3xl border border-gray-200/80 p-6 md:p-8 shadow-xs mb-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <span class="font-mono font-bold text-xs bg-gray-100 text-gray-700 px-2.5 py-1 rounded-lg">
                        {{ $supplier['code'] }}
                    </span>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black {{ $supplier['status'] === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-600' }}">
                        {{ strtoupper($supplier['status']) }}
                    </span>
                </div>
                <h1 class="text-2xl md:text-3xl font-black text-gray-900">{{ $supplier['name'] }}</h1>
                <p class="text-xs md:text-sm text-gray-500 mt-1">📍 {{ $supplier['address'] }} • Kota {{ $supplier['city'] }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                @if($role === 'admin')
                    <a href="{{ route('suppliers.edit', $supplier['id']) }}" 
                       class="px-4 py-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold text-xs border border-amber-200 transition-colors">
                        Edit Pemasok
                    </a>
                @endif

                @if($role === 'owner')
                    <button type="button" @click="purchaseModal = true"
                            class="px-5 py-2.5 rounded-xl bg-[#F97316] hover:bg-orange-600 text-white font-extrabold text-xs shadow-md shadow-orange-500/20 flex items-center gap-2 transition-all">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span>Pesan / Beli Stok Produk</span>
                    </button>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-5 gap-4 mt-6 pt-6 border-t border-gray-100 text-xs">
            <div>
                <span class="text-[10px] font-bold text-gray-400 uppercase block">PIC / Kontak</span>
                <span class="font-bold text-gray-800 text-sm mt-0.5 block">{{ $supplier['contact_person'] }}</span>
            </div>
            <div>
                <span class="text-[10px] font-bold text-gray-400 uppercase block">No. HP / WhatsApp</span>
                <span class="font-bold text-gray-800 text-sm mt-0.5 block">{{ $supplier['phone'] }}</span>
            </div>
            <div>
                <span class="text-[10px] font-bold text-gray-400 uppercase block">Email</span>
                <span class="font-bold text-gray-800 text-sm mt-0.5 block">{{ $supplier['email'] }}</span>
            </div>
            <div>
                <span class="text-[10px] font-bold text-gray-400 uppercase block">Total Produk Disuplai</span>
                <span class="font-black text-[#F97316] text-sm mt-0.5 block">{{ count($suppliedProducts) }} Produk</span>
            </div>
            <div>
                <span class="text-[10px] font-bold text-gray-400 uppercase block">Total Belanja Modal</span>
                <span class="font-black text-emerald-700 text-sm mt-0.5 block">
                    Rp {{ number_format($totalSupplierSpend ?? 0, 0, ',', '.') }}
                </span>
            </div>
        </div>
    </div>

    <!-- Supplied Products Section (1 Column Grid) -->
    <div class="bg-white rounded-3xl border border-gray-200/80 p-6 md:p-8 shadow-xs mb-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h2 class="text-lg font-black text-gray-900">Katalog Produk yang Disuplai ({{ count($suppliedProducts) }} Produk)</h2>
                <p class="text-xs text-gray-500">Daftar material konstruksi yang didistribusikan oleh {{ $supplier['name'] }} beserta harga modal dan estimasi laba bersih</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3.5">
            @forelse($suppliedProducts as $p)
                @php
                    $rawImage = $p->image ?? '';
                    $imgUrl = $rawImage !== ''
                        ? (\Illuminate\Support\Str::startsWith($rawImage, ['http://', 'https://']) ? $rawImage : asset($rawImage))
                        : null;
                    $costPrice = (int) ($p->pivot?->supply_price ?: $p->resolvedCostPrice());
                    $profitPerUnit = max(0, (int) $p->price - $costPrice);
                @endphp
                <div class="p-4 rounded-2xl bg-gray-50 border border-gray-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-white hover:border-[#F97316]/30 transition-all shadow-xs">
                    <div class="flex items-center gap-4">
                        @if($imgUrl)
                            <img src="{{ $imgUrl }}" alt="{{ $p->name }}" class="w-14 h-14 rounded-xl object-cover bg-white border border-gray-100 shrink-0">
                        @else
                            <div class="w-14 h-14 rounded-xl bg-white border border-gray-100 shrink-0 flex items-center justify-center text-[10px] font-bold text-gray-400">
                                Produk
                            </div>
                        @endif
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded bg-white border border-gray-200 text-gray-600">{{ $p->sku }}</span>
                                <span class="text-[10px] font-bold text-[#F97316] uppercase">{{ $p->brand ?? 'Build n Fix' }}</span>
                            </div>
                            <h4 class="font-extrabold text-sm text-gray-900 mt-0.5">{{ $p->name }}</h4>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between sm:justify-end gap-4 sm:gap-6 pt-3 sm:pt-0 border-t sm:border-t-0 border-gray-200/60">
                        <div class="text-left sm:text-right text-xs">
                            <p class="font-black text-gray-900">
                                Harga Jual: Rp {{ number_format($p->price, 0, ',', '.') }} <span class="font-normal text-gray-400">/ {{ $p->unit ?? 'Unit' }}</span>
                            </p>
                            <p class="text-[11px] font-bold text-emerald-700 mt-0.5">
                                Modal Supplier: Rp {{ number_format($costPrice, 0, ',', '.') }} • Laba Bersih: +Rp {{ number_format($profitPerUnit, 0, ',', '.') }}
                            </p>
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('products.show', $p->slug) }}" class="px-3 py-1.5 rounded-xl bg-white hover:bg-gray-100 border border-gray-200 text-[11px] font-bold text-gray-700 transition-colors">
                                Detail Produk
                            </a>
                            @if($role === 'owner')
                                <button type="button"
                                        @click="openPurchaseForProduct({{ $p->id }}, {{ $costPrice }})"
                                        class="px-3.5 py-1.5 rounded-xl bg-[#F97316] hover:bg-orange-600 text-white font-extrabold text-[11px] shadow-xs transition-colors">
                                    + Pesan Produk Ini
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-gray-400 text-xs">
                    Belum ada produk pada pemasok ini.
                </div>
            @endforelse
        </div>
    </div>

    <!-- Purchase History for this Supplier -->
    <div class="bg-white rounded-3xl border border-gray-200/80 shadow-xs overflow-hidden">
        <div class="p-6 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="font-black text-base text-gray-900">Riwayat Pembelian Stok dari {{ $supplier['name'] }}</h3>
                <p class="text-xs text-gray-500 mt-0.5">Daftar pengadaan stok cabang dari pemasok ini</p>
            </div>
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
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-gray-50 text-gray-400 font-bold uppercase text-[10px] border-b border-gray-100">
                        <th class="py-3.5 px-6">No. PO / Request</th>
                        <th class="py-3.5 px-4">Produk</th>
                        <th class="py-3.5 px-4">Cabang Penerima</th>
                        <th class="py-3.5 px-4 text-center">Jumlah</th>
                        <th class="py-3.5 px-4 text-right">Harga Modal / Unit</th>
                        <th class="py-3.5 px-6 text-right">Total Pembelian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($purchaseHistory ?? [] as $po)
                        <tr x-show="!historyProductSearch.trim() || {{ Js::from(strtolower(($po->product?->name ?? '').' '.($po->product?->sku ?? ''))) }}.includes(historyProductSearch.trim().toLowerCase())"
                            class="hover:bg-gray-50/80 transition-colors">
                            <td class="py-3.5 px-6 font-mono font-bold text-gray-900">
                                <div>{{ $po->request_number }}</div>
                                <div class="text-[10px] font-sans text-gray-400">{{ $po->processed_at?->format('d M Y, H:i') }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-extrabold text-gray-900">
                                {{ $po->product?->name ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 font-bold text-[#F97316]">
                                Cabang {{ $po->branch?->name ?? '-' }}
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
                                Belum ada riwayat pembelian stok dari pemasok ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Owner Purchase Modal -->
    @if($role === 'owner')
        <div x-show="purchaseModal" x-cloak 
             class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.away="purchaseModal = false" 
                 class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded bg-orange-100 text-[#F97316]">Purchase Order Supplier</span>
                        <h3 class="font-black text-base text-gray-900 mt-1">Pesan Stok dari {{ $supplier['name'] }}</h3>
                    </div>
                    <button type="button" @click="purchaseModal = false" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('suppliers.purchase', $supplier['id']) }}" class="space-y-4">
                    @csrf
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-xs font-bold text-gray-700 uppercase">Pilih Produk</label>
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
                                   placeholder="Ketik filter nama produk / SKU..."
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
                        <input type="text" name="notes" placeholder="Contoh: Pengiriman PO reguler"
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

    <!-- Assign Modal -->
    <div x-show="assignModal" x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="assignModal = false" 
             class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
                <h3 class="font-black text-base text-gray-900">Hubungkan Produk ke Pemasok</h3>
                <button type="button" @click="assignModal = false" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('suppliers.assign-product', $supplier['id']) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Pilih Produk</label>
                    <div class="relative mb-2">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </span>
                        <input type="text"
                               x-model="assignProductSearch"
                               placeholder="Cari nama produk / SKU di katalog..."
                               class="w-full pl-9 pr-3 py-2 bg-orange-50/50 border border-orange-200 rounded-xl text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                    </div>
                    <select name="product_id" required 
                            class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                        <option value="">-- Pilih Produk --</option>
                        @foreach($allProducts as $ap)
                            <option value="{{ $ap['id'] }}"
                                    x-show="!assignProductSearch.trim() || {{ Js::from(strtolower($ap['name'].' '.$ap['sku'])) }}.includes(assignProductSearch.trim().toLowerCase())">
                                {{ $ap['name'] }} ({{ $ap['sku'] }}) — Jual: Rp {{ number_format($ap['price'], 0, ',', '.') }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Harga Modal Pasokan / Unit (Opsional)</label>
                    <input type="number" name="supply_price" min="0" placeholder="Kosongkan untuk gunakan estimasi modal default"
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-900">
                </div>

                <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                    <button type="button" @click="assignModal = false" class="px-4 py-2 rounded-xl border border-gray-200 text-xs font-bold text-gray-700 hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#F97316] hover:bg-orange-600 text-white font-black text-xs shadow-md shadow-orange-500/20">
                        Hubungkan Produk
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
