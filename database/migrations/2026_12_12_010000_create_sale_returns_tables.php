<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_returns', function (Blueprint $table) {
            $table->id('return_id');
            $table->foreignId('sale_id')->constrained('sales', 'sale_id')->restrictOnDelete();
            $table->foreignId('account_id')->nullable()->constrained('accounts', 'account_id')->restrictOnDelete();
            $table->uuid('request_token')->unique();
            $table->dateTime('return_date');
            $table->enum('currency', ['USD', 'AFN']);
            $table->decimal('return_amount', 18, 2);
            $table->decimal('cost_amount', 18, 2);
            $table->decimal('due_reduction', 18, 2);
            $table->decimal('refund_amount', 18, 2);
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['sale_id', 'return_date']);
        });

        Schema::create('sale_return_items', function (Blueprint $table) {
            $table->id('return_item_id');
            $table->foreignId('return_id')->constrained('sale_returns', 'return_id')->restrictOnDelete();
            $table->foreignId('sale_item_id')->constrained('sale_items', 'sale_item_id')->restrictOnDelete();
            $table->decimal('quantity', 18, 3);
            $table->decimal('amount', 18, 2);
            $table->decimal('cost_amount', 18, 2);
            $table->timestamps();
            $table->unique(['return_id', 'sale_item_id']);
            $table->index('sale_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_return_items');
        Schema::dropIfExists('sale_returns');
    }
};
