<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockProcurement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockProcurementAndProfitReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $owner;

    private Branch $branch;

    private Category $category;

    private Product $product;

    private Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create([
            'name' => 'Serdam',
            'city' => 'Pontianak',
            'address' => 'Jl. Sungai Raya Dalam No. 88',
            'short_address' => 'Jl. Sungai Raya Dalam',
            'phone' => '0561-123456',
            'status' => 'open',
        ]);

        $this->category = Category::create([
            'name' => 'Semen, Pasir & Mortar',
            'slug' => 'semen-pasir-mortar',
        ]);

        $this->product = Product::create([
            'category_id' => $this->category->id,
            'sku' => 'SMN-001',
            'name' => 'Semen Portland 40 kg Tiga Roda',
            'slug' => 'semen-portland-40-kg-tiga-roda',
            'brand' => 'Tiga Roda',
            'unit' => 'Sak',
            'price' => 60000,
            'cost_price' => 45000,
            'status' => 'active',
        ]);

        BranchStock::create([
            'product_id' => $this->product->id,
            'branch_id' => $this->branch->id,
            'stock' => 5,
            'price' => 60000,
        ]);

        $this->supplier = Supplier::create([
            'code' => 'SUP-001',
            'name' => 'PT Semen Indonesia',
            'contact_person' => 'Budi Santoso',
            'phone' => '0812-3456-7890',
            'email' => 'sales@semenindonesia.com',
            'address' => 'Jl. Veteran No. 12',
            'city' => 'Gresik',
            'status' => 'active',
            'rating' => 4.9,
        ]);

        $this->supplier->products()->attach($this->product->id, ['supply_price' => 45000]);

        $this->admin = User::factory()->create([
            'name' => 'Admin Serdam',
            'email' => 'admin.serdam@test.com',
            'role' => 'admin',
            'branch' => 'Serdam',
        ]);

        $this->owner = User::factory()->create([
            'name' => 'Owner Build n Fix',
            'email' => 'owner@test.com',
            'role' => 'owner',
            'branch' => 'all',
        ]);
    }

    public function test_admin_can_submit_restock_request_to_owner_but_cannot_directly_adjust_stock(): void
    {
        $adjustResponse = $this->actingAs($this->admin)->post(route('stock.adjust'), [
            'product_id' => $this->product->id,
            'branch_id' => $this->branch->id,
            'action_type' => 'add',
            'quantity' => 30,
        ]);

        $adjustResponse->assertForbidden();

        $requestResponse = $this->actingAs($this->admin)->post(route('stock.request-restock'), [
            'product_id' => $this->product->id,
            'branch_id' => $this->branch->id,
            'requested_qty' => 40,
            'notes' => 'Stok Semen sisa 5 sak di gudang Serdam.',
        ]);

        $requestResponse->assertRedirect(route('stock.index'));
        $requestResponse->assertSessionHas('success');

        $this->assertDatabaseHas('stock_procurements', [
            'product_id' => $this->product->id,
            'branch_id' => $this->branch->id,
            'requested_by' => $this->admin->id,
            'status' => StockProcurement::STATUS_PENDING,
            'requested_qty' => 40,
        ]);

        $this->assertEquals(
            5,
            BranchStock::where('product_id', $this->product->id)->where('branch_id', $this->branch->id)->value('stock')
        );
    }

    public function test_owner_can_accept_admin_restock_request_and_order_from_supplier(): void
    {
        $procurement = StockProcurement::create([
            'request_number' => 'REQ-20261123-001',
            'product_id' => $this->product->id,
            'branch_id' => $this->branch->id,
            'requested_by' => $this->admin->id,
            'type' => StockProcurement::TYPE_RESTOCK_REQUEST,
            'status' => StockProcurement::STATUS_PENDING,
            'requested_qty' => 40,
            'unit_cost' => 45000,
            'total_cost' => 1800000,
            'notes' => 'Stok menipis',
        ]);

        $response = $this->actingAs($this->owner)->post(route('stock.process-request', $procurement->id), [
            'decision' => 'approve',
            'supplier_id' => $this->supplier->id,
            'approved_qty' => 50,
            'unit_cost' => 46000,
            'owner_notes' => 'Dipesan 50 sak langsung ke PT Semen Indonesia',
        ]);

        $response->assertSessionHas('success');

        $procurement->refresh();
        $this->assertEquals(StockProcurement::STATUS_COMPLETED, $procurement->status);
        $this->assertEquals($this->supplier->id, $procurement->supplier_id);
        $this->assertEquals(50, $procurement->approved_qty);
        $this->assertEquals(46000, $procurement->unit_cost);
        $this->assertEquals(2300000, $procurement->total_cost);

        $this->assertEquals(
            55,
            BranchStock::where('product_id', $this->product->id)->where('branch_id', $this->branch->id)->value('stock')
        );

        $this->assertEquals(46000, $this->product->fresh()->cost_price);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->product->id,
            'branch_id' => $this->branch->id,
            'type' => 'in',
            'quantity' => 50,
            'previous_stock' => 5,
            'current_stock' => 55,
        ]);
    }

    public function test_owner_can_purchase_stock_directly_from_supplier_page(): void
    {
        $response = $this->actingAs($this->owner)->post(route('suppliers.purchase', $this->supplier->id), [
            'product_id' => $this->product->id,
            'branch_id' => $this->branch->id,
            'quantity' => 25,
            'unit_cost' => 44000,
            'notes' => 'Pembelian stok langsung oleh Owner',
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('stock_procurements', [
            'supplier_id' => $this->supplier->id,
            'product_id' => $this->product->id,
            'branch_id' => $this->branch->id,
            'type' => StockProcurement::TYPE_DIRECT_PURCHASE,
            'status' => StockProcurement::STATUS_COMPLETED,
            'approved_qty' => 25,
            'unit_cost' => 44000,
            'total_cost' => 1100000,
        ]);

        $this->assertEquals(
            30,
            BranchStock::where('product_id', $this->product->id)->where('branch_id', $this->branch->id)->value('stock')
        );
    }

    public function test_sales_report_calculates_gross_revenue_cogs_and_net_profit_per_product(): void
    {
        $order = Order::create([
            'order_number' => 'BNF-PROFIT-001',
            'user_id' => $this->owner->id,
            'branch_id' => $this->branch->id,
            'fulfillment_method' => 'pickup',
            'order_status' => Order::STATUS_PESANAN_SELESAI,
            'payment_status' => 'paid',
            'customer_name' => 'Kontraktor A',
            'customer_email' => 'kontraktor@test.com',
            'customer_phone' => '081234567890',
            'subtotal' => 600000,
            'delivery_fee' => 0,
            'discount' => 0,
            'total' => 600000,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product->id,
            'product_sku' => $this->product->sku,
            'product_name' => $this->product->name,
            'product_brand' => $this->product->brand,
            'product_unit' => $this->product->unit,
            'quantity' => 10,
            'unit_price' => 60000,
            'unit_cost' => 45000,
            'subtotal' => 600000,
        ]);

        $report = Order::buildSalesReport('all', 'this_year');

        $this->assertEquals(600000, $report['total_revenue']);
        $this->assertEquals(450000, $report['total_cogs']);
        $this->assertEquals(150000, $report['total_net_profit']);
        $this->assertEquals(25.0, $report['profit_margin_percentage']);

        $firstProduct = $report['product_profits'][0];
        $this->assertEquals('Semen Portland 40 kg Tiga Roda', $firstProduct['name']);
        $this->assertEquals(10, $firstProduct['sold_qty']);
        $this->assertEquals(600000, $firstProduct['revenue']);
        $this->assertEquals(450000, $firstProduct['total_cost']);
        $this->assertEquals(150000, $firstProduct['net_profit']);

        $response = $this->actingAs($this->owner)->get(route('reports.index'));
        $response->assertStatus(200);
        $response->assertSee('Pendapatan Bersih (Laba)');
        $response->assertSee('Rp 150.000');
    }
}
