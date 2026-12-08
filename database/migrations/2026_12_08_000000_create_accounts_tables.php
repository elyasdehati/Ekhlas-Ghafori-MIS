<?php

use App\Models\Branch;
use App\Services\AccountProvisioner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id('account_id');
            $table->foreignId('branch_id')->nullable()->constrained('branches', 'branch_id')->restrictOnDelete();
            $table->string('name', 100);
            $table->string('account_code', 40)->unique();
            $table->string('account_type', 30);
            $table->text('description')->nullable();
            $table->decimal('opening_balance', 18, 2)->default(0);
            $table->enum('currency', ['USD', 'AFN'])->default('USD');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->boolean('is_system')->default(false);
            $table->timestamps();
            $table->index(['branch_id', 'account_type', 'status']);
        });

        Schema::create('account_transactions', function (Blueprint $table) {
            $table->id('transaction_id');
            $table->foreignId('account_id')->constrained('accounts', 'account_id')->restrictOnDelete();
            $table->enum('direction', ['in', 'out']);
            $table->enum('category_type', ['income', 'expense', 'adjustment'])->default('adjustment');
            $table->decimal('amount', 18, 2);
            $table->dateTime('transaction_date');
            $table->string('description')->nullable();
            $table->string('source_type', 100)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->timestamps();
            $table->index(['account_id', 'transaction_date']);
            $table->index(['source_type', 'source_id']);
        });

        app(AccountProvisioner::class)->ensureMainStoreAccounts();
        foreach (Branch::query()->get() as $branch) {
            app(AccountProvisioner::class)->ensureBranchAccounts($branch);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('account_transactions');
        Schema::dropIfExists('accounts');
    }
};
