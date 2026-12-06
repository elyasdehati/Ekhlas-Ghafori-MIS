<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('purchases', 'warehouse_id')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->foreignId('warehouse_id')->nullable()->after('supplier_id')
                    ->constrained('warehouses', 'warehouse_id')->restrictOnDelete();
            });
        }
        if (! Schema::hasColumn('purchases', 'stock_updated_at')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->timestamp('stock_updated_at')->nullable();
            });
        }

        if (Schema::hasTable('stock_transfers') && ! Schema::hasColumn('stock_transfers', 'request_token')) {
            Schema::table('stock_transfers', function (Blueprint $table) {
                $table->uuid('request_token')->nullable()->unique();
            });
        }

        if (! Schema::hasTable('stocks')) {
            return;
        }

        $invalidLocation = DB::table('stocks')->where(function ($query) {
            $query->whereNull('warehouse_id')->whereNull('branch_id');
        })->orWhere(function ($query) {
            $query->whereNotNull('warehouse_id')->whereNotNull('branch_id');
        })->exists();

        $duplicateWarehouse = DB::table('stocks')->whereNotNull('warehouse_id')
            ->select('product_id', 'warehouse_id')->groupBy('product_id', 'warehouse_id')->havingRaw('COUNT(*) > 1')->exists();
        $duplicateBranch = DB::table('stocks')->whereNotNull('branch_id')
            ->select('product_id', 'branch_id')->groupBy('product_id', 'branch_id')->havingRaw('COUNT(*) > 1')->exists();

        if ($invalidLocation || $duplicateWarehouse || $duplicateBranch) {
            throw new RuntimeException('Stock rows contain an invalid location or duplicate product/location pair. Resolve these rows before applying the stock constraints; no rows were changed.');
        }

        foreach ([
            ['stocks_product_warehouse_unique', ['product_id', 'warehouse_id']],
            ['stocks_product_branch_unique', ['product_id', 'branch_id']],
        ] as [$name, $columns]) {
            if (! Schema::hasIndex('stocks', $name)) {
                Schema::table('stocks', function (Blueprint $table) use ($name, $columns) {
                    $table->unique($columns, $name);
                });
            }
        }

        $this->setRestrictForeignKey('product_id', 'products', 'product_id');
        $this->setRestrictForeignKey('warehouse_id', 'warehouses', 'warehouse_id');
        $this->setRestrictForeignKey('branch_id', 'branches', 'branch_id');

        if (DB::getDriverName() === 'mysql') {
            $checkExists = DB::table('information_schema.TABLE_CONSTRAINTS')
                ->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())
                ->where('TABLE_NAME', 'stocks')
                ->where('CONSTRAINT_NAME', 'stocks_exactly_one_location')
                ->where('CONSTRAINT_TYPE', 'CHECK')
                ->exists();

            if (! $checkExists) {
                DB::statement('ALTER TABLE stocks ADD CONSTRAINT stocks_exactly_one_location CHECK ((warehouse_id IS NOT NULL AND branch_id IS NULL) OR (warehouse_id IS NULL AND branch_id IS NOT NULL))');
            }
        }
    }

    private function setRestrictForeignKey(string $column, string $table, string $key): void
    {
        $existing = collect(Schema::getForeignKeys('stocks'))->first(fn (array $foreignKey) => $foreignKey['columns'] === [$column]);
        if ($existing && strtolower((string) $existing['on_delete']) === 'restrict') {
            return;
        }

        if ($existing) {
            Schema::table('stocks', fn (Blueprint $blueprint) => $blueprint->dropForeign($existing['name']));
        }

        Schema::table('stocks', function (Blueprint $blueprint) use ($column, $table, $key) {
            $blueprint->foreign($column)->references($key)->on($table)->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Stock and purchase receipt data is operational history; keep its safety constraints and receipt columns on rollback.
    }
};
