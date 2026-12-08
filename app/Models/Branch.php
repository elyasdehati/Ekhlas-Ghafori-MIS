<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Services\AccountProvisioner;

class Branch extends Model
{
    protected $primaryKey = 'branch_id';

    protected $guarded = [];

    protected $casts = [
        'is_main' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::created(fn (Branch $branch) => app(AccountProvisioner::class)->ensureBranchAccounts($branch));
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class, 'branch_id', 'branch_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class, 'branch_id', 'branch_id');
    }

    public function outgoingStockTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'from_location_id', 'branch_id')
            ->where('from_location_type', 'branch');
    }

    public function incomingStockTransfers(): HasMany
    {
        return $this->hasMany(StockTransfer::class, 'to_location_id', 'branch_id')
            ->where('to_location_type', 'branch');
    }
}
