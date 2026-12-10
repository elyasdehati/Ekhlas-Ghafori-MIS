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
}
