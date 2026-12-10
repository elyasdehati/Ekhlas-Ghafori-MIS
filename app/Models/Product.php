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

    /** Weighted unit purchase cost, in USD, from received purchase records. */
    public static function purchaseUnitCostsUsd(iterable $productIds): Collection
    {
        $ids = collect($productIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        return PurchaseItem::query()
            ->selectRaw('product_id, CAST(SUM(quantity * unit_cost_usd) / NULLIF(SUM(quantity), 0) AS DECIMAL(18, 4)) AS purchase_unit_cost_usd')
            ->whereIn('product_id', $ids)
            ->whereHas('purchase', fn ($query) => $query->where('status', 'received'))
            ->groupBy('product_id')
            ->pluck('purchase_unit_cost_usd', 'product_id');
    }

    /** Weighted purchase cost in the currency used by the product's latest received purchase. */
    public static function purchaseUnitCostsInLatestCurrency(iterable $productIds): Collection
    {
        $ids = collect($productIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        $costs = PurchaseItem::query()
            ->join('purchases', 'purchases.purchase_id', '=', 'purchase_items.purchase_id')
            ->selectRaw('purchase_items.product_id, purchases.currency, CAST(SUM(purchase_items.quantity * purchase_items.unit_cost) / NULLIF(SUM(purchase_items.quantity), 0) AS DECIMAL(18, 4)) AS unit_cost, MAX(purchases.date) AS latest_date, MAX(purchases.purchase_id) AS latest_purchase_id')
            ->whereIn('purchase_items.product_id', $ids)
            ->where('purchases.status', 'received')
            ->groupBy('purchase_items.product_id', 'purchases.currency')
            ->get();

        return $costs->groupBy('product_id')->map(function (Collection $productCosts) {
            $latest = $productCosts->sortByDesc(fn ($cost) => [$cost->latest_date, (int) $cost->latest_purchase_id])->first();

            return ['amount' => (string) $latest->unit_cost, 'currency' => $latest->currency];
        });
    }
}
