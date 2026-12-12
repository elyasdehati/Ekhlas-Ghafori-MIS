<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $primaryKey = 'sale_id';

    protected $guarded = [];

    protected $casts = [
        'exchange_rate' => 'decimal:6',
        'total_amount' => 'decimal:2',
        'total_cost' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'profit_loss' => 'decimal:2',
        'financially_posted' => 'boolean',
        'sale_date' => 'datetime',
    ];

    /** Net sale revenue after subtracting line returns, rounded using the line sale display rule. */
    public static function calculatedTotalSql(string $saleAlias = 'sales'): string
    {
        $gross = "(SELECT COALESCE(SUM(ROUND(sale_items.quantity * sale_items.unit_price, 2)), 0) FROM sale_items WHERE sale_items.sale_id = {$saleAlias}.sale_id)";
        $returned = "(SELECT COALESCE(SUM(sale_returns.return_amount), 0) FROM sale_returns WHERE sale_returns.sale_id = {$saleAlias}.sale_id)";

        return "CASE WHEN {$gross} > {$returned} THEN {$gross} - {$returned} ELSE 0 END";
    }

    /** Remaining balance is total minus payments, floored at zero for outstanding-dues queries. */
    public static function calculatedDueSql(string $saleAlias = 'sales'): string
    {
        $total = self::calculatedTotalSql($saleAlias);

        return "CASE WHEN {$total} > {$saleAlias}.amount_paid THEN {$total} - {$saleAlias}.amount_paid ELSE 0 END";
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'customer_id');
    }

    public function sellerBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id', 'branch_id');
    }

    public function sellerWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id', 'warehouse_id');
    }

    public function buyerBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'buyer_branch_id', 'branch_id');
    }

    public function stockTransfer(): BelongsTo
    {
        return $this->belongsTo(StockTransfer::class, 'stock_transfer_id', 'transfer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class, 'sale_id', 'sale_id');
    }

    public function saleReturns(): HasMany
    {
        return $this->hasMany(SaleReturn::class, 'sale_id', 'sale_id')->orderBy('return_date')->orderBy('return_id');
    }
}
