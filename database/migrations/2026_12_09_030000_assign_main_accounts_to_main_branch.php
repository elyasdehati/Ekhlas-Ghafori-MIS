<?php

use App\Models\Branch;
use App\Services\AccountProvisioner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $mainBranch = Branch::where('is_main', true)->first();
        if (! $mainBranch) {
            app(AccountProvisioner::class)->ensureMainStoreAccounts();
            foreach (Branch::all() as $branch) app(AccountProvisioner::class)->ensureBranchAccounts($branch);
            return;
        }

        DB::transaction(function () use ($mainBranch) {
            $provisioner = app(AccountProvisioner::class);
            $provisioner->ensureMainBranchAccounts($mainBranch);
            foreach (Branch::where('branch_id', '!=', $mainBranch->branch_id)->get() as $branch) {
                $provisioner->ensureBranchAccounts($branch);
            }
        });
    }

    public function down(): void
    {
        // Keep account ownership and all ledger history intact on rollback.
    }
};
