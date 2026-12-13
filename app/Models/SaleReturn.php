<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleReturn extends Model
{
    protected $primaryKey = 'return_id';
    protected $guarded = [];

    protected $casts = [
        'return_date' => 'datetime',
        'return_amount' => 'decimal:2',
        'cost_amount' => 'decimal:2',
        'due_reduction' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'credit_amount' => 'decimal:2',
    ];

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class, 'sale_id', 'sale_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'account_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleReturnItem::class, 'return_id', 'return_id');
    }
}
