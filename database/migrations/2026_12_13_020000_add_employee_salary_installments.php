<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_salaries', function (Blueprint $table) {
            $table->decimal('amount_paid', 18, 2)->default(0)->after('amount');
        });

        DB::table('employee_salaries')->where('status', 'paid')->update(['amount_paid' => DB::raw('amount')]);

        Schema::create('employee_salary_payments', function (Blueprint $table) {
            $table->id('payment_id');
            $table->foreignId('salary_id')->constrained('employee_salaries', 'salary_id')->restrictOnDelete();
            $table->foreignId('account_id')->constrained('accounts', 'account_id')->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->enum('currency', ['USD', 'AFN']);
            $table->dateTime('paid_at');
            $table->timestamps();
            $table->index(['salary_id', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_salary_payments');
        Schema::table('employee_salaries', function (Blueprint $table) {
            $table->dropColumn('amount_paid');
        });
    }
};
