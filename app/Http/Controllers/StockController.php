<?php

namespace App\Http\Controllers;

use App\Http\Requests\Stock\AdjustStockRequest;
use App\Http\Requests\Stock\ProcessRestockRequest;
use App\Http\Requests\Stock\StoreRestockRequest;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockProcurement;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StockController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $role = auth()->user()?->role ?? 'customer';
        $search = (string) $request->get('q', '');
        $selectedCategory = (string) $request->get('category', 'all');

        if ($role === 'customer') {
            return redirect()->route('products.index')->with('info', 'Ketersediaan stok dapat dilihat langsung pada setiap kartu produk.');
        }

        $categories = Category::orderBy('name')->get();
        $branches = Branch::orderBy('id')->get();
        $suppliers = Supplier::query()
            ->active()
            ->with(['products' => fn ($q) => $q->select('products.id', 'products.name', 'products.sku', 'products.price', 'products.cost_price')])
            ->orderBy('name')
            ->get();

        $products = Product::query()
            ->with(['category', 'branchStocks', 'suppliers'])
            ->search($search !== '' ? $search : null)
            ->forCategory($selectedCategory !== 'all' ? $selectedCategory : null)
            ->orderBy('name')
            ->get()
            ->sortBy(fn (Product $p): string => ($p->category?->name ?? 'Lainnya').'|'.$p->name)
            ->values();

        $pendingRequestsByBranchProduct = StockProcurement::query()
            ->pending()
            ->get()
            ->groupBy(fn (StockProcurement $req): string => $req->product_id.'_'.$req->branch_id);

        $stockMatrix = [];
        $groupedStocks = [];
        $lowStockCount = 0;
        $totalUnits = 0;

        foreach ($products as $product) {
            $catName = $product->category?->name ?? 'Lainnya';
            $stocksByBranch = $product->branchStocks->keyBy('branch_id');

            $branchRows = [];
            $productTotalStock = 0;
            $hasLowStock = false;

            foreach ($branches as $branch) {
                /** @var BranchStock|null $bs */
                $bs = $stocksByBranch->get($branch->id);
                $qty = $bs ? $bs->stock : 0;
                $price = $bs && $bs->price > 0 ? $bs->price : $product->price;

                $productTotalStock += $qty;
                if ($qty <= 10) {
                    $hasLowStock = true;
                }

                $pendingGroup = $pendingRequestsByBranchProduct->get($product->id.'_'.$branch->id);
                $pendingQty = $pendingGroup ? (int) $pendingGroup->sum('requested_qty') : 0;

                $branchRows[$branch->id] = [
                    'branch_id' => $branch->id,
                    'branch_name' => $branch->name,
                    'stock' => $qty,
                    'price' => $price,
                    'pending_request_qty' => $pendingQty,
                ];
            }

            $totalUnits += $productTotalStock;
            if ($hasLowStock) {
                $lowStockCount++;
            }

            $itemSuppliers = $product->suppliers->map(fn (Supplier $sup): array => [
                'id' => $sup->id,
                'name' => $sup->name,
                'code' => $sup->code,
                'supply_price' => (int) ($sup->pivot?->supply_price ?: $product->resolvedCostPrice()),
            ])->values()->all();

            $item = [
                'product_id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'slug' => $product->slug,
                'category_id' => $product->category_id,
                'category_name' => $catName,
                'brand' => $product->brand ?? 'Build n Fix',
                'unit' => $product->unit ?? $product->size ?? 'Unit',
                'price' => $product->price,
                'cost_price' => $product->resolvedCostPrice(),
                'image' => $product->image ?: 'https://images.unsplash.com/photo-1589939705384-5185137a7f0f?w=600&auto=format&fit=crop&q=80',
                'branches' => array_values($branchRows),
                'suppliers' => $itemSuppliers,
                'total_stock' => $productTotalStock,
            ];

            $stockMatrix[] = $item;
            $groupedStocks[$catName][] = $item;
        }

        ksort($groupedStocks);

        $stockRequests = StockProcurement::query()
            ->with(['product.suppliers', 'branch', 'supplier', 'requester', 'processor'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $pendingRequestCount = StockProcurement::query()->pending()->count();

        return view('stock.index', [
            'role' => $role,
            'groupedStocks' => $groupedStocks,
            'stockMatrix' => $stockMatrix,
            'categories' => $categories,
            'branches' => $branches,
            'suppliers' => $suppliers,
            'stockRequests' => $stockRequests,
            'pendingRequestCount' => $pendingRequestCount,
            'selectedCategory' => $selectedCategory,
            'search' => $search,
            'totalItems' => count($stockMatrix),
            'lowStockCount' => $lowStockCount,
            'totalUnits' => $totalUnits,
        ]);
    }

    public function requestRestock(StoreRestockRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $product = Product::findOrFail((int) $validated['product_id']);
        $branch = Branch::findOrFail((int) $validated['branch_id']);
        $requestedQty = (int) $validated['requested_qty'];
        $notes = trim((string) ($validated['notes'] ?? ''));

        $procurement = DB::transaction(function () use ($product, $branch, $requestedQty, $notes): StockProcurement {
            $created = StockProcurement::create([
                'request_number' => 'TMP-'.Str::uuid()->toString(),
                'product_id' => $product->id,
                'branch_id' => $branch->id,
                'requested_by' => auth()->id(),
                'type' => StockProcurement::TYPE_RESTOCK_REQUEST,
                'status' => StockProcurement::STATUS_PENDING,
                'requested_qty' => $requestedQty,
                'unit_cost' => $product->resolvedCostPrice(),
                'total_cost' => $product->resolvedCostPrice() * $requestedQty,
                'notes' => $notes !== '' ? $notes : 'Stok cabang '.$branch->name.' menipis, mohon restock dari supplier.',
            ]);

            $created->update([
                'request_number' => 'REQ-'.now()->format('Ymd').'-'.str_pad((string) $created->id, 3, '0', STR_PAD_LEFT),
            ]);

            return $created;
        });

        return redirect()->route('stock.index')
            ->with('success', 'Permintaan restock #'.$procurement->request_number.' ('.$requestedQty.' '.$product->unit.' '.$product->name.' untuk Cabang '.$branch->name.') berhasil dikirim ke Owner.');
    }

    public function processRequest(ProcessRestockRequest $request, StockProcurement $stockProcurement): RedirectResponse
    {
        if ($stockProcurement->status !== StockProcurement::STATUS_PENDING) {
            return redirect()->back()->with('error', 'Permintaan restock ini sudah diproses sebelumnya.');
        }

        $validated = $request->validated();
        $decision = $validated['decision'];
        $ownerNotes = trim((string) ($validated['owner_notes'] ?? ''));
        $ownerUser = $request->user();

        if ($decision === 'reject') {
            $stockProcurement->update([
                'status' => StockProcurement::STATUS_REJECTED,
                'processed_by' => $ownerUser?->id,
                'owner_notes' => $ownerNotes !== '' ? $ownerNotes : 'Permintaan restock ditolak oleh Owner.',
                'processed_at' => now(),
            ]);

            return redirect()->back()
                ->with('success', 'Permintaan restock #'.$stockProcurement->request_number.' telah ditolak.');
        }

        $supplier = Supplier::findOrFail((int) $validated['supplier_id']);
        $approvedQty = (int) $validated['approved_qty'];
        $unitCost = (int) $validated['unit_cost'];
        $totalCost = $approvedQty * $unitCost;

        $stockProcurement->load(['product', 'branch']);
        $product = $stockProcurement->product;
        $branch = $stockProcurement->branch;

        $newStock = DB::transaction(function () use (
            $stockProcurement,
            $supplier,
            $product,
            $branch,
            $approvedQty,
            $unitCost,
            $totalCost,
            $ownerNotes,
            $ownerUser
        ): int {
            $stockProcurement->update([
                'supplier_id' => $supplier->id,
                'processed_by' => $ownerUser?->id,
                'status' => StockProcurement::STATUS_COMPLETED,
                'approved_qty' => $approvedQty,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'owner_notes' => $ownerNotes !== '' ? $ownerNotes : 'Disetujui Owner & dipesan dari '.$supplier->name,
                'processed_at' => now(),
            ]);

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
            $nextStock = $prevStock + $approvedQty;
            $branchStock->update(['stock' => $nextStock]);

            $movement = StockMovement::create([
                'reference_no' => 'TMP-'.Str::uuid()->toString(),
                'moved_at' => now(),
                'product_id' => $product->id,
                'branch_id' => $branch->id,
                'user_id' => $ownerUser?->id,
                'actor_name' => $ownerUser?->name ?? 'Owner',
                'type' => 'in',
                'quantity' => $approvedQty,
                'previous_stock' => $prevStock,
                'current_stock' => $nextStock,
                'source' => 'Pembelian Supplier: '.$supplier->name.' (#'.$stockProcurement->request_number.')',
                'notes' => 'Accept Restock Admin • Modal @ Rp '.number_format($unitCost, 0, ',', '.').' (Total Rp '.number_format($totalCost, 0, ',', '.').')',
            ]);

            $movement->update([
                'reference_no' => 'MOV-'.now()->format('Y').'-'.str_pad((string) $movement->id, 3, '0', STR_PAD_LEFT),
            ]);

            return $nextStock;
        });

        return redirect()->back()
            ->with('success', 'Request #'.$stockProcurement->request_number.' di-Accept! '.$approvedQty.' '.$product->unit.' '.$product->name.' dipesan dari '.$supplier->name.' (Stok Cabang '.$branch->name.' kini: '.$newStock.').');
    }

    public function adjust(AdjustStockRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $productId = (int) $validated['product_id'];
        $branchId = (int) $validated['branch_id'];
        $actionType = $validated['action_type'];
        $qty = (int) $validated['quantity'];
        $notes = ($validated['notes'] ?? '') !== '' ? $validated['notes'] : 'Penyesuaian stok oleh Owner';

        $product = Product::with('category')->findOrFail($productId);
        $branch = Branch::findOrFail($branchId);
        $userId = auth()->id();
        $actorName = auth()->user()?->name ?? 'Owner';

        $newStock = DB::transaction(function () use ($product, $branch, $actionType, $qty, $notes, $userId, $actorName): int {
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

            $prev = $branchStock->stock;
            $next = $prev;
            $type = 'adjustment';
            $delta = $qty;

            if ($actionType === 'add') {
                $next = $prev + $qty;
                $type = 'in';
                $delta = $qty;
            } elseif ($actionType === 'subtract') {
                $next = max(0, $prev - $qty);
                $type = 'out';
                $delta = $prev - $next;
            } elseif ($actionType === 'set') {
                $next = max(0, $qty);
                $type = 'adjustment';
                $delta = $next - $prev;
            }

            $branchStock->update(['stock' => $next]);

            $movement = StockMovement::create([
                'reference_no' => 'TMP-'.Str::uuid()->toString(),
                'moved_at' => now(),
                'product_id' => $product->id,
                'branch_id' => $branch->id,
                'user_id' => $userId,
                'actor_name' => $actorName,
                'type' => $type,
                'quantity' => $delta,
                'previous_stock' => $prev,
                'current_stock' => $next,
                'source' => 'Penyesuaian Manual Owner',
                'notes' => $notes,
            ]);

            $movement->update([
                'reference_no' => 'MOV-'.now()->format('Y').'-'.str_pad((string) $movement->id, 3, '0', STR_PAD_LEFT),
            ]);

            return $next;
        });

        return redirect()->route('stock.index')
            ->with('success', 'Stok '.$product->name.' di Cabang '.$branch->name.' berhasil diperbarui (Stok: '.$newStock.').');
    }
}
