<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Preserve an existing stock table and its inventory; the hardening migration
        // validates and adds the constraints it can safely apply afterward.
        if (Schema::hasTable('stocks')) {
            return;
        }

        Schema::create('stocks', function (Blueprint $table) {
            $table->id('stock_id');
            $table->foreignId('product_id')->constrained('products', 'product_id')->restrictOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses', 'warehouse_id')->restrictOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches', 'branch_id')->restrictOnDelete();
            $table->decimal('quantity', 18, 3)->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'warehouse_id'], 'stocks_product_warehouse_unique');
            $table->unique(['product_id', 'branch_id'], 'stocks_product_branch_unique');
            $table->index(['warehouse_id', 'product_id']);
            $table->index(['branch_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Inventory history must not be removed by rolling back a schema migration.
    }
};
