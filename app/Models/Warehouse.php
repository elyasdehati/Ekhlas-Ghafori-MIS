<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    protected $primaryKey = 'warehouse_id';

    protected $guarded = [];

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class, 'warehouse_id', 'warehouse_id');
    }

    public function outgoingStockTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'from_location_id', 'warehouse_id')
            ->where('from_location_type', 'warehouse');
    }

    public function incomingStockTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'to_location_id', 'warehouse_id')
            ->where('to_location_type', 'warehouse');
    }

}
