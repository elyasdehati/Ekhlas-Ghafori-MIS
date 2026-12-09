<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Branch;
use Illuminate\Support\Facades\DB;

class AccountProvisioner
{
    private const MAIN_CONTROL_TYPES = [
        'cash' => 'نقد',
        'bank' => 'بانک',
        'receivables' => 'دریافتنی‌ها',
        'payables' => 'پرداختنی‌ها',
    ];

    public function ensureMainStoreAccounts(): void
    {
        foreach (self::MAIN_CONTROL_TYPES as $type => $name) {
            Account::firstOrCreate(['account_code' => 'MAIN-'.strtoupper($type)], [
                'branch_id' => null,
                'name' => $name,
                'account_type' => $type,
                'description' => 'حساب پیش‌فرض فروشگاه اصلی: '.$name,
                'is_system' => true,
            ]);
        }

        if (! Branch::where('is_main', true)->exists()) {
            Account::firstOrCreate(['account_code' => 'MAIN-GENERAL'], [
                'branch_id' => null,
                'name' => 'عمومی',
                'account_type' => 'general',
                'description' => 'حساب عمومی فروشگاه اصلی',
                'is_system' => true,
            ]);
        }
    }

    public function ensureBranchAccounts(Branch $branch): void
    {
        if ($branch->is_main) {
            $this->ensureMainBranchAccounts($branch);
            return;
        }

        foreach (['income' => 'درآمد', 'expense' => 'مصارف', 'general' => 'عمومی'] as $type => $name) {
            $account = Account::firstOrCreate(['account_code' => 'BR-'.$branch->branch_id.'-'.strtoupper($type)], [
                'branch_id' => $branch->branch_id,
                'name' => $name,
                'account_type' => $type,
                'description' => 'حساب پیش‌فرض '.$name.' برای '.$branch->name,
                'is_system' => true,
            ]);
            if ($account->is_system && $account->status !== 'active') {
                $account->update(['status' => 'active']);
            }
        }
        Account::where('branch_id', $branch->branch_id)->whereIn('account_type', array_keys(self::MAIN_CONTROL_TYPES))
            ->update(['status' => 'inactive']);
    }

    /** Reassign the shared control ledger to the newly selected main branch, preserving entries. */
    public function ensureMainBranchAccounts(Branch $branch): void
    {
        $this->ensureMainStoreAccounts();

        $branchId = (int) $branch->branch_id;
        $branchCode = 'BR-'.$branchId.'-';
        $general = Account::firstOrCreate(['account_code' => $branchCode.'GENERAL'], [
            'branch_id' => $branchId,
            'name' => 'عمومی',
            'account_type' => 'general',
            'description' => 'حساب عمومی شعبهٔ اصلی '.$branch->name,
            'is_system' => true,
        ]);
        if ($general->is_system) {
            $general->update(['branch_id' => $branchId, 'account_type' => 'general', 'status' => 'active']);
        }

        // Move the legacy global general ledger into this branch's own general account.
        $legacyGeneral = Account::where('account_code', 'MAIN-GENERAL')->first();
        if ($legacyGeneral && $legacyGeneral->account_id !== $general->account_id) {
            $this->mergeAccount($legacyGeneral, $general);
        }

        foreach (self::MAIN_CONTROL_TYPES as $type => $name) {
            $canonical = Account::where('account_code', 'MAIN-'.strtoupper($type))->firstOrFail();
            $branchAccount = Account::where('account_code', $branchCode.strtoupper($type))->first();
            if ($branchAccount && $branchAccount->is_system && $branchAccount->account_id !== $canonical->account_id) {
                $this->mergeAccount($branchAccount, $canonical);
            }
            $canonical->update([
                'branch_id' => $branchId,
                'name' => $name,
                'account_type' => $type,
                'status' => 'active',
                'description' => 'حساب پیش‌فرض شعبهٔ اصلی '.$branch->name.': '.$name,
            ]);
        }

        Account::where('branch_id', $branchId)->whereIn('account_type', ['income', 'expense'])
            ->update(['status' => 'inactive']);
    }

    private function mergeAccount(Account $source, Account $target): void
    {
        foreach (['opening_balance_usd', 'opening_balance_afn'] as $column) {
            $target->{$column} = DB::selectOne(
                'SELECT CAST(CAST(? AS DECIMAL(18,2)) + CAST(? AS DECIMAL(18,2)) AS DECIMAL(18,2)) AS amount',
                [$target->{$column}, $source->{$column}]
            )->amount;
        }
        $target->save();

        DB::table('account_transactions')->where('account_id', $source->account_id)
            ->update(['account_id' => $target->account_id]);
        if (DB::getSchemaBuilder()->hasTable('account_exchanges')) {
            DB::table('account_exchanges')->where('account_id', $source->account_id)
                ->update(['account_id' => $target->account_id]);
        }
        if (DB::getSchemaBuilder()->hasTable('expenses')) {
            DB::table('expenses')->where('account_id', $source->account_id)
                ->update(['account_id' => $target->account_id]);
        }
        $source->delete();
    }
}
