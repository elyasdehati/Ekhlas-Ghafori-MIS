<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
