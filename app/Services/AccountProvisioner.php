<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Branch;

class AccountProvisioner
{
    private const MAIN = [
        ['نقد', 'cash'], ['بانک', 'bank'], ['دریافتنی‌ها', 'receivables'],
        ['پرداختنی‌ها', 'payables'], ['عمومی', 'general'],
    ];

    public function ensureMainStoreAccounts(): void
    {
        foreach (self::MAIN as [$name, $type]) {
            Account::firstOrCreate(['account_code' => 'MAIN-'.strtoupper($type)], [
                'branch_id' => null, 'name' => $name, 'account_type' => $type,
                'description' => 'حساب پیش‌فرض فروشگاه اصلی: '.$name, 'is_system' => true,
            ]);
        }
    }

    public function ensureBranchAccounts(Branch $branch): void
    {
        foreach (['income' => 'درآمد', 'expense' => 'مصارف', 'general' => 'عمومی'] as $type => $name) {
            Account::firstOrCreate(['account_code' => 'BR-'.$branch->branch_id.'-'.strtoupper($type)], [
                'branch_id' => $branch->branch_id, 'name' => $name, 'account_type' => $type,
                'description' => 'حساب پیش‌فرض '.$name.' برای '.$branch->name, 'is_system' => true,
            ]);
        }
    }
}
