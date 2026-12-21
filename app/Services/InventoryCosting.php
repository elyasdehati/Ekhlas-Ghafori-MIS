<?php

namespace App\Services;

use App\Models\Purchase;
use App\Models\SaleItem;
use App\Models\StockTransfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryCosting
{
    public function receivePurchase(Purchase $purchase): void
    {
        foreach ($purchase->items as $item) {
            DB::table('inventory_cost_layers')->updateOrInsert(
                ['purchase_item_id' => $item->purchase_item_id, 'parent_layer_id' => null],
                [
                    'product_id' => $item->product_id, 'location_type' => 'warehouse',
                    'location_id' => $purchase->warehouse_id, 'received_quantity' => $item->quantity,
                    'remaining_quantity' => $item->quantity, 'unit_cost_usd' => $item->unit_cost_usd,
                    'acquired_at' => $purchase->date?->format('Y-m-d').' 00:00:00',
                    'created_at' => now(), 'updated_at' => now(),
                ]
            );
        }
    }

    public function reversePurchase(Purchase $purchase): void
    {
        foreach ($purchase->items as $item) {
            $layers = DB::table('inventory_cost_layers')->where('purchase_item_id', $item->purchase_item_id)->lockForUpdate()->get();
            $remaining = '0.000';
            foreach ($layers as $layer) {
                $remaining = bcadd($remaining, (string) $layer->remaining_quantity, 3);
                if (DB::table('sale_item_cost_allocations')->where('layer_id', $layer->layer_id)->exists()) {
                    throw ValidationException::withMessages(['status' => 'لغو خرید ممکن نیست؛ این محموله در سابقهٔ فروش ثبت شده است.']);
                }
                if ($layer->parent_layer_id !== null || $layer->location_type !== 'warehouse'
                    || (int) $layer->location_id !== (int) $purchase->warehouse_id) {
                    throw ValidationException::withMessages(['status' => 'لغو خرید ممکن نیست؛ بخشی از محموله منتقل یا مصرف شده است. ابتدا انتقال‌های وابسته را لغو کنید.']);
                }
            }
            if (bccomp($remaining, (string) $item->quantity, 3) !== 0) {
                throw ValidationException::withMessages(['status' => 'لغو خرید ممکن نیست؛ بخشی از محموله مصرف شده است.']);
            }
            DB::table('inventory_cost_layers')->where('purchase_item_id', $item->purchase_item_id)->delete();
        }
    }

    public function move(StockTransfer $transfer, ?int $sourceLayerId = null): array
    {
        $remaining = (string) $transfer->quantity;
        $selectedCost = null;
        if ($sourceLayerId) {
            $selectedLayer = DB::table('inventory_cost_layers')->where('layer_id', $sourceLayerId)
                ->where('product_id', $transfer->product_id)->where('location_type', $transfer->from_location_type)
                ->where('location_id', $transfer->from_location_id)->where('remaining_quantity', '>', 0)->lockForUpdate()->first();
            if (! $selectedLayer) {
                throw ValidationException::withMessages(['cost_layer_id' => 'محمولهٔ انتخاب‌شده در موقعیت مبدأ موجود نیست.']);
            }
            $selectedCost = (string) $selectedLayer->unit_cost_usd;
        }
        $sources = DB::table('inventory_cost_layers')->where('product_id', $transfer->product_id)
            ->where('location_type', $transfer->from_location_type)->where('location_id', $transfer->from_location_id)
            ->when($selectedCost !== null, fn ($query) => $query->where('unit_cost_usd', $selectedCost))
            ->where('remaining_quantity', '>', 0)->orderBy('acquired_at')->orderBy('layer_id')->lockForUpdate()->get();
        $moved = [];

        foreach ($sources as $source) {
            if (bccomp($remaining, '0', 3) <= 0) break;
            $quantity = bccomp((string) $source->remaining_quantity, $remaining, 3) < 0
                ? (string) $source->remaining_quantity : $remaining;
            DB::table('inventory_cost_layers')->where('layer_id', $source->layer_id)->update([
                'remaining_quantity' => bcsub((string) $source->remaining_quantity, $quantity, 3), 'updated_at' => now(),
            ]);
            $destinationId = DB::table('inventory_cost_layers')->insertGetId([
                'product_id' => $source->product_id, 'purchase_item_id' => $source->purchase_item_id,
                'parent_layer_id' => $source->layer_id, 'location_type' => $transfer->to_location_type,
                'location_id' => $transfer->to_location_id, 'received_quantity' => $quantity,
                'remaining_quantity' => $quantity, 'unit_cost_usd' => $source->unit_cost_usd,
                'acquired_at' => $source->acquired_at,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('stock_transfer_cost_allocations')->insert([
                'transfer_id' => $transfer->transfer_id, 'source_layer_id' => $source->layer_id,
                'destination_layer_id' => $destinationId, 'quantity' => $quantity,
            ]);
            $moved[] = ['layer_id' => $destinationId, 'quantity' => $quantity, 'unit_cost_usd' => (string) $source->unit_cost_usd];
            $remaining = bcsub($remaining, $quantity, 3);
        }

        if (bccomp($remaining, '0', 3) !== 0) {
            throw ValidationException::withMessages(['quantity' => 'برای این موقعیت، بهای محمولهٔ موجودی کامل ثبت نشده است؛ انتقال انجام نشد.']);
        }

        return $moved;
    }

    public function reverseTransfer(StockTransfer $transfer): void
    {
        $allocations = DB::table('stock_transfer_cost_allocations')->where('transfer_id', $transfer->transfer_id)->lockForUpdate()->get();
        $quantity = '0.000';
        foreach ($allocations as $allocation) {
            $destination = DB::table('inventory_cost_layers')->where('layer_id', $allocation->destination_layer_id)->lockForUpdate()->first();
            $source = DB::table('inventory_cost_layers')->where('layer_id', $allocation->source_layer_id)->lockForUpdate()->first();
            if (DB::table('sale_item_cost_allocations')->where('layer_id', $allocation->destination_layer_id)->exists()) {
                throw ValidationException::withMessages(['transfer' => 'این محموله در سابقهٔ فروش استفاده شده است و انتقالش قابل لغو نیست.']);
            }
            if (! $destination || ! $source || bccomp((string) $destination->remaining_quantity, (string) $allocation->quantity, 3) < 0) {
                throw ValidationException::withMessages(['transfer' => 'لغو انتقال ممکن نیست؛ بخشی از همان محموله در مقصد مصرف یا دوباره منتقل شده است.']);
            }
            DB::table('inventory_cost_layers')->where('layer_id', $source->layer_id)->update([
                'remaining_quantity' => bcadd((string) $source->remaining_quantity, (string) $allocation->quantity, 3), 'updated_at' => now(),
            ]);
            DB::table('stock_transfer_cost_allocations')->where('id', $allocation->id)->delete();
            DB::table('inventory_cost_layers')->where('layer_id', $destination->layer_id)->delete();
            $quantity = bcadd($quantity, (string) $allocation->quantity, 3);
        }
        if (bccomp($quantity, (string) $transfer->quantity, 3) !== 0) {
            throw ValidationException::withMessages(['transfer' => 'رکورد بهای محمولهٔ این انتقال پیدا نشد؛ انتقال دست‌نخورده ماند.']);
        }
        DB::table('stock_transfer_cost_allocations')->where('transfer_id', $transfer->transfer_id)->delete();
    }

    public function consume(int $productId, string $locationType, int $locationId, string $quantity, ?int $layerId = null): array
    {
        $remaining = $quantity;
        $allocations = [];
        $costUsd = '0.000000';
        $selectedCost = null;
        if ($layerId) {
            $selectedLayer = DB::table('inventory_cost_layers')->where('layer_id', $layerId)
                ->where('product_id', $productId)->where('location_type', $locationType)->where('location_id', $locationId)
                ->where('remaining_quantity', '>', 0)->lockForUpdate()->first();
            if (! $selectedLayer) {
                throw ValidationException::withMessages(['items' => 'محمولهٔ انتخاب‌شده برای این محصول و موقعیت در دسترس نیست.']);
            }
            $selectedCost = (string) $selectedLayer->unit_cost_usd;
        }
        $layers = DB::table('inventory_cost_layers')->where('product_id', $productId)
            ->where('location_type', $locationType)->where('location_id', $locationId)
            ->when($selectedCost !== null, fn ($query) => $query->where('unit_cost_usd', $selectedCost))
            ->where('remaining_quantity', '>', 0)->orderBy('acquired_at')->orderBy('layer_id')->lockForUpdate()->get();

        foreach ($layers as $layer) {
            if (bccomp($remaining, '0', 3) <= 0) break;
            $used = bccomp((string) $layer->remaining_quantity, $remaining, 3) < 0
                ? (string) $layer->remaining_quantity : $remaining;
            DB::table('inventory_cost_layers')->where('layer_id', $layer->layer_id)->update([
                'remaining_quantity' => bcsub((string) $layer->remaining_quantity, $used, 3), 'updated_at' => now(),
            ]);
            $costUsd = bcadd($costUsd, bcmul($used, (string) $layer->unit_cost_usd, 6), 6);
            $allocations[] = ['layer_id' => (int) $layer->layer_id, 'quantity' => $used];
            $remaining = bcsub($remaining, $used, 3);
        }

        if (bccomp($remaining, '0', 3) !== 0) {
            throw ValidationException::withMessages(['items' => 'بهای محمولهٔ موجودی با تعداد موجودی هم‌خوانی ندارد؛ فروش ثبت نشد. موجودی را بررسی کنید.']);
        }

        return ['allocations' => $allocations, 'cost_usd' => $costUsd, 'unit_cost_usd' => bcdiv($costUsd, $quantity, 4)];
    }

    public function attachSaleItem(SaleItem $item, array $allocations): void
    {
        foreach ($allocations as $allocation) {
            DB::table('sale_item_cost_allocations')->insert([
                'sale_item_id' => $item->sale_item_id, 'layer_id' => $allocation['layer_id'],
                'quantity' => $allocation['quantity'], 'returned_quantity' => '0.000',
            ]);
        }
    }

    public function restoreSaleItem(SaleItem $item, ?string $quantity = null): string
    {
        $need = $quantity ?? (string) $item->quantity;
        $costUsd = '0.000000';
        $allocations = DB::table('sale_item_cost_allocations')->where('sale_item_id', $item->sale_item_id)->orderBy('id')->lockForUpdate()->get();
        foreach ($allocations as $allocation) {
            if (bccomp($need, '0', 3) <= 0) break;
            $available = bcsub((string) $allocation->quantity, (string) $allocation->returned_quantity, 3);
            if (bccomp($available, '0', 3) <= 0) continue;
            $restored = bccomp($available, $need, 3) < 0 ? $available : $need;
            $layer = DB::table('inventory_cost_layers')->where('layer_id', $allocation->layer_id)->lockForUpdate()->first();
            if (! $layer) {
                throw ValidationException::withMessages(['items' => 'محمولهٔ خرید مربوط به برگشت دیگر وجود ندارد؛ عملیات متوقف شد.']);
            }
            DB::table('inventory_cost_layers')->where('layer_id', $allocation->layer_id)->update([
                'remaining_quantity' => bcadd((string) $layer->remaining_quantity, $restored, 3), 'updated_at' => now(),
            ]);
            DB::table('sale_item_cost_allocations')->where('id', $allocation->id)->update([
                'returned_quantity' => bcadd((string) $allocation->returned_quantity, $restored, 3),
            ]);
            $costUsd = bcadd($costUsd, bcmul($restored, (string) $layer->unit_cost_usd, 6), 6);
            $need = bcsub($need, $restored, 3);
        }
        if (bccomp($need, '0', 3) !== 0) {
            throw ValidationException::withMessages(['items' => 'ردیف بهای تمام‌شدهٔ این فروش ناقص است؛ عملیات متوقف شد.']);
        }
        return $costUsd;
    }

    public function returnBranchSaleItem(SaleItem $item, int $transferId, string $quantity): string
    {
        $need = $quantity;
        $costUsd = '0.000000';
        $allocations = DB::table('sale_item_cost_allocations')->where('sale_item_id', $item->sale_item_id)->orderBy('id')->lockForUpdate()->get();
        foreach ($allocations as $allocation) {
            if (bccomp($need, '0', 3) <= 0) break;
            $available = bcsub((string) $allocation->quantity, (string) $allocation->returned_quantity, 3);
            if (bccomp($available, '0', 3) <= 0) continue;
            $returned = bccomp($available, $need, 3) < 0 ? $available : $need;
            $transferAllocation = DB::table('stock_transfer_cost_allocations')
                ->where('transfer_id', $transferId)->where('destination_layer_id', $allocation->layer_id)->lockForUpdate()->first();
            $destination = DB::table('inventory_cost_layers')->where('layer_id', $allocation->layer_id)->lockForUpdate()->first();
            $source = $transferAllocation
                ? DB::table('inventory_cost_layers')->where('layer_id', $transferAllocation->source_layer_id)->lockForUpdate()->first()
                : null;
            if (! $transferAllocation || ! $destination || ! $source || bccomp((string) $destination->remaining_quantity, $returned, 3) < 0) {
                throw ValidationException::withMessages(['items' => 'برگشت شعبه ممکن نیست؛ همان محموله در شعبه موجود نیست.']);
            }
            DB::table('inventory_cost_layers')->where('layer_id', $destination->layer_id)->update([
                'remaining_quantity' => bcsub((string) $destination->remaining_quantity, $returned, 3), 'updated_at' => now(),
            ]);
            DB::table('inventory_cost_layers')->where('layer_id', $source->layer_id)->update([
                'remaining_quantity' => bcadd((string) $source->remaining_quantity, $returned, 3), 'updated_at' => now(),
            ]);
            DB::table('sale_item_cost_allocations')->where('id', $allocation->id)->update([
                'returned_quantity' => bcadd((string) $allocation->returned_quantity, $returned, 3),
            ]);
            $costUsd = bcadd($costUsd, bcmul($returned, (string) $destination->unit_cost_usd, 6), 6);
            $need = bcsub($need, $returned, 3);
        }
        if (bccomp($need, '0', 3) !== 0) {
            throw ValidationException::withMessages(['items' => 'بهای محمولهٔ فروش شعبه برای مقدار برگشت‌شده پیدا نشد.']);
        }
        return $costUsd;
    }

    public function transferSaleCost(StockTransfer $transfer): array
    {
        $allocations = DB::table('stock_transfer_cost_allocations as allocation')
            ->join('inventory_cost_layers as layer', 'layer.layer_id', '=', 'allocation.destination_layer_id')
            ->where('allocation.transfer_id', $transfer->transfer_id)
            ->get(['allocation.destination_layer_id', 'allocation.quantity', 'layer.unit_cost_usd']);
        $quantity = '0.000';
        $costUsd = '0.000000';
        foreach ($allocations as $allocation) {
            $quantity = bcadd($quantity, (string) $allocation->quantity, 3);
            $costUsd = bcadd($costUsd, bcmul((string) $allocation->quantity, (string) $allocation->unit_cost_usd, 6), 6);
        }
        if (bccomp($quantity, (string) $transfer->quantity, 3) !== 0) {
            throw ValidationException::withMessages(['transfer' => 'بهای محمولهٔ انتقال پیدا نشد؛ فروش شعبه ثبت نشد.']);
        }
        return ['cost_usd' => $costUsd, 'unit_cost_usd' => bcdiv($costUsd, $quantity, 4), 'allocations' => $allocations->map(fn ($row) => [
            'layer_id' => (int) $row->destination_layer_id,
            'quantity' => (string) $row->quantity,
        ])->all()];
    }

    public function availableForLocation(string $type, int $locationId, ?int $saleId = null): array
    {
        $layers = DB::table('inventory_cost_layers')->where('location_type', $type)->where('location_id', $locationId)
            ->orderBy('acquired_at')->orderBy('layer_id')
            ->get(['layer_id', 'product_id', 'remaining_quantity', 'unit_cost_usd'])->keyBy('layer_id');
        if ($saleId) {
            $items = DB::table('sale_items')->where('sale_id', $saleId)->pluck('sale_item_id');
            $allocations = DB::table('sale_item_cost_allocations')->whereIn('sale_item_id', $items)->get();
            foreach ($allocations as $allocation) {
                $layer = $layers->get($allocation->layer_id);
                if ($layer) $layer->remaining_quantity = bcadd((string) $layer->remaining_quantity, (string) $allocation->quantity, 3);
            }
        }
        return $layers->groupBy('product_id')->map(fn ($rows) => $this->groupCostLayers($rows->map(fn ($row) => [
            'layer_id' => (int) $row->layer_id, 'quantity' => (string) $row->remaining_quantity, 'unit_cost_usd' => (string) $row->unit_cost_usd,
        ])))->all();
    }

    public function layersByProduct(): array
    {
        return DB::table('inventory_cost_layers')->where('remaining_quantity', '>', 0)
            ->orderBy('acquired_at')->orderBy('layer_id')
            ->get(['layer_id', 'product_id', 'location_type', 'location_id', 'remaining_quantity', 'unit_cost_usd'])
            ->groupBy('product_id')->map(fn ($productRows) => $productRows->groupBy(fn ($row) => $row->location_type.':'.$row->location_id)
                ->map(fn ($rows) => $this->groupCostLayers($rows->map(fn ($row) => [
                    'layer_id' => (int) $row->layer_id,
                    'quantity' => (string) $row->remaining_quantity,
                    'unit_cost_usd' => (string) $row->unit_cost_usd,
                ])))->all())->all();
    }

    private function groupCostLayers($layers): array
    {
        return $layers->groupBy(fn ($layer) => number_format((float) $layer['unit_cost_usd'], 4, '.', ''))
            ->map(function ($sameCost) {
                $first = $sameCost->sortBy('layer_id')->first();
                $quantity = '0.000';
                foreach ($sameCost as $layer) {
                    $quantity = bcadd($quantity, (string) $layer['quantity'], 3);
                }
                return ['layer_id' => (int) $first['layer_id'], 'quantity' => $quantity, 'unit_cost_usd' => (string) $first['unit_cost_usd']];
            })->values()->all();
    }
}
