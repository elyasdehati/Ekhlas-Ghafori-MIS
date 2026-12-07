<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockTransfer extends Model
{
    protected $primaryKey = 'transfer_id';

    protected $guarded = [];

    protected $casts = [
        'quantity' => 'decimal:3',
        'date' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'from_location_id', 'warehouse_id');
    }

    public function fromBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'from_location_id', 'branch_id');
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'to_location_id', 'warehouse_id');
    }

    public function toBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'to_location_id', 'branch_id');
    }

    public function sale(): HasOne
    {
        return $this->hasOne(Sale::class, 'stock_transfer_id', 'transfer_id');
    }
}
