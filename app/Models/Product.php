<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Product extends Model
{
    protected $primaryKey = 'product_id';

    protected $guarded = [];

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class, 'product_id', 'product_id');
    }

    public function stockTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'product_id', 'product_id');
    }

    /** Latest received purchase line cost in USD, for a purchase form's suggested value. */
    public static function latestReceivedPurchaseCostsUsd(iterable $productIds): Collection
    {
        $ids = collect($productIds)->filter()->unique()->values();
        if ($ids->isEmpty()) return collect();

        return PurchaseItem::query()
            ->join('purchases', 'purchases.purchase_id', '=', 'purchase_items.purchase_id')
            ->whereIn('purchase_items.product_id', $ids)
            ->where('purchases.status', 'received')
            ->orderByDesc('purchases.date')->orderByDesc('purchases.purchase_id')->orderByDesc('purchase_items.purchase_item_id')
            ->get(['purchase_items.product_id', 'purchase_items.unit_cost_usd'])
            ->unique('product_id')->pluck('unit_cost_usd', 'product_id');
    }

    /** Received purchase lines grouped by their exact displayed unit price. */
    public static function receivedPurchaseCostHistory(iterable $productIds): Collection
    {
        $ids = collect($productIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        $history = PurchaseItem::query()
            ->join('purchases', 'purchases.purchase_id', '=', 'purchase_items.purchase_id')
            ->whereIn('purchase_items.product_id', $ids)
            ->where('purchases.status', 'received')
            ->orderByDesc('purchases.date')
            ->orderByDesc('purchases.purchase_id')
            ->get([
                'purchase_items.product_id',
                'purchase_items.quantity',
                'purchase_items.unit_cost',
                'purchases.purchase_id',
                'purchases.date',
                'purchases.currency',
            ])
            ->groupBy('product_id');

        return $history->map(fn ($items) => $items
            ->groupBy(fn ($item) => $item->currency.'|'.number_format((float) $item->unit_cost, 4, '.', ''))
            ->map(function ($samePrice) {
                $first = $samePrice->first();
                $quantity = '0.000';
                foreach ($samePrice as $item) {
                    $quantity = bcadd($quantity, (string) $item->quantity, 3);
                }
                return (object) [
                    'purchase_id' => $samePrice->pluck('purchase_id')->unique()->implode(', '),
                    'date' => $samePrice->pluck('date')->map(fn ($date) => (string) $date)->unique()->implode(', '),
                    'quantity' => $quantity,
                    'unit_cost' => (string) $first->unit_cost,
                    'currency' => $first->currency,
                ];
            })->values());
    }
}
