<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The current installation has no sales. Refuse an unsafe silent backfill on
        // another database; legacy sale costs remain intact and need explicit mapping.
        if (DB::table('sales')->exists()) {
            throw new RuntimeException('Inventory cost layers were not created because legacy sales exist. Existing sale rows were preserved; reconcile their historical batches before applying this migration.');
        }

        Schema::create('inventory_cost_layers', function (Blueprint $table) {
            $table->id('layer_id');
            $table->foreignId('product_id')->constrained('products', 'product_id')->restrictOnDelete();
            $table->foreignId('purchase_item_id')->nullable()->constrained('purchase_items', 'purchase_item_id')->restrictOnDelete();
            $table->foreignId('parent_layer_id')->nullable()->constrained('inventory_cost_layers', 'layer_id')->restrictOnDelete();
            $table->string('location_type', 16);
            $table->unsignedBigInteger('location_id');
            $table->decimal('received_quantity', 18, 3);
            $table->decimal('remaining_quantity', 18, 3);
            $table->decimal('unit_cost_usd', 18, 4);
            $table->dateTime('acquired_at');
            $table->timestamps();
            $table->index(['product_id', 'location_type', 'location_id', 'layer_id'], 'cost_layers_fifo_idx');
        });

        Schema::create('stock_transfer_cost_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfer_id')->constrained('stock_transfers', 'transfer_id')->cascadeOnDelete();
            $table->foreignId('source_layer_id')->constrained('inventory_cost_layers', 'layer_id')->restrictOnDelete();
            $table->foreignId('destination_layer_id')->constrained('inventory_cost_layers', 'layer_id')->restrictOnDelete();
            $table->decimal('quantity', 18, 3);
            $table->unique(['transfer_id', 'destination_layer_id'], 'transfer_cost_destination_unique');
        });

        Schema::create('sale_item_cost_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_item_id')->constrained('sale_items', 'sale_item_id')->cascadeOnDelete();
            $table->foreignId('layer_id')->constrained('inventory_cost_layers', 'layer_id')->restrictOnDelete();
            $table->decimal('quantity', 18, 3);
            $table->decimal('returned_quantity', 18, 3)->default(0);
            $table->index(['sale_item_id', 'layer_id'], 'sale_item_cost_layer_idx');
        });

        // Seed exact purchase layers and replay transfers. Legacy sale rows keep their
        // saved costs; their batch identity cannot be inferred reliably from old data.
        $receivedItems = DB::table('purchase_items')
            ->join('purchases', 'purchases.purchase_id', '=', 'purchase_items.purchase_id')
            ->where('purchases.status', 'received')
            ->whereNotNull('purchases.warehouse_id')
            ->orderBy('purchases.date')->orderBy('purchases.purchase_id')->orderBy('purchase_items.purchase_item_id')
            ->get([
                'purchase_items.purchase_item_id', 'purchase_items.product_id', 'purchase_items.quantity',
                'purchase_items.unit_cost_usd', 'purchases.warehouse_id', 'purchases.date',
            ]);

        $layers = [];
        foreach ($receivedItems as $item) {
            $id = DB::table('inventory_cost_layers')->insertGetId([
                'product_id' => $item->product_id,
                'purchase_item_id' => $item->purchase_item_id,
                'location_type' => 'warehouse',
                'location_id' => $item->warehouse_id,
                'received_quantity' => $item->quantity,
                'remaining_quantity' => $item->quantity,
                'unit_cost_usd' => $item->unit_cost_usd,
                'acquired_at' => $item->date.' 00:00:00',
                'created_at' => $item->date.' 00:00:00',
                'updated_at' => now(),
            ]);
            $layers[$id] = (object) [
                'id' => $id, 'product_id' => (int) $item->product_id,
                'type' => 'warehouse', 'location_id' => (int) $item->warehouse_id,
                'remaining' => (string) $item->quantity, 'unit_cost_usd' => (string) $item->unit_cost_usd,
                'acquired_at' => $item->date.' 00:00:00',
            ];
        }

        $transfers = DB::table('stock_transfers')->where('status', 'completed')->orderBy('date')->orderBy('transfer_id')->get();
        foreach ($transfers as $transfer) {
            $need = (string) $transfer->quantity;
            $sourceType = $transfer->from_location_type;
            $sourceId = (int) $transfer->from_location_id;
            $destinationType = $transfer->to_location_type;
            $destinationId = (int) $transfer->to_location_id;
            foreach ($layers as $source) {
                if ($source->product_id !== (int) $transfer->product_id || $source->type !== $sourceType || $source->location_id !== $sourceId || bccomp($source->remaining, '0', 3) <= 0 || bccomp($need, '0', 3) <= 0) continue;
                $moved = bccomp($source->remaining, $need, 3) < 0 ? $source->remaining : $need;
                $source->remaining = bcsub($source->remaining, $moved, 3);
                DB::table('inventory_cost_layers')->where('layer_id', $source->id)->update(['remaining_quantity' => $source->remaining]);
                $destination = (object) [
                    'id' => DB::table('inventory_cost_layers')->insertGetId([
                        'product_id' => $source->product_id, 'purchase_item_id' => DB::table('inventory_cost_layers')->where('layer_id', $source->id)->value('purchase_item_id'),
                        'parent_layer_id' => $source->id, 'location_type' => $destinationType, 'location_id' => $destinationId,
                        'received_quantity' => $moved, 'remaining_quantity' => $moved, 'unit_cost_usd' => $source->unit_cost_usd,
                        'acquired_at' => $source->acquired_at,
                        'created_at' => $transfer->date, 'updated_at' => now(),
                    ]),
                    'product_id' => $source->product_id, 'type' => $destinationType, 'location_id' => $destinationId,
                    'remaining' => $moved, 'unit_cost_usd' => $source->unit_cost_usd, 'acquired_at' => $source->acquired_at,
                ];
                DB::table('stock_transfer_cost_allocations')->insert([
                    'transfer_id' => $transfer->transfer_id, 'source_layer_id' => $source->id,
                    'destination_layer_id' => $destination->id, 'quantity' => $moved,
                ]);
                $layers[$destination->id] = $destination;
                $need = bcsub($need, $moved, 3);
            }
            if (bccomp($need, '0', 3) !== 0) {
                throw new RuntimeException('Cannot seed inventory cost layers: transfer '.$transfer->transfer_id.' has no matching received purchase quantity.');
            }
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('sale_item_cost_allocations');
        Schema::dropIfExists('stock_transfer_cost_allocations');
        Schema::dropIfExists('inventory_cost_layers');
    }
};
