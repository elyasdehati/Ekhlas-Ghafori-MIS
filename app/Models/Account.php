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
        $balances = ['USD' => $values->USD ?? '0.00', 'AFN' => $values->AFN ?? '0.00'];

        if ($this->branch_id && $this->account_type === 'general') {
            $isMainBranch = Branch::where('branch_id', $this->branch_id)->value('is_main');
            foreach (['USD', 'AFN'] as $currency) {
                $opening = $currency === 'USD' ? 'opening_balance_usd' : 'opening_balance_afn';
                $accountNet = "a.{$opening} + COALESCE((SELECT SUM(CASE WHEN t.direction = 'in' THEN t.amount ELSE -t.amount END) FROM account_transactions t WHERE t.account_id = a.account_id AND t.currency = '{$currency}'), 0)";
                $additional = DB::table('accounts as a')
                    ->where('a.account_id', '!=', $this->account_id)
                    ->where(function ($query) use ($isMainBranch) {
                        if ($isMainBranch) {
                            $query->where(fn ($main) => $main->where('a.branch_id', $this->branch_id)
                                ->whereIn('a.account_type', ['cash', 'bank', 'receivables', 'payables']))
                                ->orWhere(fn ($other) => $other->whereNotNull('a.branch_id')->where('a.branch_id', '!=', $this->branch_id)
                                    ->where('a.account_type', 'general'));
                        } else {
                            $query->where('a.branch_id', $this->branch_id)->whereIn('a.account_type', ['income', 'expense']);
                        }
                    })
                    ->selectRaw("CAST(COALESCE(SUM((CASE WHEN a.account_type IN ('payables', 'expense') THEN -1 ELSE 1 END) * ({$accountNet})), 0) AS DECIMAL(18,2)) AS amount")
                    ->value('amount') ?? '0.00';
                $net = DB::selectOne('SELECT CAST(CAST(? AS DECIMAL(18,2)) + CAST(? AS DECIMAL(18,2)) AS DECIMAL(18,2)) AS amount', [$balances[$currency], $additional]);
                $balances[$currency] = (string) $net->amount;
            }
        }

        return $balances;
    }
}
