<?php

use App\Models\Branch;
use App\Services\AccountProvisioner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->decimal('opening_balance_usd', 18, 2)->default(0)->after('opening_balance');
            $table->decimal('opening_balance_afn', 18, 2)->default(0)->after('opening_balance_usd');
        });

        DB::table('accounts')->where('currency', 'USD')->update(['opening_balance_usd' => DB::raw('opening_balance')]);
        DB::table('accounts')->where('currency', 'AFN')->update(['opening_balance_afn' => DB::raw('opening_balance')]);
        DB::table('accounts')->where('is_system', true)->where('account_type', 'cash')->update(['name' => 'نقد']);
        DB::table('accounts')->where('is_system', true)->where('account_type', 'bank')->update(['name' => 'بانک']);
        DB::table('accounts')->where('is_system', true)->where('account_type', 'receivables')->update(['name' => 'دریافتنی‌ها']);
        DB::table('accounts')->where('is_system', true)->where('account_type', 'payables')->update(['name' => 'پرداختنی‌ها']);
        DB::table('accounts')->where('is_system', true)->where('account_type', 'general')->update(['name' => 'عمومی']);
        DB::table('accounts')->where('is_system', true)->where('account_type', 'income')->update(['name' => 'درآمد']);
        DB::table('accounts')->where('is_system', true)->where('account_type', 'expense')->update(['name' => 'مصارف']);

        Schema::table('account_transactions', function (Blueprint $table) {
            $table->enum('currency', ['USD', 'AFN'])->default('USD')->after('amount');
        });
        DB::table('account_transactions')->join('accounts', 'accounts.account_id', '=', 'account_transactions.account_id')
            ->update(['account_transactions.currency' => DB::raw('accounts.currency')]);

        Schema::create('account_exchanges', function (Blueprint $table) {
            $table->uuid('exchange_id')->primary();
            $table->foreignId('account_id')->constrained('accounts', 'account_id')->restrictOnDelete();
            $table->enum('source_currency', ['USD', 'AFN']);
            $table->enum('target_currency', ['USD', 'AFN']);
            $table->decimal('source_amount', 18, 2);
            $table->decimal('target_amount', 18, 2);
            $table->decimal('exchange_rate', 18, 6);
            $table->dateTime('exchange_date');
            $table->string('description')->nullable();
            $table->uuid('request_token')->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['account_id', 'exchange_date']);
        });

        Schema::table('account_transactions', function (Blueprint $table) {
            $table->uuid('exchange_id')->nullable()->after('source_id');
            $table->foreign('exchange_id')->references('exchange_id')->on('account_exchanges')->restrictOnDelete();
            $table->index(['exchange_id', 'currency']);
        });

        Schema::create('financial_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->decimal('usd_to_afn_rate', 18, 6)->default('69.500000');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        DB::table('financial_settings')->insert([
            'id' => 1, 'usd_to_afn_rate' => '69.500000', 'created_at' => now(), 'updated_at' => now(),
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false);
        });
        $firstUserId = DB::table('users')->orderBy('id')->value('id');
        if ($firstUserId) DB::table('users')->where('id', $firstUserId)->update(['is_admin' => true]);

        app(AccountProvisioner::class)->ensureMainStoreAccounts();
        foreach (Branch::query()->get() as $branch) app(AccountProvisioner::class)->ensureBranchAccounts($branch);
    }

    public function down(): void
    {
        Schema::table('account_transactions', function (Blueprint $table) {
            $table->dropForeign(['exchange_id']);
            $table->dropIndex(['exchange_id', 'currency']);
            $table->dropColumn(['exchange_id', 'currency']);
        });
        Schema::dropIfExists('financial_settings');
        Schema::dropIfExists('account_exchanges');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
        Schema::table('accounts', fn (Blueprint $table) => $table->dropColumn(['opening_balance_usd', 'opening_balance_afn']));
        // Keep all account and transaction history intact on rollback.
    }
};
