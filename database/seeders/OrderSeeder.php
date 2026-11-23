<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Seed realistic construction material orders, line items, status histories, and payments across 3 branches.
     */
    public function run(): void
    {
        $customer = User::query()
            ->where('email', 'customer@gmail.com')
            ->first()
            ?? User::query()->where('role', 'customer')->first();

        $adminsByBranch = User::query()
            ->where('role', 'admin')
            ->get()
            ->keyBy('branch');
        $defaultAdmin = $adminsByBranch->first();

        $branchesByName = Branch::query()->get()->keyBy('name');
        $productsBySku = Product::query()->get()->keyBy('sku');
        $fallbackBranch = Branch::query()->orderBy('id')->first();
        $fallbackProduct = Product::query()->orderBy('id')->first();

        if (! $fallbackBranch || ! $fallbackProduct) {
            return;
        }

        $entries = [
            // 1. Proyek Fondasi & Dinding Ruko Serdam (Oktober 2026) - SELESAI
            [
                'order_number' => 'BNF-20261012-001',
                'branch_name' => 'Serdam',
                'customer_name' => 'CV Konstruksi Khatulistiwa (Pak Hendra)',
                'customer_phone' => '0812-5600-1122',
                'fulfillment_method' => 'delivery',
                'order_status' => Order::STATUS_PESANAN_SELESAI,
                'payment_status' => 'paid',
                'payment_method' => 'Virtual Account (BCA / Mandiri / BRI Simulation)',
                'delivery_address' => 'Jl. Sungai Raya Dalam Komplek Permata Khatulistiwa Blok A3',
                'delivery_city' => 'Pontianak',
                'delivery_postal_code' => '78116',
                'delivery_fee' => 15000,
                'created_at' => '2026-10-12 08:45:00',
                'histories' => [
                    ['status_from' => null, 'status_to' => Order::STATUS_MENUNGGU_DIPROSES, 'offset_minutes' => 0, 'notes' => 'Pesanan material struktur berhasil dibuat dan pembayaran Virtual Account terverifikasi.'],
                    ['status_from' => Order::STATUS_MENUNGGU_DIPROSES, 'status_to' => Order::STATUS_SEDANG_DISIAPKAN, 'offset_minutes' => 20, 'notes' => 'Tim gudang Cabang Serdam menyiapkan semen, pasir cor, dan besi beton.'],
                    ['status_from' => Order::STATUS_SEDANG_DISIAPKAN, 'status_to' => Order::STATUS_SEDANG_DIKEMAS, 'offset_minutes' => 55, 'notes' => 'Material telah dimuat dan diikat aman di atas armada truk engkel.'],
                    ['status_from' => Order::STATUS_SEDANG_DIKEMAS, 'status_to' => Order::STATUS_SIAP_DIKIRIM, 'offset_minutes' => 70, 'notes' => 'Surat jalan telah diterbitkan dan armada siap berangkat.'],
                    ['status_from' => Order::STATUS_SIAP_DIKIRIM, 'status_to' => Order::STATUS_SEDANG_DIANTAR, 'offset_minutes' => 95, 'notes' => 'Armada pengiriman sedang menuju lokasi proyek di Sungai Raya Dalam.'],
                    ['status_from' => Order::STATUS_SEDANG_DIANTAR, 'status_to' => Order::STATUS_PESANAN_SELESAI, 'offset_minutes' => 160, 'notes' => 'Material telah diterima mandor proyek dengan lengkap.'],
                ],
                'items' => [
                    ['sku' => 'SMN-001', 'quantity' => 25], // Semen Portland 40 kg Tiga Roda
                    ['sku' => 'SMN-005', 'quantity' => 2],  // Pasir Cor
                    ['sku' => 'BSI-003', 'quantity' => 15], // Besi Beton Polos 10 mm Krakatau Steel
                    ['sku' => 'PND-001', 'quantity' => 500], // Bata Merah
                ],
            ],

            // 2. Renovasi Rumah & Pengecatan Gajahmada (Oktober 2026) - SELESAI
            [
                'order_number' => 'BNF-20261024-002',
                'branch_name' => 'Gajahmada',
                'customer_name' => 'Bapak Gunawan Wibisono',
                'customer_phone' => '0813-4511-8899',
                'fulfillment_method' => 'delivery',
                'order_status' => Order::STATUS_PESANAN_SELESAI,
                'payment_status' => 'paid',
                'payment_method' => 'E-Wallet (GoPay / OVO / Dana Simulation)',
                'delivery_address' => 'Jl. Gajah Mada Gg. Gajahmada 9 No. 21',
                'delivery_city' => 'Pontianak',
                'delivery_postal_code' => '78121',
                'delivery_fee' => 15000,
                'created_at' => '2026-10-24 10:15:00',
                'histories' => [
                    ['status_from' => null, 'status_to' => Order::STATUS_MENUNGGU_DIPROSES, 'offset_minutes' => 0, 'notes' => 'Pesanan berhasil dibuat dan pembayaran E-Wallet lunas.'],
                    ['status_from' => Order::STATUS_MENUNGGU_DIPROSES, 'status_to' => Order::STATUS_SEDANG_DISIAPKAN, 'offset_minutes' => 15, 'notes' => 'Petugas Cabang Gajahmada menyiapkan cat interior, cat dasar, dan pelapis anti bocor.'],
                    ['status_from' => Order::STATUS_SEDANG_DISIAPKAN, 'status_to' => Order::STATUS_SEDANG_DIKEMAS, 'offset_minutes' => 35, 'notes' => 'Pail cat telah diperiksa segelnya dan dikemas rapi.'],
                    ['status_from' => Order::STATUS_SEDANG_DIKEMAS, 'status_to' => Order::STATUS_SIAP_DIKIRIM, 'offset_minutes' => 50, 'notes' => 'Siap dijemput kurir pengantaran toko.'],
                    ['status_from' => Order::STATUS_SIAP_DIKIRIM, 'status_to' => Order::STATUS_SEDANG_DIANTAR, 'offset_minutes' => 75, 'notes' => 'Pesanan dalam perjalanan menuju alamat Jl. Gajah Mada.'],
                    ['status_from' => Order::STATUS_SEDANG_DIANTAR, 'status_to' => Order::STATUS_PESANAN_SELESAI, 'offset_minutes' => 115, 'notes' => 'Pesanan telah diterima langsung oleh Bapak Gunawan.'],
                ],
                'items' => [
                    ['sku' => 'CAT-001', 'quantity' => 4], // Cat Interior 5 kg Mowilex
                    ['sku' => 'CAT-006', 'quantity' => 3], // Cat Dasar Tembok 4 kg Dulux
                    ['sku' => 'CAT-007', 'quantity' => 2], // Pelapis Anti Bocor 4 kg Aquaproof
                ],
            ],

            // 3. Pemasangan Keramik & Sanitari Kota Baru (November 2026) - SELESAI
            [
                'order_number' => 'BNF-20261108-003',
                'branch_name' => 'Kota Baru',
                'customer_name' => 'Ibu Ratna Sari',
                'customer_phone' => '0821-5009-3344',
                'fulfillment_method' => 'delivery',
                'order_status' => Order::STATUS_PESANAN_SELESAI,
                'payment_status' => 'paid',
                'payment_method' => 'Virtual Account (BCA / Mandiri / BRI Simulation)',
                'delivery_address' => 'Jl. Prof. M. Yamin Komplek Kota Baru Permai No. 14',
                'delivery_city' => 'Pontianak',
                'delivery_postal_code' => '78115',
                'delivery_fee' => 15000,
                'created_at' => '2026-11-08 09:20:00',
                'histories' => [
                    ['status_from' => null, 'status_to' => Order::STATUS_MENUNGGU_DIPROSES, 'offset_minutes' => 0, 'notes' => 'Pesanan keramik & lem keramik berhasil dibuat.'],
                    ['status_from' => Order::STATUS_MENUNGGU_DIPROSES, 'status_to' => Order::STATUS_SEDANG_DISIAPKAN, 'offset_minutes' => 25, 'notes' => 'Pemeriksaan kode batch/seri dus keramik di gudang Kota Baru agar warna seragam.'],
                    ['status_from' => Order::STATUS_SEDANG_DISIAPKAN, 'status_to' => Order::STATUS_SEDANG_DIKEMAS, 'offset_minutes' => 50, 'notes' => 'Dus keramik telah dipalet dan siap dikirim.'],
                    ['status_from' => Order::STATUS_SEDANG_DIKEMAS, 'status_to' => Order::STATUS_SIAP_DIKIRIM, 'offset_minutes' => 65, 'notes' => 'Menunggu keberangkatan armada pickup Cabang Kota Baru.'],
                    ['status_from' => Order::STATUS_SIAP_DIKIRIM, 'status_to' => Order::STATUS_SEDANG_DIANTAR, 'offset_minutes' => 85, 'notes' => 'Sedang diantar ke Komplek Kota Baru Permai.'],
                    ['status_from' => Order::STATUS_SEDANG_DIANTAR, 'status_to' => Order::STATUS_PESANAN_SELESAI, 'offset_minutes' => 130, 'notes' => 'Seluruh dus keramik telah diterima tanpa pecah. Transaksi selesai.'],
                ],
                'items' => [
                    ['sku' => 'KRM-003', 'quantity' => 18], // Keramik Lantai 60x60 cm Platinum
                    ['sku' => 'PRK-005', 'quantity' => 6],  // Lem Keramik MU
                    ['sku' => 'PPA-006', 'quantity' => 3],  // Kran Air 1/2" Wasser
                    ['sku' => 'PPA-007', 'quantity' => 3],  // Floor Drain Stainless Wasser
                ],
            ],

            // 4. Instalasi Pipa, Toren Air & Pompa Serdam (November 2026) - SELESAI
            [
                'order_number' => 'BNF-20261116-004',
                'branch_name' => 'Serdam',
                'customer_name' => 'Customer',
                'customer_phone' => '0812-3456-7890',
                'fulfillment_method' => 'delivery',
                'order_status' => Order::STATUS_PESANAN_SELESAI,
                'payment_status' => 'paid',
                'payment_method' => 'Virtual Account (BCA / Mandiri / BRI Simulation)',
                'delivery_address' => 'Jl. Parit Haji Husin 2 Komplek Alex Griya No. 7',
                'delivery_city' => 'Pontianak',
                'delivery_postal_code' => '78124',
                'delivery_fee' => 15000,
                'created_at' => '2026-11-16 13:10:00',
                'histories' => [
                    ['status_from' => null, 'status_to' => Order::STATUS_MENUNGGU_DIPROSES, 'offset_minutes' => 0, 'notes' => 'Pesanan tangki air, pompa, dan pipa PVC berhasil dikonfirmasi.'],
                    ['status_from' => Order::STATUS_MENUNGGU_DIPROSES, 'status_to' => Order::STATUS_SEDANG_DISIAPKAN, 'offset_minutes' => 20, 'notes' => 'Penyiapan unit Tangki Air Penguin 1.000L dan Pompa Shimizu di gudang Serdam.'],
                    ['status_from' => Order::STATUS_SEDANG_DISIAPKAN, 'status_to' => Order::STATUS_SEDANG_DIKEMAS, 'offset_minutes' => 45, 'notes' => 'Unit pompa dan aksesoris pipa telah dikemas aman.'],
                    ['status_from' => Order::STATUS_SEDANG_DIKEMAS, 'status_to' => Order::STATUS_SIAP_DIKIRIM, 'offset_minutes' => 60, 'notes' => 'Armada siap mengantar ke Parit Haji Husin 2.'],
                    ['status_from' => Order::STATUS_SIAP_DIKIRIM, 'status_to' => Order::STATUS_SEDANG_DIANTAR, 'offset_minutes' => 80, 'notes' => 'Kurir dalam perjalanan menuju lokasi customer.'],
                    ['status_from' => Order::STATUS_SEDANG_DIANTAR, 'status_to' => Order::STATUS_PESANAN_SELESAI, 'offset_minutes' => 125, 'notes' => 'Tangki air dan pipa telah diterima di lokasi dengan baik.'],
                ],
                'items' => [
                    ['sku' => 'TNK-002', 'quantity' => 1],  // Tangki Air 1.000 L Penguin
                    ['sku' => 'TNK-003', 'quantity' => 1],  // Pompa Air 125 Watt Shimizu
                    ['sku' => 'PPA-002', 'quantity' => 12], // Pipa PVC 3/4" Rucika
                    ['sku' => 'PRK-001', 'quantity' => 2],  // Lem PVC Rucika
                ],
            ],

            // 5. Konstruksi Rangka Atap Baja Ringan Gajahmada (November 2026) - SEDANG DIANTAR
            [
                'order_number' => 'BNF-20261121-005',
                'branch_name' => 'Gajahmada',
                'customer_name' => 'Customer',
                'customer_phone' => '0812-3456-7890',
                'fulfillment_method' => 'delivery',
                'order_status' => Order::STATUS_SEDANG_DIANTAR,
                'payment_status' => 'paid',
                'payment_method' => 'Virtual Account (BCA / Mandiri / BRI Simulation)',
                'delivery_address' => 'Jl. Tanjungpura No. 112',
                'delivery_city' => 'Pontianak',
                'delivery_postal_code' => '78122',
                'delivery_fee' => 15000,
                'created_at' => '2026-11-21 11:00:00',
                'histories' => [
                    ['status_from' => null, 'status_to' => Order::STATUS_MENUNGGU_DIPROSES, 'offset_minutes' => 0, 'notes' => 'Pesanan rangka atap baja ringan & spandek berhasil dibuat.'],
                    ['status_from' => Order::STATUS_MENUNGGU_DIPROSES, 'status_to' => Order::STATUS_SEDANG_DISIAPKAN, 'offset_minutes' => 20, 'notes' => 'Toko Cabang Gajahmada menyiapkan batang baja ringan C75 dan atap spandek.'],
                    ['status_from' => Order::STATUS_SEDANG_DISIAPKAN, 'status_to' => Order::STATUS_SEDANG_DIKEMAS, 'offset_minutes' => 45, 'notes' => 'Material atap telah diikat aman pada rak armada pickup.'],
                    ['status_from' => Order::STATUS_SEDANG_DIKEMAS, 'status_to' => Order::STATUS_SIAP_DIKIRIM, 'offset_minutes' => 60, 'notes' => 'Siap diberangkatkan dari gudang Gajahmada.'],
                    ['status_from' => Order::STATUS_SIAP_DIKIRIM, 'status_to' => Order::STATUS_SEDANG_DIANTAR, 'offset_minutes' => 85, 'notes' => 'Armada kurir sedang mengantar material menuju Jl. Tanjungpura.'],
                ],
                'items' => [
                    ['sku' => 'BSI-007', 'quantity' => 20], // Baja Ringan C75 Kencana
                    ['sku' => 'ATP-002', 'quantity' => 15], // Atap Spandek 0,40 mm Kencana
                    ['sku' => 'ATP-006', 'quantity' => 3],  // Sekrup Roofing Dynabolt
                ],
            ],

            // 6. Pengambilan Mandiri Instalasi Listrik & Perkakas Serdam (November 2026) - SIAP DIAMBIL
            [
                'order_number' => 'BNF-20261122-006',
                'branch_name' => 'Serdam',
                'customer_name' => 'Customer',
                'customer_phone' => '0812-3456-7890',
                'fulfillment_method' => 'pickup',
                'order_status' => Order::STATUS_SIAP_DIAMBIL,
                'payment_status' => 'paid',
                'payment_method' => 'E-Wallet (GoPay / OVO / Dana Simulation)',
                'delivery_fee' => 0,
                'created_at' => '2026-11-22 15:20:00',
                'histories' => [
                    ['status_from' => null, 'status_to' => Order::STATUS_MENUNGGU_DIPROSES, 'offset_minutes' => 0, 'notes' => 'Pesanan pickup di toko berhasil dibuat dan pembayaran lunas.'],
                    ['status_from' => Order::STATUS_MENUNGGU_DIPROSES, 'status_to' => Order::STATUS_SEDANG_DISIAPKAN, 'offset_minutes' => 10, 'notes' => 'Petugas gudang Serdam mengumpulkan kabel NYM, MCB, dan perkakas kerja.'],
                    ['status_from' => Order::STATUS_SEDANG_DISIAPKAN, 'status_to' => Order::STATUS_SEDANG_DIKEMAS, 'offset_minutes' => 25, 'notes' => 'Barang telah dikemas dalam boks pengambilan di loket pickup.'],
                    ['status_from' => Order::STATUS_SEDANG_DIKEMAS, 'status_to' => Order::STATUS_SIAP_DIAMBIL, 'offset_minutes' => 35, 'notes' => 'Pesanan sudah siap diambil di konter Pickup Cabang Serdam.'],
                ],
                'items' => [
                    ['sku' => 'ELK-002', 'quantity' => 30], // Kabel NYM 3x2,5 mm2 Eterna
                    ['sku' => 'ELK-005', 'quantity' => 4],  // MCB 10A Schneider
                    ['sku' => 'ELK-006', 'quantity' => 6],  // Lampu LED 12W Philips
                    ['sku' => 'ALT-004', 'quantity' => 2],  // Meteran 5 m Stanley
                ],
            ],

            // 7. Pesanan Baru Dinding Bata Ringan & Mortar Kota Baru (Hari Ini) - MENUNGGU DIPROSES
            [
                'order_number' => 'BNF-20261123-007',
                'branch_name' => 'Kota Baru',
                'customer_name' => 'Customer',
                'customer_phone' => '0812-3456-7890',
                'fulfillment_method' => 'pickup',
                'order_status' => Order::STATUS_MENUNGGU_DIPROSES,
                'payment_status' => 'paid',
                'payment_method' => 'Credit / Debit Simulation',
                'delivery_fee' => 0,
                'created_at' => '2026-11-23 14:30:00',
                'histories' => [
                    ['status_from' => null, 'status_to' => Order::STATUS_MENUNGGU_DIPROSES, 'offset_minutes' => 0, 'notes' => 'Pesanan baru berhasil masuk dan menunggu diproses oleh Admin Cabang Kota Baru.'],
                ],
                'items' => [
                    ['sku' => 'PND-002', 'quantity' => 2],  // Bata Ringan 7,5 cm Citicon
                    ['sku' => 'SMN-007', 'quantity' => 10], // Mortar Perekat Bata Ringan 40 kg MU
                    ['sku' => 'SMN-008', 'quantity' => 8],  // Mortar Plester 40 kg MU
                ],
            ],
        ];

        foreach ($entries as $entry) {
            /** @var Branch $branch */
            $branch = $branchesByName[$entry['branch_name']] ?? $fallbackBranch;
            $branchAdmin = $adminsByBranch[$branch->name] ?? $defaultAdmin;

            $subtotal = 0;
            $preparedItems = [];

            foreach ($entry['items'] as $itemSpec) {
                /** @var Product $product */
                $product = $productsBySku[$itemSpec['sku']] ?? $fallbackProduct;
                $branchPrice = BranchStock::query()
                    ->where('product_id', $product->id)
                    ->where('branch_id', $branch->id)
                    ->value('price');

                $unitPrice = (int) ($branchPrice && $branchPrice > 0 ? $branchPrice : $product->price);
                $unitCost = $product->resolvedCostPrice($unitPrice);
                $qty = (int) $itemSpec['quantity'];
                $lineSubtotal = $unitPrice * $qty;
                $subtotal += $lineSubtotal;

                $preparedItems[] = [
                    'product_id' => $product->id,
                    'product_sku' => $product->sku,
                    'product_name' => $product->name,
                    'product_brand' => $product->brand ?? 'Build n Fix',
                    'product_unit' => $product->unit ?? $product->size ?? 'Unit',
                    'product_image' => $product->image,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'unit_cost' => $unitCost,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $deliveryFee = (int) $entry['delivery_fee'];
            $total = $subtotal + $deliveryFee;
            $customerName = $entry['customer_name'] ?? ($customer?->name ?? 'Customer');
            $customerEmail = $customer?->email ?? 'customer@gmail.com';
            $customerPhone = $entry['customer_phone'] ?? ($customer?->phone ?? '081234567890');

            $order = Order::updateOrCreate(
                ['order_number' => $entry['order_number']],
                [
                    'user_id' => $customer?->id,
                    'branch_id' => $branch->id,
                    'fulfillment_method' => $entry['fulfillment_method'],
                    'order_status' => $entry['order_status'],
                    'payment_status' => $entry['payment_status'],
                    'customer_name' => $customerName,
                    'customer_email' => $customerEmail,
                    'customer_phone' => $customerPhone,
                    'recipient_name' => $entry['fulfillment_method'] === 'delivery' ? $customerName : null,
                    'recipient_phone' => $entry['fulfillment_method'] === 'delivery' ? $customerPhone : null,
                    'delivery_address' => $entry['delivery_address'] ?? null,
                    'delivery_city' => $entry['delivery_city'] ?? null,
                    'delivery_postal_code' => $entry['delivery_postal_code'] ?? null,
                    'delivery_notes' => null,
                    'subtotal' => $subtotal,
                    'delivery_fee' => $deliveryFee,
                    'discount' => 0,
                    'total' => $total,
                ]
            );

            $order->forceFill([
                'created_at' => $entry['created_at'],
                'updated_at' => $entry['created_at'],
            ])->saveQuietly();

            $order->items()->delete();
            foreach ($preparedItems as $itemData) {
                OrderItem::create(array_merge(['order_id' => $order->id], $itemData));
            }

            $order->statusHistories()->delete();
            $baseTime = Carbon::parse($entry['created_at']);
            foreach ($entry['histories'] as $h) {
                $hTime = $baseTime->copy()->addMinutes($h['offset_minutes']);
                $actorId = $h['status_from'] === null
                    ? ($customer?->id ?? $branchAdmin?->id)
                    : ($branchAdmin?->id ?? $customer?->id);

                $order->statusHistories()->create([
                    'user_id' => $actorId,
                    'status_from' => $h['status_from'],
                    'status_to' => $h['status_to'],
                    'notes' => $h['notes'],
                    'created_at' => $hTime,
                    'updated_at' => $hTime,
                ]);
            }

            $paymentCode = 'PAY-'.str_replace('BNF-', '', $entry['order_number']);
            $payment = Payment::updateOrCreate(
                ['payment_code' => $paymentCode],
                [
                    'order_id' => $order->id,
                    'user_id' => $customer?->id,
                    'branch_id' => $branch->id,
                    'payment_method' => $entry['payment_method'],
                    'amount' => $total,
                    'status' => $entry['payment_status'],
                    'paid_at' => $entry['payment_status'] === 'paid' ? $entry['created_at'] : null,
                    'proof_url' => null,
                ]
            );

            $payment->forceFill([
                'created_at' => $entry['created_at'],
                'updated_at' => $entry['created_at'],
            ])->saveQuietly();
        }
    }
}
