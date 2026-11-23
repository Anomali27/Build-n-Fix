<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'cost_price')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->unsignedBigInteger('cost_price')->default(0)->after('price');
            });

            DB::table('products')
                ->where('cost_price', 0)
                ->update([
                    'cost_price' => DB::raw('ROUND(price * 0.78, -2)'),
                ]);
        }

        if (! Schema::hasColumn('order_items', 'unit_cost')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->unsignedBigInteger('unit_cost')->default(0)->after('unit_price');
            });

            DB::table('order_items')
                ->where('unit_cost', 0)
                ->update([
                    'unit_cost' => DB::raw('ROUND(unit_price * 0.78, -2)'),
                ]);
        }

        if (! Schema::hasColumn('product_supplier', 'supply_price')) {
            Schema::table('product_supplier', function (Blueprint $table): void {
                $table->unsignedBigInteger('supply_price')->nullable()->after('supplier_id');
            });
        }

        if (! Schema::hasTable('stock_procurements')) {
            Schema::create('stock_procurements', function (Blueprint $table): void {
                $table->id();
                $table->string('request_number', 50)->unique();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
                $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('type', 30)->default('restock_request')->index(); // restock_request | direct_purchase
                $table->string('status', 30)->default('pending')->index(); // pending | completed | rejected
                $table->unsignedInteger('requested_qty');
                $table->unsignedInteger('approved_qty')->nullable();
                $table->unsignedBigInteger('unit_cost')->default(0);
                $table->unsignedBigInteger('total_cost')->default(0);
                $table->string('notes')->nullable();
                $table->string('owner_notes')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_procurements');

        if (Schema::hasColumn('product_supplier', 'supply_price')) {
            Schema::table('product_supplier', function (Blueprint $table): void {
                $table->dropColumn('supply_price');
            });
        }

        if (Schema::hasColumn('order_items', 'unit_cost')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->dropColumn('unit_cost');
            });
        }

        if (Schema::hasColumn('products', 'cost_price')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropColumn('cost_price');
            });
        }
    }
};
