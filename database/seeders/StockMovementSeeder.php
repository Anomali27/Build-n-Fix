<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockProcurement;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class StockMovementSeeder extends Seeder
{
    /**
     * Seed realistic stock procurements (supplier purchases + pending admin restock requests)
     * and synchronize stock movement ledger entries with actual orders and branch stocks.
     */
    public function run(): void
    {
        $productsBySku = Product::query()->get()->keyBy('sku');
        $branchesByName = Branch::query()->get()->keyBy('name');
        $suppliersByCode = Supplier::query()->get()->keyBy('code');

        $owner = User::query()->where('role', 'owner')->first();
        $adminsByBranch = User::query()
            ->where('role', 'admin')
            ->get()
            ->keyBy('branch');
        $defaultAdmin = $adminsByBranch->first();

        $fallbackProduct = Product::query()->orderBy('id')->first();
        $fallbackBranch = Branch::query()->orderBy('id')->first();
        $fallbackSupplier = Supplier::query()->orderBy('id')->first();

        if (! $fallbackProduct || ! $fallbackBranch) {
            return;
        }

        // 1. Seed realistic Supplier Purchases & Admin Restock Requests (StockProcurement)
        $procurements = [
            [
                'request_number' => 'REQ-20261010-001',
                'product_sku' => 'SMN-001', // Semen Portland 40 kg Tiga Roda
                'branch_name' => 'Serdam',
                'supplier_code' => 'SUP-001', // PT Semen Indonesia
                'type' => StockProcurement::TYPE_RESTOCK_REQUEST,
                'status' => StockProcurement::STATUS_COMPLETED,
                'requested_qty' => 80,
                'approved_qty' => 80,
                'previous_stock' => 15,
                'current_stock' => 95,
                'notes' => 'Stok semen gudang Serdam sisa 15 sak menjelang pengecoran ruko.',
                'owner_notes' => 'Disetujui Owner & dipesan 80 sak dari PT Semen Indonesia.',
                'created_at' => '2026-10-10 09:00:00',
                'processed_at' => '2026-10-10 10:15:00',
            ],
            [
                'request_number' => 'PO-20261020-002',
                'product_sku' => 'CAT-001', // Cat Interior 5 kg Mowilex
                'branch_name' => 'Gajahmada',
                'supplier_code' => 'SUP-005', // PT Cat Warna Nusantara
                'type' => StockProcurement::TYPE_DIRECT_PURCHASE,
                'status' => StockProcurement::STATUS_COMPLETED,
                'requested_qty' => 30,
                'approved_qty' => 30,
                'previous_stock' => 12,
                'current_stock' => 42,
                'notes' => 'Pembelian stok langsung oleh Owner untuk memenuhi stok cat interior Gajahmada.',
                'owner_notes' => 'Direct Purchase Owner',
                'created_at' => '2026-10-20 11:30:00',
                'processed_at' => '2026-10-20 11:30:00',
            ],
            [
                'request_number' => 'REQ-20261105-003',
                'product_sku' => 'KRM-003', // Keramik Lantai 60x60 cm Platinum
                'branch_name' => 'Kota Baru',
                'supplier_code' => 'SUP-006', // CV Surya Keramik Makmur
                'type' => StockProcurement::TYPE_RESTOCK_REQUEST,
                'status' => StockProcurement::STATUS_COMPLETED,
                'requested_qty' => 50,
                'approved_qty' => 50,
                'previous_stock' => 10,
                'current_stock' => 60,
                'notes' => 'Permintaan restock keramik lantai 60x60 Platinum dari Admin Kota Baru.',
                'owner_notes' => 'Accept Restock Admin & dikirim langsung oleh CV Surya Keramik Makmur.',
                'created_at' => '2026-11-05 13:20:00',
                'processed_at' => '2026-11-05 14:05:00',
            ],
            [
                'request_number' => 'PO-20261118-004',
                'product_sku' => 'BSI-007', // Baja Ringan C75 Kencana
                'branch_name' => 'Gajahmada',
                'supplier_code' => 'SUP-004', // CV Pontianak Baja Perkasa
                'type' => StockProcurement::TYPE_DIRECT_PURCHASE,
                'status' => StockProcurement::STATUS_COMPLETED,
                'requested_qty' => 60,
                'approved_qty' => 60,
                'previous_stock' => 18,
                'current_stock' => 78,
                'notes' => 'Pengadaan baja ringan C75 Kencana oleh Owner.',
                'owner_notes' => 'Direct Purchase Owner',
                'created_at' => '2026-11-18 10:00:00',
                'processed_at' => '2026-11-18 10:00:00',
            ],
            // Pending Request from Admin waiting for Owner approval
            [
                'request_number' => 'REQ-20261123-005',
                'product_sku' => 'PPA-001', // Pipa PVC 1/2" Rucika
                'branch_name' => 'Serdam',
                'supplier_code' => 'SUP-007', // PT Rucika Saluran Prima
                'type' => StockProcurement::TYPE_RESTOCK_REQUEST,
                'status' => StockProcurement::STATUS_PENDING,
                'requested_qty' => 45,
                'approved_qty' => null,
                'previous_stock' => 6,
                'current_stock' => 6,
                'notes' => 'Stok Pipa PVC 1/2" Rucika di Cabang Serdam menipis (tersisa 6 batang), mohon restock.',
                'owner_notes' => null,
                'created_at' => '2026-11-23 09:30:00',
                'processed_at' => null,
            ],
            [
                'request_number' => 'REQ-20261123-006',
                'product_sku' => 'SMN-003', // Semen Portland 50 kg Dynamix
                'branch_name' => 'Kota Baru',
                'supplier_code' => 'SUP-001', // PT Semen Indonesia
                'type' => StockProcurement::TYPE_RESTOCK_REQUEST,
                'status' => StockProcurement::STATUS_PENDING,
                'requested_qty' => 60,
                'approved_qty' => null,
                'previous_stock' => 8,
                'current_stock' => 8,
                'notes' => 'Stok Semen Dynamix 50 kg di Cabang Kota Baru tinggal 8 sak, banyak dicari tukang.',
                'owner_notes' => null,
                'created_at' => '2026-11-23 11:15:00',
                'processed_at' => null,
            ],
        ];

        $movementsToSeed = [];
        $movCounter = 1;

        foreach ($procurements as $proc) {
            /** @var Product $product */
            $product = $productsBySku[$proc['product_sku']] ?? $fallbackProduct;
            /** @var Branch $branch */
            $branch = $branchesByName[$proc['branch_name']] ?? $fallbackBranch;
            /** @var Supplier|null $supplier */
            $supplier = $suppliersByCode[$proc['supplier_code']] ?? $fallbackSupplier;
            $branchAdmin = $adminsByBranch[$branch->name] ?? $defaultAdmin;

            $unitCost = $product->resolvedCostPrice();
            $qtyForCost = (int) ($proc['approved_qty'] ?? $proc['requested_qty']);
            $totalCost = $unitCost * $qtyForCost;

            $requesterId = $proc['type'] === StockProcurement::TYPE_DIRECT_PURCHASE
                ? ($owner?->id ?? $branchAdmin?->id)
                : ($branchAdmin?->id ?? $owner?->id);

            $record = StockProcurement::updateOrCreate(
                ['request_number' => $proc['request_number']],
                [
                    'product_id' => $product->id,
                    'branch_id' => $branch->id,
                    'supplier_id' => $proc['status'] === StockProcurement::STATUS_COMPLETED ? $supplier?->id : null,
                    'requested_by' => $requesterId,
                    'processed_by' => $proc['status'] === StockProcurement::STATUS_COMPLETED ? $owner?->id : null,
                    'type' => $proc['type'],
                    'status' => $proc['status'],
                    'requested_qty' => (int) $proc['requested_qty'],
                    'approved_qty' => $proc['approved_qty'] !== null ? (int) $proc['approved_qty'] : null,
                    'unit_cost' => $unitCost,
                    'total_cost' => $totalCost,
                    'notes' => $proc['notes'],
                    'owner_notes' => $proc['owner_notes'],
                    'processed_at' => $proc['processed_at'],
                ]
            );

            $record->forceFill([
                'created_at' => $proc['created_at'],
                'updated_at' => $proc['processed_at'] ?? $proc['created_at'],
            ])->saveQuietly();

            // Set low stock on branch_stocks for pending restock items so low-stock alert matches
            if ($proc['status'] === StockProcurement::STATUS_PENDING) {
                BranchStock::query()
                    ->where('product_id', $product->id)
                    ->where('branch_id', $branch->id)
                    ->update(['stock' => (int) $proc['current_stock']]);
            }

            if ($proc['status'] === StockProcurement::STATUS_COMPLETED && $supplier) {
                $refNo = 'MOV-2026-'.str_pad((string) $movCounter++, 3, '0', STR_PAD_LEFT);
                $movementsToSeed[] = [
                    'reference_no' => $refNo,
                    'moved_at' => $proc['processed_at'],
                    'product_id' => $product->id,
                    'branch_id' => $branch->id,
                    'user_id' => $owner?->id,
                    'actor_name' => $owner?->name ?? 'Owner',
                    'type' => 'in',
                    'quantity' => (int) $proc['approved_qty'],
                    'previous_stock' => (int) $proc['previous_stock'],
                    'current_stock' => (int) $proc['current_stock'],
                    'source' => 'Pembelian Supplier: '.$supplier->name.' (#'.$proc['request_number'].')',
                    'notes' => ($proc['type'] === StockProcurement::TYPE_RESTOCK_REQUEST ? 'Accept Restock Admin • ' : 'Direct Purchase Owner • ')
                        .'Modal @ Rp '.number_format($unitCost, 0, ',', '.').' (Total Rp '.number_format($totalCost, 0, ',', '.').')',
                ];
            }
        }

        // 2. Automatically generate outbound stock movements from seeded Orders so order numbers & items match 100%
        $orders = Order::query()
            ->with(['items.product', 'branch'])
            ->orderBy('created_at')
            ->get();

        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                if (! $item->product_id || ! $order->branch_id) {
                    continue;
                }

                $currentBranchStock = (int) (BranchStock::query()
                    ->where('product_id', $item->product_id)
                    ->where('branch_id', $order->branch_id)
                    ->value('stock') ?? 30);

                $prevStock = $currentBranchStock + (int) $item->quantity;
                $refNo = 'MOV-2026-'.str_pad((string) $movCounter++, 3, '0', STR_PAD_LEFT);

                $movementsToSeed[] = [
                    'reference_no' => $refNo,
                    'moved_at' => Carbon::parse($order->created_at)->addMinutes(5)->format('Y-m-d H:i:s'),
                    'product_id' => $item->product_id,
                    'branch_id' => $order->branch_id,
                    'user_id' => $order->user_id,
                    'actor_name' => $order->customer_name,
                    'type' => 'out',
                    'quantity' => (int) $item->quantity,
                    'previous_stock' => $prevStock,
                    'current_stock' => $currentBranchStock,
                    'source' => 'Penjualan / Order #'.$order->order_number,
                    'notes' => 'Checkout '.ucfirst((string) $order->fulfillment_method).' — '.$item->quantity.' '.$item->product_unit.' '.$item->product_name,
                ];
            }
        }

        // 3. Add a couple of realistic physical stock opname adjustments by Owner
        $adjustments = [
            [
                'moved_at' => '2026-11-12 16:00:00',
                'product_sku' => 'CAT-004', // Cat Kayu & Besi 1 kg Avian
                'branch_name' => 'Kota Baru',
                'quantity' => 2,
                'previous_stock' => 24,
                'current_stock' => 22,
                'source' => 'Penyesuaian Manual Owner (Stok Opname)',
                'notes' => '2 kaleng penyok saat bongkar muat gudang Kota Baru',
            ],
            [
                'moved_at' => '2026-11-19 17:10:00',
                'product_sku' => 'SMN-002', // Semen Portland 40 kg Gresik
                'branch_name' => 'Serdam',
                'quantity' => 3,
                'previous_stock' => 35,
                'current_stock' => 32,
                'source' => 'Penyesuaian Manual Owner (Stok Opname)',
                'notes' => 'Koreksi fisik3 sak semen mengeras terkena lembab gudang',
            ],
        ];

        foreach ($adjustments as $adj) {
            /** @var Product $product */
            $product = $productsBySku[$adj['product_sku']] ?? $fallbackProduct;
            /** @var Branch $branch */
            $branch = $branchesByName[$adj['branch_name']] ?? $fallbackBranch;

            $refNo = 'MOV-2026-'.str_pad((string) $movCounter++, 3, '0', STR_PAD_LEFT);
            $movementsToSeed[] = [
                'reference_no' => $refNo,
                'moved_at' => $adj['moved_at'],
                'product_id' => $product->id,
                'branch_id' => $branch->id,
                'user_id' => $owner?->id,
                'actor_name' => $owner?->name ?? 'Owner',
                'type' => 'adjustment',
                'quantity' => $adj['quantity'],
                'previous_stock' => $adj['previous_stock'],
                'current_stock' => $adj['current_stock'],
                'source' => $adj['source'],
                'notes' => $adj['notes'],
            ];
        }

        StockMovement::query()->delete();

        foreach ($movementsToSeed as $mov) {
            StockMovement::create($mov);
        }
    }
}
