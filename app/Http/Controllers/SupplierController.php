<?php

namespace App\Http\Controllers;

use App\Http\Requests\Supplier\AssignProductRequest;
use App\Http\Requests\Supplier\PurchaseProductRequest;
use App\Http\Requests\Supplier\StoreSupplierRequest;
use App\Http\Requests\Supplier\UpdateSupplierRequest;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockProcurement;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $role = auth()->user()?->role ?? 'customer';

        if (! in_array($role, ['admin', 'owner'], true)) {
            return redirect()->route('products.index');
        }

        $search = (string) $request->get('q', '');
        $status = (string) $request->get('status', 'all');

        $suppliers = Supplier::query()
            ->with(['products' => fn ($query) => $query->orderBy('name')])
            ->withCount(['stockProcurements as completed_purchases_count' => fn ($query) => $query->where('status', StockProcurement::STATUS_COMPLETED)])
            ->withSum(['stockProcurements as total_purchase_spend' => fn ($query) => $query->where('status', StockProcurement::STATUS_COMPLETED)], 'total_cost')
            ->when(in_array($status, ['active', 'inactive'], true), fn ($query) => $query->where('status', $status))
            ->search($search)
            ->orderBy('id')
            ->get();

        $allProducts = Product::query()->orderBy('name')->get();
        $branches = Branch::query()->orderBy('id')->get();

        $recentPurchases = StockProcurement::query()
            ->with(['product', 'branch', 'supplier', 'requester', 'processor'])
            ->where('status', StockProcurement::STATUS_COMPLETED)
            ->orderByDesc('processed_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $pendingRequestsCount = StockProcurement::query()->pending()->count();

        return view('suppliers.index', [
            'role' => $role,
            'suppliers' => $suppliers,
            'search' => $search,
            'status' => $status,
            'totalCount' => Supplier::count(),
            'allProducts' => $allProducts,
            'branches' => $branches,
            'recentPurchases' => $recentPurchases,
            'pendingRequestsCount' => $pendingRequestsCount,
        ]);
    }

    public function create(): View|RedirectResponse
    {
        $role = auth()->user()?->role ?? 'customer';
        if ($role !== 'admin') {
            return redirect()->route('suppliers.index')->with('error', 'Hanya Admin yang dapat menambah pemasok.');
        }

        $products = Product::query()->orderBy('name')->get();

        return view('suppliers.create', [
            'role' => $role,
            'products' => $products,
        ]);
    }

    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $supplier = DB::transaction(function () use ($validated): Supplier {
            $code = trim((string) ($validated['code'] ?? ''));
            if ($code === '') {
                $code = $this->generateUniqueCode();
            }

            $created = Supplier::create([
                'code' => $code,
                'name' => trim($validated['name']),
                'contact_person' => trim($validated['contact_person']),
                'phone' => trim($validated['phone']),
                'email' => $validated['email'] ?? null,
                'city' => ($validated['city'] ?? '') !== '' ? trim((string) $validated['city']) : 'Pontianak',
                'address' => $validated['address'] ?? null,
                'status' => $validated['status'] ?? 'active',
                'rating' => 5.0,
            ]);

            $productIds = array_map('intval', (array) ($validated['product_ids'] ?? []));
            if ($productIds !== []) {
                $created->products()->sync($productIds);
            }

            return $created;
        });

        return redirect()->route('suppliers.index')
            ->with('success', 'Pemasok "'.$supplier->name.'" berhasil ditambahkan.');
    }

    public function show(int|string $id): View|RedirectResponse
    {
        $role = auth()->user()?->role ?? 'customer';

        if (! in_array($role, ['admin', 'owner'], true)) {
            return redirect()->route('products.index');
        }

        $supplier = Supplier::findByIdentifier($id);

        if (! $supplier) {
            return redirect()->route('suppliers.index')->with('error', 'Pemasok tidak ditemukan.');
        }

        $supplier->load(['products' => fn ($query) => $query->orderBy('name')]);
        $allProducts = Product::query()->orderBy('name')->get();
        $branches = Branch::query()->orderBy('id')->get();

        $purchaseHistory = StockProcurement::query()
            ->with(['product', 'branch', 'requester', 'processor'])
            ->where('supplier_id', $supplier->id)
            ->where('status', StockProcurement::STATUS_COMPLETED)
            ->orderByDesc('processed_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $totalSupplierSpend = (int) StockProcurement::query()
            ->where('supplier_id', $supplier->id)
            ->where('status', StockProcurement::STATUS_COMPLETED)
            ->sum('total_cost');

        return view('suppliers.show', [
            'role' => $role,
            'supplier' => $supplier,
            'suppliedProducts' => $supplier->products,
            'allProducts' => $allProducts,
            'branches' => $branches,
            'purchaseHistory' => $purchaseHistory,
            'totalSupplierSpend' => $totalSupplierSpend,
        ]);
    }

    public function edit(int|string $id): View|RedirectResponse
    {
        $role = auth()->user()?->role ?? 'customer';
        if ($role !== 'admin') {
            return redirect()->route('suppliers.index')->with('error', 'Hanya Admin yang dapat mengedit pemasok.');
        }

        $supplier = Supplier::findByIdentifier($id);

        if (! $supplier) {
            return redirect()->route('suppliers.index')->with('error', 'Pemasok tidak ditemukan.');
        }

        $supplier->load('products');
        $products = Product::query()->orderBy('name')->get();

        return view('suppliers.edit', [
            'role' => $role,
            'supplier' => $supplier,
            'products' => $products,
        ]);
    }

    public function update(UpdateSupplierRequest $request, int|string $id): RedirectResponse
    {
        $supplier = Supplier::findByIdentifier($id);

        if (! $supplier) {
            return redirect()->route('suppliers.index')->with('error', 'Gagal memperbarui pemasok.');
        }

        $validated = $request->validated();

        DB::transaction(function () use ($supplier, $validated, $request): void {
            $updateData = [
                'name' => trim($validated['name']),
                'contact_person' => trim($validated['contact_person']),
                'phone' => trim($validated['phone']),
                'email' => $validated['email'] ?? null,
                'city' => ($validated['city'] ?? '') !== '' ? trim((string) $validated['city']) : $supplier->city,
                'address' => $validated['address'] ?? $supplier->address,
                'status' => $validated['status'] ?? $supplier->status,
            ];

            if (($validated['code'] ?? '') !== '') {
                $updateData['code'] = trim((string) $validated['code']);
            }

            $supplier->update($updateData);

            if ($request->has('product_ids')) {
                $productIds = array_map('intval', (array) ($validated['product_ids'] ?? []));
                $supplier->products()->sync($productIds);
            }
        });

        return redirect()->route('suppliers.index')
            ->with('success', 'Pemasok "'.$supplier->name.'" berhasil diperbarui.');
    }

    public function destroy(int|string $id): RedirectResponse
    {
        $role = auth()->user()?->role ?? 'customer';
        if ($role !== 'admin') {
            return redirect()->route('suppliers.index')->with('error', 'Hanya Admin yang dapat menghapus pemasok.');
        }

        $supplier = Supplier::findByIdentifier($id);
        if (! $supplier) {
            return redirect()->route('suppliers.index')->with('error', 'Gagal menghapus pemasok.');
        }

        $supplier->delete();

        return redirect()->route('suppliers.index')
            ->with('success', 'Pemasok berhasil dihapus.');
    }

    public function assignProduct(AssignProductRequest $request, int|string $id): RedirectResponse
    {
        $supplier = Supplier::findByIdentifier($id);
        if (! $supplier) {
            return redirect()->route('suppliers.index')->with('error', 'Pemasok tidak ditemukan.');
        }

        $validated = $request->validated();
        $product = Product::findOrFail((int) $validated['product_id']);
        $supplyPrice = isset($validated['supply_price']) && (int) $validated['supply_price'] > 0
            ? (int) $validated['supply_price']
            : $product->resolvedCostPrice();

        $supplier->products()->syncWithoutDetaching([
            $product->id => ['supply_price' => $supplyPrice],
        ]);

        return redirect()->back()->with('success', 'Produk "'.$product->name.'" berhasil ditambahkan ke daftar pasokan pemasok.');
    }

    public function purchase(PurchaseProductRequest $request, int|string $id): RedirectResponse
    {
        $supplier = Supplier::findByIdentifier($id);
        if (! $supplier) {
            return redirect()->route('suppliers.index')->with('error', 'Pemasok tidak ditemukan.');
        }

        $validated = $request->validated();
        $product = Product::findOrFail((int) $validated['product_id']);
        $branch = Branch::findOrFail((int) $validated['branch_id']);
        $qty = (int) $validated['quantity'];
        $unitCost = (int) $validated['unit_cost'];
        $totalCost = $qty * $unitCost;
        $notes = trim((string) ($validated['notes'] ?? ''));
        $ownerUser = $request->user();

        $result = DB::transaction(function () use (
            $supplier,
            $product,
            $branch,
            $qty,
            $unitCost,
            $totalCost,
            $notes,
            $ownerUser
        ): array {
            $procurement = StockProcurement::create([
                'request_number' => 'TMP-'.Str::uuid()->toString(),
                'product_id' => $product->id,
                'branch_id' => $branch->id,
                'supplier_id' => $supplier->id,
                'requested_by' => $ownerUser?->id,
                'processed_by' => $ownerUser?->id,
                'type' => StockProcurement::TYPE_DIRECT_PURCHASE,
                'status' => StockProcurement::STATUS_COMPLETED,
                'requested_qty' => $qty,
                'approved_qty' => $qty,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'notes' => $notes !== '' ? $notes : 'Pembelian stok langsung oleh Owner dari '.$supplier->name,
                'owner_notes' => 'Direct Purchase Owner',
                'processed_at' => now(),
            ]);

            $poNumber = 'PO-'.now()->format('Ymd').'-'.str_pad((string) $procurement->id, 3, '0', STR_PAD_LEFT);
            $procurement->update(['request_number' => $poNumber]);

            $product->update(['cost_price' => $unitCost]);
            $supplier->products()->syncWithoutDetaching([
                $product->id => ['supply_price' => $unitCost],
            ]);

            $branchStock = BranchStock::query()
                ->where('product_id', $product->id)
                ->where('branch_id', $branch->id)
                ->lockForUpdate()
                ->first();

            if (! $branchStock) {
                $branchStock = BranchStock::create([
                    'product_id' => $product->id,
                    'branch_id' => $branch->id,
                    'price' => $product->price,
                    'stock' => 0,
                ]);
            }

            $prevStock = $branchStock->stock;
            $nextStock = $prevStock + $qty;
            $branchStock->update(['stock' => $nextStock]);

            $movement = StockMovement::create([
                'reference_no' => 'TMP-'.Str::uuid()->toString(),
                'moved_at' => now(),
                'product_id' => $product->id,
                'branch_id' => $branch->id,
                'user_id' => $ownerUser?->id,
                'actor_name' => $ownerUser?->name ?? 'Owner',
                'type' => 'in',
                'quantity' => $qty,
                'previous_stock' => $prevStock,
                'current_stock' => $nextStock,
                'source' => 'Pembelian Supplier: '.$supplier->name.' (#'.$poNumber.')',
                'notes' => ($notes !== '' ? $notes.' • ' : '').'Modal @ Rp '.number_format($unitCost, 0, ',', '.').' (Total Rp '.number_format($totalCost, 0, ',', '.').')',
            ]);

            $movement->update([
                'reference_no' => 'MOV-'.now()->format('Y').'-'.str_pad((string) $movement->id, 3, '0', STR_PAD_LEFT),
            ]);

            // Auto-complete any pending admin restock requests for the same product & branch
            StockProcurement::query()
                ->where('product_id', $product->id)
                ->where('branch_id', $branch->id)
                ->where('status', StockProcurement::STATUS_PENDING)
                ->update([
                    'supplier_id' => $supplier->id,
                    'processed_by' => $ownerUser?->id,
                    'status' => StockProcurement::STATUS_COMPLETED,
                    'approved_qty' => $qty,
                    'unit_cost' => $unitCost,
                    'total_cost' => $totalCost,
                    'owner_notes' => 'Terpenuhi melalui pembelian langsung Owner (#'.$poNumber.')',
                    'processed_at' => now(),
                ]);

            return [
                'po_number' => $poNumber,
                'new_stock' => $nextStock,
            ];
        });

        return redirect()->back()
            ->with('success', 'Pembelian #'.$result['po_number'].' berhasil! '.$qty.' '.$product->unit.' '.$product->name.' dari '.$supplier->name.' telah masuk ke Cabang '.$branch->name.' (Stok kini: '.$result['new_stock'].').');
    }

    private function generateUniqueCode(): string
    {
        $nextNum = ((int) Supplier::max('id')) + 1;
        $code = 'SUP-'.str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);

        while (Supplier::where('code', $code)->exists()) {
            $nextNum++;
            $code = 'SUP-'.str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
        }

        return $code;
    }
}
