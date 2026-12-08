<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Account extends Model
{
    protected $primaryKey = 'account_id';
    protected $guarded = [];

    protected $casts = [
        'opening_balance' => 'decimal:2', 'opening_balance_usd' => 'decimal:2',
        'opening_balance_afn' => 'decimal:2', 'is_system' => 'boolean',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id', 'branch_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(AccountTransaction::class, 'account_id', 'account_id');
    }

    public function balances(): array
    {
        $values = DB::table('accounts')->where('account_id', $this->account_id)->selectRaw(<<<'SQL'
            CAST(opening_balance_usd + COALESCE((
                SELECT SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END)
                FROM account_transactions WHERE account_id = accounts.account_id AND currency = 'USD'
            ), 0) AS DECIMAL(18,2)) AS USD,
            CAST(opening_balance_afn + COALESCE((
                SELECT SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END)
                FROM account_transactions WHERE account_id = accounts.account_id AND currency = 'AFN'
            ), 0) AS DECIMAL(18,2)) AS AFN
        SQL)->first();

        return ['USD' => $values->USD ?? '0.00', 'AFN' => $values->AFN ?? '0.00'];
    }
}
