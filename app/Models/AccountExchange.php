<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountExchange extends Model
{
    protected $primaryKey = 'exchange_id';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected $casts = [
        'source_amount' => 'decimal:2', 'target_amount' => 'decimal:2',
        'exchange_rate' => 'decimal:6', 'exchange_date' => 'datetime',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'account_id');
    }
}
