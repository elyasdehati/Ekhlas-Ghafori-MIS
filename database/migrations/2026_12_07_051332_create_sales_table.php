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
        Schema::create('sales', function (Blueprint $table) {
            $table->id('sale_id');
            $table->enum('sale_type', ['CUSTOMER', 'BRANCH']);
            $table->foreignId('customer_id')->nullable()->constrained('customers', 'customer_id')->restrictOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches', 'branch_id')->restrictOnDelete();
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses', 'warehouse_id')->restrictOnDelete();
            $table->foreignId('buyer_branch_id')->nullable()->constrained('branches', 'branch_id')->restrictOnDelete();
            $table->foreignId('stock_transfer_id')->nullable()->unique()->constrained('stock_transfers', 'transfer_id')->restrictOnDelete();
            $table->enum('currency', ['USD', 'AFN'])->default('USD');
            $table->decimal('exchange_rate', 18, 6)->default(1);
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->decimal('total_cost', 18, 2)->default(0);
            $table->decimal('amount_paid', 18, 2)->default(0);
            $table->decimal('due_amount', 18, 2)->default(0);
            $table->decimal('profit_loss', 18, 2)->default(0);
            $table->dateTime('sale_date');
            $table->uuid('request_token')->unique();
            $table->timestamps();
            $table->index(['sale_type', 'sale_date']);
            $table->index(['customer_id', 'sale_date']);
            $table->index(['buyer_branch_id', 'sale_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
