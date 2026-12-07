<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->renameLegacyId('customers', 'customer_id');
        $this->renameLegacyId('sales', 'sale_id');
        $this->renameLegacyId('sale_items', 'sale_item_id');

        if (Schema::hasTable('customers')) {
            Schema::table('customers', function (Blueprint $table) {
                if (! Schema::hasColumn('customers', 'name')) $table->string('name')->default('');
                if (! Schema::hasColumn('customers', 'phone')) $table->string('phone', 50)->nullable()->index();
                if (! Schema::hasColumn('customers', 'email')) $table->string('email')->nullable()->index();
                if (! Schema::hasColumn('customers', 'address')) $table->string('address')->nullable();
                if (! Schema::hasColumn('customers', 'note')) $table->text('note')->nullable();
                if (! Schema::hasColumn('customers', 'created_at')) $table->timestamps();
            });
        }

        if (Schema::hasTable('sales')) {
            Schema::table('sales', function (Blueprint $table) {
                if (! Schema::hasColumn('sales', 'sale_type')) $table->enum('sale_type', ['CUSTOMER', 'BRANCH'])->default('CUSTOMER');
                if (! Schema::hasColumn('sales', 'customer_id')) $table->foreignId('customer_id')->nullable()->constrained('customers', 'customer_id')->restrictOnDelete();
                if (! Schema::hasColumn('sales', 'branch_id')) $table->foreignId('branch_id')->nullable()->constrained('branches', 'branch_id')->restrictOnDelete();
                if (! Schema::hasColumn('sales', 'warehouse_id')) $table->foreignId('warehouse_id')->nullable()->constrained('warehouses', 'warehouse_id')->restrictOnDelete();
                if (! Schema::hasColumn('sales', 'buyer_branch_id')) $table->foreignId('buyer_branch_id')->nullable()->constrained('branches', 'branch_id')->restrictOnDelete();
                if (! Schema::hasColumn('sales', 'currency')) $table->enum('currency', ['USD', 'AFN'])->default('USD');
                if (! Schema::hasColumn('sales', 'exchange_rate')) $table->decimal('exchange_rate', 18, 6)->default(1);
                if (! Schema::hasColumn('sales', 'total_amount')) $table->decimal('total_amount', 18, 2)->default(0);
                if (! Schema::hasColumn('sales', 'total_cost')) $table->decimal('total_cost', 18, 2)->default(0);
                if (! Schema::hasColumn('sales', 'amount_paid')) $table->decimal('amount_paid', 18, 2)->default(0);
                if (! Schema::hasColumn('sales', 'due_amount')) $table->decimal('due_amount', 18, 2)->default(0);
                if (! Schema::hasColumn('sales', 'profit_loss')) $table->decimal('profit_loss', 18, 2)->default(0);
                if (! Schema::hasColumn('sales', 'sale_date')) $table->dateTime('sale_date')->nullable();
                if (! Schema::hasColumn('sales', 'request_token')) $table->uuid('request_token')->nullable()->unique();
            });

            foreach ([['sale_type', 'sale_date'], ['customer_id', 'sale_date'], ['buyer_branch_id', 'sale_date']] as $columns) {
                $indexName = 'sales_'.implode('_', $columns).'_index';
                if (Schema::hasColumns('sales', $columns) && ! Schema::hasIndex('sales', $indexName)) {
                    Schema::table('sales', fn (Blueprint $table) => $table->index($columns, $indexName));
                }
            }
        }

        if (Schema::hasTable('sale_items')) {
            Schema::table('sale_items', function (Blueprint $table) {
                if (! Schema::hasColumn('sale_items', 'sale_id')) $table->foreignId('sale_id')->constrained('sales', 'sale_id')->cascadeOnDelete();
                if (! Schema::hasColumn('sale_items', 'product_id')) $table->foreignId('product_id')->constrained('products', 'product_id')->restrictOnDelete();
                if (! Schema::hasColumn('sale_items', 'quantity')) $table->decimal('quantity', 18, 3)->default(0);
                if (! Schema::hasColumn('sale_items', 'unit_price')) $table->decimal('unit_price', 18, 4)->default(0);
                if (! Schema::hasColumn('sale_items', 'total_price')) $table->decimal('total_price', 18, 2)->default(0);
                if (! Schema::hasColumn('sale_items', 'unit_cost_usd')) $table->decimal('unit_cost_usd', 18, 4)->default(0);
                if (! Schema::hasColumn('sale_items', 'cost_amount')) $table->decimal('cost_amount', 18, 2)->default(0);
                if (! Schema::hasColumn('sale_items', 'created_at')) $table->timestamps();
            });
            if (Schema::hasColumns('sale_items', ['sale_id', 'product_id']) && ! Schema::hasIndex('sale_items', 'sale_items_sale_id_product_id_index')) {
                Schema::table('sale_items', fn (Blueprint $table) => $table->index(['sale_id', 'product_id']));
            }
        }
    }

    private function renameLegacyId(string $tableName, string $newId): void
    {
        if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'id') && ! Schema::hasColumn($tableName, $newId)) {
            Schema::table($tableName, fn (Blueprint $table) => $table->renameColumn('id', $newId));
        }
    }

    public function down(): void
    {
        // Sales and payment history should survive a schema rollback.
    }
};
