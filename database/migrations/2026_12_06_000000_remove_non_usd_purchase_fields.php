<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $purchaseColumns = array_values(array_filter(
            ['amount_cny', 'cny_to_usd_rate'],
            fn (string $column) => Schema::hasColumn('purchases', $column)
        ));

        if ($purchaseColumns !== []) {
            Schema::table('purchases', function (Blueprint $table) use ($purchaseColumns) {
                $table->dropColumn($purchaseColumns);
            });
        }

        if (Schema::hasColumn('purchase_items', 'cost_currency')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                $table->dropColumn('cost_currency');
            });
        }
    }

    public function down(): void
    {
        $purchaseColumns = [];
        if (! Schema::hasColumn('purchases', 'amount_cny')) {
            $purchaseColumns[] = 'amount_cny';
        }
        if (! Schema::hasColumn('purchases', 'cny_to_usd_rate')) {
            $purchaseColumns[] = 'cny_to_usd_rate';
        }

        if ($purchaseColumns !== []) {
            Schema::table('purchases', function (Blueprint $table) use ($purchaseColumns) {
                foreach ($purchaseColumns as $column) {
                    if ($column === 'amount_cny') {
                        $table->decimal('amount_cny', 18, 2)->default(0);
                    } else {
                        $table->decimal('cny_to_usd_rate', 18, 6)->nullable();
                    }
                }
            });
        }

        if (! Schema::hasColumn('purchase_items', 'cost_currency')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                $table->string('cost_currency', 3)->default('USD');
            });
        }
    }
};
