@extends('layouts.app')

@section('content')
<div class="container mx-auto px-4 lg:px-8 py-8"
     x-data="{
         requestModal: false,
         acceptModal: false,
         adjustModal: false,
         modalProduct: null,
         modalBranchId: 1,
         modalBranchName: 'Serdam',
         modalActionType: 'add',
         modalQty: 25,
         modalCurrentStock: 0,
         modalRequestId: null,
         modalRequestNumber: '',
         modalRequestProduct: '',
         modalRequestUnit: 'Unit',
         modalRequestBranch: '',
         modalRequestQty: 25,
         modalUnitCost: 0,
         modalSupplierId: '',
         modalSuppliersList: [],
         requestProductFilter: '',
         openRequestModal(product, branchId, branchName, currentStock) {
             this.modalProduct = product;
             this.modalBranchId = branchId;
             this.modalBranchName = branchName;
             this.modalCurrentStock = currentStock;
             this.modalQty = 25;
             this.requestModal = true;
         },
         openAcceptModal(req, suppliersList, defaultSupplierId, defaultUnitCost) {
             this.modalRequestId = req.id;
             this.modalRequestNumber = req.request_number;
             this.modalRequestProduct = req.product_name;
             this.modalRequestUnit = req.unit;
             this.modalRequestBranch = req.branch_name;
             this.modalRequestQty = req.requested_qty;
             this.modalSuppliersList = suppliersList;
             this.modalSupplierId = defaultSupplierId;
             this.modalUnitCost = defaultUnitCost;
             this.acceptModal = true;
         },
         onSupplierChange() {
             const found = this.modalSuppliersList.find(s => String(s.id) === String(this.modalSupplierId));
             if (found && found.supply_price > 0) {
                 this.modalUnitCost = found.supply_price;
             }
         },
         openAdjustModal(product, branchId, branchName, currentStock, defaultAction = 'add') {
             this.modalProduct = product;
             this.modalBranchId = branchId;
             this.modalBranchName = branchName;
             this.modalActionType = defaultAction;
             this.modalCurrentStock = currentStock;
             this.modalQty = defaultAction === 'set' ? currentStock : 10;
             this.adjustModal = true;
         }
     }">
    
    <!-- 1. BREADCRUMB -->
    <nav class="flex items-center gap-2 text-xs font-semibold text-gray-500 mb-6">
        <a href="{{ route('dashboard') }}" class="hover:text-[#F97316] transition-colors">Dashboard</a>
        <span class="text-gray-400">&gt;</span>
        <span class="text-[#F97316] font-bold">
            {{ $role === 'owner' ? 'Monitoring & Persetujuan Restock 3 Cabang' : 'Monitoring & Pengajuan Restock' }}
        </span>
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
                <span class="px-2.5 py-0.5 rounded-full {{ $role === 'owner' ? 'bg-purple-100 text-purple-700' : 'bg-orange-100 text-[#F97316]' }} font-extrabold text-[11px] uppercase tracking-wider">
                    {{ $role === 'owner' ? 'Owner Stock & Procurement Approval' : 'Admin Stock Request Mode' }}
                </span>
                <span class="text-xs text-gray-400">•</span>
                <span class="text-xs text-gray-500 font-semibold">1 Card = 1 Produk (Serdam • Gajahmada • Kota Baru)</span>
            </div>
            <h1 class="text-2xl md:text-3xl font-black text-gray-900 tracking-tight">
                {{ $role === 'owner' ? 'Monitoring Stok & Persetujuan Restock' : 'Daftar Stok & Pengajuan Restock ke Owner' }}
            </h1>
            <p class="text-xs md:text-sm text-gray-500 mt-1">
                {{ $role === 'owner'
                    ? 'Setujui permintaan restock dari Admin cabang untuk otomatis memesan ke pemasok dan menambah stok cabang.'
                    : 'Pantau stok di 3 cabang dan kirim permintaan restock kepada Owner saat stok cabang menipis.' }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @if($role === 'owner')
                <a href="{{ route('suppliers.index') }}"
                   class="px-4 py-2.5 rounded-xl bg-[#F97316] hover:bg-[#EA580C] text-white font-extrabold text-xs shadow-md shadow-orange-500/20 flex items-center gap-2 transition-all">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span>Beli Stok di Halaman Supplier</span>
                </a>
            @endif
            <a href="{{ route('stock-movements.index') }}" 
               class="px-4 py-2.5 rounded-xl bg-white hover:bg-gray-50 text-gray-800 font-bold text-xs border border-gray-200 shadow-xs flex items-center gap-2 transition-all">
                <svg class="w-4 h-4 text-[#F97316]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <span>Lihat Log Pergerakan Stok</span>
            </a>
        </div>
    </div>

    <!-- 3. METRIC SUMMARY BAR -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-5 mb-8">
        <div class="bg-white p-5 rounded-2xl border border-gray-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Item Produk</p>
                <h3 class="text-2xl font-black text-gray-900 mt-0.5">{{ $totalItems }}</h3>
                <p class="text-[11px] text-gray-500 mt-0.5">Tercatat di katalog</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-orange-50 text-[#F97316] flex items-center justify-center font-bold">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-gray-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Total Unit Tersedia</p>
                <h3 class="text-2xl font-black text-gray-900 mt-0.5">{{ number_format($totalUnits, 0, ',', '.') }}</h3>
                <p class="text-[11px] text-emerald-600 font-bold mt-0.5">Akumulasi 3 Cabang</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-gray-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Peringatan Stok Rendah</p>
                <h3 class="text-2xl font-black text-rose-600 mt-0.5">{{ $lowStockCount }}</h3>
                <p class="text-[11px] text-rose-500 font-semibold mt-0.5">&le; 10 unit di salah satu cabang</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center font-bold">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border {{ $pendingRequestCount > 0 ? 'border-amber-300 bg-amber-50/30' : 'border-gray-200/80' }} shadow-xs flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider">Permintaan Restock</p>
                <h3 class="text-2xl font-black {{ $pendingRequestCount > 0 ? 'text-amber-600' : 'text-gray-900' }} mt-0.5">{{ $pendingRequestCount }}</h3>
                <p class="text-[11px] {{ $pendingRequestCount > 0 ? 'text-amber-700 font-bold' : 'text-gray-500' }} mt-0.5">
                    {{ $pendingRequestCount > 0 ? 'Menunggu Accept Owner' : 'Semua sudah diproses' }}
                </p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
            </div>
        </div>
    </div>

    <!-- 3B. COMPACT RESTOCK REQUEST & PROCUREMENT PANEL -->
    <div class="bg-white rounded-3xl border {{ $pendingRequestCount > 0 ? 'border-amber-300' : 'border-gray-200/80' }} shadow-xs mb-8 overflow-hidden">
        <div class="p-5 md:p-6 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4 bg-gradient-to-r from-amber-50/60 via-white to-white">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase {{ $pendingRequestCount > 0 ? 'bg-amber-500 text-white' : 'bg-gray-100 text-gray-600' }}">
                        {{ $pendingRequestCount }} Pending Request
                    </span>
                    <h2 class="text-base md:text-lg font-black text-gray-900">
                        {{ $role === 'owner' ? 'Daftar Permintaan Restock Admin & Pembelian Supplier' : 'Status Permintaan Restock ke Owner' }}
                    </h2>
                </div>
                <p class="text-xs text-gray-500 mt-0.5">
                    {{ $role === 'owner'
                        ? 'Klik "Accept & Pesan" pada permintaan Admin untuk langsung memesan produk dari supplier dan menambah stok cabang.'
                        : 'Admin melaporkan stok menipis di sini. Stok cabang akan otomatis bertambah setelah di-Accept oleh Owner.' }}
                </p>
            </div>
            <div class="relative w-full sm:w-64 shrink-0">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input type="text" x-model="requestProductFilter"
                       placeholder="Filter nama produk / cabang..."
                       class="w-full pl-8 pr-3 py-1.5 bg-white border border-gray-200 rounded-xl text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-gray-50 text-gray-400 font-bold uppercase text-[10px] border-b border-gray-100">
                        <th class="py-3 px-5">No. Referensi</th>
                        <th class="py-3 px-4">Produk & Cabang</th>
                        <th class="py-3 px-4">Jumlah</th>
                        <th class="py-3 px-4">Supplier & Modal (HPP)</th>
                        <th class="py-3 px-4">Pengaju & Catatan</th>
                        <th class="py-3 px-4">Status</th>
                        @if($role === 'owner')
                            <th class="py-3 px-5 text-right">Keputusan Owner</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($stockRequests as $req)
                        @php
                            $prod = $req->product;
                            $prodSuppliers = $prod && $prod->suppliers->isNotEmpty() ? $prod->suppliers : $suppliers;
                            $supplierPayload = $prodSuppliers->map(fn ($s) => [
                                'id' => $s->id,
                                'name' => $s->name,
                                'code' => $s->code,
                                'supply_price' => (int) ($s->pivot?->supply_price ?: ($prod ? $prod->resolvedCostPrice() : $req->unit_cost)),
                            ])->values()->all();
                            $defaultSupId = $supplierPayload[0]['id'] ?? ($suppliers->first()?->id ?? '');
                            $defaultCost = $supplierPayload[0]['supply_price'] ?? ($prod ? $prod->resolvedCostPrice() : $req->unit_cost);
                            $reqPayload = [
                                'id' => $req->id,
                                'request_number' => $req->request_number,
                                'product_name' => $prod?->name ?? 'Produk',
                                'unit' => $prod?->unit ?? 'Unit',
                                'branch_name' => $req->branch?->name ?? 'Serdam',
                                'requested_qty' => $req->requested_qty,
                            ];
                        @endphp
                        <tr x-show="!requestProductFilter.trim() || {{ Js::from(strtolower(($prod?->name ?? '').' '.($prod?->sku ?? '').' '.($req->branch?->name ?? '').' '.($req->supplier?->name ?? ''))) }}.includes(requestProductFilter.trim().toLowerCase())"
                            class="hover:bg-gray-50/80 transition-colors {{ $req->status === 'pending' ? 'bg-amber-50/20' : '' }}">
                            <td class="py-3.5 px-5 font-mono font-bold text-gray-900">
                                <div>{{ $req->request_number }}</div>
                                <div class="text-[10px] font-sans text-gray-400">{{ $req->created_at?->format('d M Y, H:i') }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-extrabold text-gray-900">{{ $prod?->name ?? '-' }}</div>
                                <div class="text-[11px] text-[#F97316] font-bold">Cabang {{ $req->branch?->name ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-black text-gray-900">
                                {{ number_format($req->approved_qty ?: $req->requested_qty, 0, ',', '.') }} {{ $prod?->unit ?? 'Unit' }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if($req->status === 'completed')
                                    <div class="font-bold text-gray-800">{{ $req->supplier?->name ?? 'Supplier' }}</div>
                                    <div class="text-[11px] text-emerald-700 font-bold">
                                        @ Rp {{ number_format($req->unit_cost, 0, ',', '.') }} • Total Rp {{ number_format($req->total_cost, 0, ',', '.') }}
                                    </div>
                                @else
                                    <div class="text-[11px] text-gray-500">
                                        Est. Modal: Rp {{ number_format($defaultCost, 0, ',', '.') }} / {{ $prod?->unit ?? 'Unit' }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-gray-700">{{ $req->requester?->name ?? 'Admin' }}</div>
                                <div class="text-[11px] text-gray-500 max-w-xs truncate" title="{{ $req->notes }}">{{ $req->notes }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($req->status === 'pending')
                                    <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 font-extrabold text-[10px] uppercase">
                                        Menunggu Owner
                                    </span>
                                @elseif($req->status === 'completed')
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 font-extrabold text-[10px] uppercase">
                                        Disetujui & Stok Masuk
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 font-extrabold text-[10px] uppercase">
                                        Ditolak
                                    </span>
                                @endif
                            </td>
                            @if($role === 'owner')
                                <td class="py-3.5 px-5 text-right">
                                    @if($req->status === 'pending')
                                        <div class="flex items-center justify-end gap-2">
                                            <button type="button"
                                                    @click="openAcceptModal(@js($reqPayload), @js($supplierPayload), @js($defaultSupId), {{ (int) $defaultCost }})"
                                                    class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-[11px] shadow-xs transition-all">
                                                ✓ Accept & Pesan
                                            </button>
                                            <form method="POST" action="{{ route('stock.process-request', $req->id) }}" onsubmit="return confirm('Tolak permintaan restock ini?');">
                                                @csrf
                                                <input type="hidden" name="decision" value="reject">
                                                <button type="submit" class="px-2.5 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px] border border-rose-200 transition-all">
                                                    Tolak
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-[11px] text-gray-400 font-semibold">
                                            Diproses {{ $req->processed_at?->format('d M H:i') }}
                                        </span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $role === 'owner' ? 7 : 6 }}" class="py-8 text-center text-gray-400 text-xs">
                                Belum ada permintaan restock atau riwayat pengadaan stok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. FILTER & SEARCH BAR -->
    <div class="bg-white p-4 rounded-2xl border border-gray-200/80 shadow-xs mb-8 flex flex-col md:flex-row items-center justify-between gap-4">
        <form method="GET" action="{{ route('stock.index') }}" class="flex flex-col sm:flex-row items-center gap-3 w-full md:w-auto flex-1">
            <div class="relative w-full sm:w-80">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </span>
                <input type="text" name="q" value="{{ $search }}" 
                       placeholder="Cari nama produk / SKU..." 
                       class="w-full pl-10 pr-4 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
            </div>

            <select name="category" onchange="this.form.submit()" 
                    class="w-full sm:w-60 px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                <option value="all">Semua Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat['id'] }}" {{ (string)$selectedCategory === (string)$cat['id'] ? 'selected' : '' }}>
                        {{ $cat['name'] }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="px-4 py-2 bg-gray-900 hover:bg-black text-white font-bold text-xs rounded-xl shadow-xs transition-all whitespace-nowrap">
                Filter
            </button>

            @if($search || $selectedCategory !== 'all')
                <a href="{{ route('stock.index') }}" class="text-xs text-gray-500 hover:text-rose-600 font-bold whitespace-nowrap">
                    Reset
                </a>
            @endif
        </form>

        <div class="text-xs text-gray-500 font-semibold self-end md:self-auto">
            Menampilkan <strong class="text-gray-900">{{ count($stockMatrix) }}</strong> kartu produk
        </div>
    </div>

    <!-- 5. 1 CARD = 1 PRODUCT LIST (Grouped by Category -> Product) -->
    <div class="space-y-8">
        @forelse($groupedStocks as $categoryName => $productsList)
            <div class="space-y-4">
                <!-- Category Heading -->
                <div class="flex items-center gap-3 pb-2 border-b border-gray-200">
                    <span class="w-3 h-3 rounded-full bg-[#F97316]"></span>
                    <h2 class="text-lg font-black text-gray-900 tracking-tight">{{ $categoryName }}</h2>
                    <span class="px-2.5 py-0.5 rounded-full bg-gray-100 text-gray-600 font-bold text-[11px]">
                        {{ count($productsList) }} Produk
                    </span>
                </div>

                <!-- Product Stock Cards Grid -->
                <div class="grid grid-cols-1 gap-4">
                    @foreach($productsList as $item)
                        @php
                            $hasAnyLowStock = collect($item['branches'])->contains(fn ($b) => $b['stock'] <= 10);
                        @endphp
                        <div class="bg-white rounded-3xl border {{ $hasAnyLowStock ? 'border-orange-200/80' : 'border-gray-200/80' }} p-5 shadow-xs hover:shadow-md transition-all">
                            <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
                                
                                <!-- Product Info Column -->
                                <div class="flex items-center gap-4 min-w-[280px] max-w-sm">
                                    <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}" 
                                         class="w-16 h-16 rounded-2xl object-cover border border-gray-100 bg-gray-50 shrink-0">
                                    <div>
                                        <div class="flex items-center gap-2 mb-1">
                                            <span class="text-[10px] font-mono font-bold px-1.5 py-0.5 rounded bg-gray-100 text-gray-600">
                                                {{ $item['sku'] }}
                                            </span>
                                            <span class="text-[10px] font-bold text-[#F97316] uppercase">
                                                {{ $item['brand'] }}
                                            </span>
                                        </div>
                                        <h3 class="font-extrabold text-sm text-gray-900 leading-snug">
                                            {{ $item['name'] }}
                                        </h3>
                                        <p class="text-xs font-bold text-gray-700 mt-1">
                                            Jual: Rp {{ number_format($item['price'], 0, ',', '.') }}
                                            <span class="text-gray-400 font-normal">•</span>
                                            <span class="text-emerald-700">Modal: Rp {{ number_format($item['cost_price'], 0, ',', '.') }}</span>
                                        </p>
                                    </div>
                                </div>

                                <!-- Branch Stock Columns -->
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 flex-1 w-full">
                                    @foreach($item['branches'] as $branchStock)
                                        <div class="p-3.5 rounded-2xl bg-gray-50 border {{ $branchStock['stock'] <= 10 ? 'border-rose-200 bg-rose-50/40' : 'border-gray-200/70' }} flex flex-col justify-between">
                                            <div class="flex items-center justify-between text-xs mb-1">
                                                <span class="font-bold text-gray-700">{{ $branchStock['branch_name'] }}</span>
                                                <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold {{ $branchStock['stock'] <= 0 ? 'bg-rose-100 text-rose-800' : ($branchStock['stock'] <= 10 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                                    {{ $branchStock['stock'] }} {{ $item['unit'] }}
                                                </span>
                                            </div>
                                            <div class="flex items-center justify-between">
                                                <p class="text-[11px] font-bold text-[#F97316]">
                                                    Rp {{ number_format($branchStock['price'], 0, ',', '.') }}
                                                </p>
                                                @if(($branchStock['pending_request_qty'] ?? 0) > 0)
                                                    <span class="text-[10px] font-extrabold text-amber-700 bg-amber-100 px-1.5 py-0.5 rounded">
                                                        Pending +{{ $branchStock['pending_request_qty'] }}
                                                    </span>
                                                @endif
                                            </div>

                                            @if($role === 'admin')
                                                <div class="mt-2.5 pt-2 border-t border-gray-200/60">
                                                    <button type="button"
                                                            @click="openRequestModal(@js($item), {{ $branchStock['branch_id'] }}, @js($branchStock['branch_name']), {{ $branchStock['stock'] }})"
                                                            class="w-full py-1.5 px-2.5 rounded-xl {{ $branchStock['stock'] <= 10 ? 'bg-[#F97316] hover:bg-[#EA580C] text-white shadow-xs' : 'bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200' }} font-extrabold text-[11px] transition-all flex items-center justify-center gap-1">
                                                        <span>🔔 Minta Restock ke Owner</span>
                                                    </button>
                                                </div>
                                            @else
                                                <div class="flex items-center justify-between gap-1.5 mt-2 pt-2 border-t border-gray-200/60">
                                                    <span class="text-[10px] text-gray-500 font-semibold">
                                                        Status: {{ $branchStock['stock'] > 10 ? 'Aman' : ($branchStock['stock'] > 0 ? 'Menipis' : 'Habis') }}
                                                    </span>
                                                    <button type="button"
                                                            @click="openAdjustModal(@js($item), {{ $branchStock['branch_id'] }}, @js($branchStock['branch_name']), {{ $branchStock['stock'] }}, 'add')"
                                                            class="px-2 py-1 rounded-lg bg-purple-50 hover:bg-purple-100 text-purple-700 font-extrabold text-[10px] border border-purple-200 transition-colors">
                                                        Sesuaikan
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>

                                <!-- Total Stock Badge -->
                                <div class="text-right shrink-0 lg:min-w-[100px] border-t lg:border-t-0 lg:border-l border-gray-100 pt-3 lg:pt-0 lg:pl-6 w-full lg:w-auto flex lg:flex-col items-center lg:items-end justify-between">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase">Total 3 Cabang</span>
                                    <span class="text-lg font-black text-gray-900 mt-0.5">
                                        {{ $item['total_stock'] }} {{ $item['unit'] }}
                                    </span>
                                </div>

                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="bg-white p-12 rounded-3xl border border-gray-200 text-center space-y-3">
                <p class="text-sm font-bold text-gray-500">Tidak ada produk yang cocok dengan pencarian atau filter kategori.</p>
                <a href="{{ route('stock.index') }}" class="inline-block px-4 py-2 rounded-xl bg-gray-900 text-white font-bold text-xs">
                    Reset Filter
                </a>
            </div>
        @endforelse
    </div>

    <!-- 6A. ADMIN REQUEST RESTOCK MODAL -->
    <div x-show="requestModal" x-cloak 
         class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div @click.away="requestModal = false" 
             class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
            
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
                <div>
                    <h3 class="font-black text-base text-gray-900">Ajukan Permintaan Restock ke Owner</h3>
                    <p class="text-xs text-gray-500" x-text="'Cabang Tujuan: ' + modalBranchName"></p>
                </div>
                <button type="button" @click="requestModal = false" class="text-gray-400 hover:text-gray-600">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('stock.request-restock') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="product_id" :value="modalProduct ? modalProduct.product_id : ''">
                <input type="hidden" name="branch_id" :value="modalBranchId">

                <div class="p-3 bg-orange-50/60 rounded-2xl border border-orange-100 flex items-center gap-3">
                    <img :src="modalProduct ? modalProduct.image : ''" class="w-12 h-12 rounded-xl object-cover bg-white">
                    <div>
                        <p class="font-extrabold text-xs text-gray-900" x-text="modalProduct ? modalProduct.name : ''"></p>
                        <p class="text-[11px] text-rose-600 font-bold mt-0.5" x-text="'Sisa Stok Cabang ' + modalBranchName + ': ' + modalCurrentStock + ' ' + (modalProduct ? modalProduct.unit : '')"></p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Jumlah Unit yang Diminta</label>
                    <input type="number" name="requested_qty" x-model="modalQty" min="1" required 
                           class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-base font-black text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Keterangan untuk Owner</label>
                    <input type="text" name="notes" placeholder="Contoh: Stok gudang menipis, permintaan proyek tinggi" 
                           class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                </div>

                <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                    <button type="button" @click="requestModal = false" class="px-4 py-2 rounded-xl border border-gray-200 text-xs font-bold text-gray-700 hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#F97316] hover:bg-orange-600 text-white font-black text-xs shadow-md shadow-orange-500/20">
                        Kirim Permintaan ke Owner
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 6B. OWNER ACCEPT & ORDER FROM SUPPLIER MODAL -->
    @if($role === 'owner')
        <div x-show="acceptModal" x-cloak 
             class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.away="acceptModal = false" 
                 class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
                
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
                    <div>
                        <span class="text-[10px] font-mono font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded" x-text="modalRequestNumber"></span>
                        <h3 class="font-black text-base text-gray-900 mt-1">Accept Request & Pesan ke Supplier</h3>
                    </div>
                    <button type="button" @click="acceptModal = false" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" :action="'/stock/requests/' + modalRequestId + '/process'" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" value="approve">

                    <div class="p-3.5 bg-gray-50 rounded-2xl border border-gray-200/80 text-xs space-y-1">
                        <div class="flex justify-between">
                            <span class="text-gray-500 font-semibold">Produk:</span>
                            <span class="font-black text-gray-900" x-text="modalRequestProduct"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500 font-semibold">Cabang Tujuan:</span>
                            <span class="font-bold text-[#F97316]" x-text="'Cabang ' + modalRequestBranch"></span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Pilih Pemasok (Supplier)</label>
                        <select name="supplier_id" x-model="modalSupplierId" @change="onSupplierChange()" required
                                class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-bold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                            <template x-for="sup in modalSuppliersList" :key="sup.id">
                                <option :value="sup.id" x-text="sup.name + ' (' + sup.code + ')'"></option>
                            </template>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Jumlah Disetujui</label>
                            <input type="number" name="approved_qty" x-model="modalRequestQty" min="1" required
                                   class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-black text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Harga Modal / Unit (Rp)</label>
                            <input type="number" name="unit_cost" x-model="modalUnitCost" min="1" required
                                   class="w-full px-3.5 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-sm font-black text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                        </div>
                    </div>

                    <div class="p-3 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-center justify-between text-xs">
                        <span class="font-bold text-emerald-800">Total Pembelian Modal:</span>
                        <span class="font-black text-sm text-emerald-900" x-text="'Rp ' + ((Number(modalRequestQty) || 0) * (Number(modalUnitCost) || 0)).toLocaleString('id-ID')"></span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Catatan Owner (Opsional)</label>
                        <input type="text" name="owner_notes" placeholder="Contoh: Dikirim langsung oleh armada supplier"
                               class="w-full px-4 py-2 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-900">
                    </div>

                    <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                        <button type="button" @click="acceptModal = false" class="px-4 py-2 rounded-xl border border-gray-200 text-xs font-bold text-gray-700 hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-md shadow-emerald-600/20">
                            ✓ Accept & Tambah Stok Cabang
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 6C. OWNER DIRECT ADJUSTMENT MODAL -->
        <div x-show="adjustModal" x-cloak 
             class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.away="adjustModal = false" 
                 class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-gray-100">
                
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 mb-4">
                    <div>
                        <h3 class="font-black text-base text-gray-900">Penyesuaian Stok Fisik (Owner)</h3>
                        <p class="text-xs text-gray-500" x-text="'Cabang: ' + modalBranchName"></p>
                    </div>
                    <button type="button" @click="adjustModal = false" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('stock.adjust') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="product_id" :value="modalProduct ? modalProduct.product_id : ''">
                    <input type="hidden" name="branch_id" :value="modalBranchId">

                    <div class="p-3 bg-gray-50 rounded-2xl border border-gray-100 flex items-center gap-3">
                        <img :src="modalProduct ? modalProduct.image : ''" class="w-12 h-12 rounded-xl object-cover bg-white">
                        <div>
                            <p class="font-extrabold text-xs text-gray-900" x-text="modalProduct ? modalProduct.name : ''"></p>
                            <p class="text-[11px] text-gray-500 mt-0.5" x-text="'Stok Saat Ini: ' + modalCurrentStock + ' ' + (modalProduct ? modalProduct.unit : '')"></p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-2">Tindakan</label>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" @click="modalActionType = 'add'" 
                                    :class="modalActionType === 'add' ? 'bg-emerald-600 text-white font-black' : 'bg-gray-100 text-gray-700 font-bold'"
                                    class="py-2 rounded-xl text-xs transition-colors">
                                + Tambah
                            </button>
                            <button type="button" @click="modalActionType = 'subtract'" 
                                    :class="modalActionType === 'subtract' ? 'bg-rose-600 text-white font-black' : 'bg-gray-100 text-gray-700 font-bold'"
                                    class="py-2 rounded-xl text-xs transition-colors">
                                - Kurang
                            </button>
                            <button type="button" @click="modalActionType = 'set'" 
                                    :class="modalActionType === 'set' ? 'bg-gray-900 text-white font-black' : 'bg-gray-100 text-gray-700 font-bold'"
                                    class="py-2 rounded-xl text-xs transition-colors">
                                Ubah Nilai
                            </button>
                        </div>
                        <input type="hidden" name="action_type" :value="modalActionType">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">
                            <span x-text="modalActionType === 'set' ? 'Nilai Stok Baru' : 'Jumlah Penyesuaian'"></span>
                        </label>
                        <input type="number" name="quantity" x-model="modalQty" min="0" required 
                               class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-2xl text-base font-black text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Alasan / Keterangan</label>
                        <input type="text" name="notes" placeholder="Contoh: Koreksi stok opname gudang" 
                               class="w-full px-4 py-2.5 bg-gray-50 border border-gray-200 rounded-xl text-xs font-semibold text-gray-900 focus:outline-none focus:ring-2 focus:ring-[#F97316]">
                    </div>

                    <div class="pt-3 border-t border-gray-100 flex items-center justify-end gap-2">
                        <button type="button" @click="adjustModal = false" class="px-4 py-2 rounded-xl border border-gray-200 text-xs font-bold text-gray-700 hover:bg-gray-50">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-[#F97316] hover:bg-orange-600 text-white font-black text-xs shadow-md shadow-orange-500/20">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

</div>
@endsection
