<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountTransaction extends Model
{
    protected $primaryKey = 'transaction_id';
    protected $guarded = [];
    protected $casts = ['amount' => 'decimal:2', 'transaction_date' => 'datetime'];

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id', 'account_id');
    }

    public function exchange(): BelongsTo
    {
        return $this->belongsTo(AccountExchange::class, 'exchange_id', 'exchange_id');
    }
}
