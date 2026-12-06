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
        // Transfer history may already exist in an installation that has not recorded
        // this migration. The compatibility migration adds the idempotency column.
        if (Schema::hasTable('stock_transfers')) {
            return;
        }

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id('transfer_id');
            $table->foreignId('product_id')->constrained('products', 'product_id')->restrictOnDelete();
            // Location can be either a warehouse or a branch; validate the IDs in application logic.
            $table->enum('from_location_type', ['warehouse', 'branch']);
            $table->unsignedBigInteger('from_location_id');
            $table->enum('to_location_type', ['warehouse', 'branch']);
            $table->unsignedBigInteger('to_location_id');
            $table->decimal('quantity', 18, 3);
            $table->dateTime('date');
            $table->uuid('request_token')->nullable()->unique();
            $table->string('status')->default('completed');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['from_location_type', 'from_location_id']);
            $table->index(['to_location_type', 'to_location_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Keep transfer audit history on migration rollback.
    }
};
