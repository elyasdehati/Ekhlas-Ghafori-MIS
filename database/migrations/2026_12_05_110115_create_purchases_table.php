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
        Schema::create('purchases', function (Blueprint $table) {
            $table->id('purchase_id');
            $table->foreignId('supplier_id')->constrained('suppliers', 'supplier_id')->restrictOnDelete();
            $table->date('date');
            $table->enum('currency', ['USD', 'AFN'])->default('USD');
            $table->decimal('exchange_rate', 18, 6)->default(1);
            $table->decimal('amount_usd', 18, 2)->default(0);
            $table->decimal('shipping_cost', 18, 2)->default(0);
            $table->decimal('other_costs', 18, 2)->default(0);
            $table->decimal('total_cost', 18, 2)->default(0);
            $table->string('status')->default('pending');
            $table->timestamps();
            $table->index('date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
