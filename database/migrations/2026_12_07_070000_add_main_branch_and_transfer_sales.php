<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('branches') && ! Schema::hasColumn('branches', 'is_main')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->boolean('is_main')->default(false);
            });
        }

        if (Schema::hasTable('sales') && ! Schema::hasColumn('sales', 'stock_transfer_id')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->foreignId('stock_transfer_id')->nullable()->unique()
                    ->constrained('stock_transfers', 'transfer_id')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Keep branch designation and linked sales history on rollback.
    }
};
