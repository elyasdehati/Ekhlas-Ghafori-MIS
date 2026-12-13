<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->decimal('salary_amount', 18, 2)->nullable()->after('address');
            $table->enum('salary_type', ['monthly', 'weekly', 'daily'])->nullable()->after('salary_amount');
            $table->date('salary_schedule_date')->nullable()->after('salary_type');
            $table->enum('salary_currency', ['USD', 'AFN'])->default('AFN')->after('salary_schedule_date');
        });

        Schema::table('employee_salaries', function (Blueprint $table) {
            $table->enum('currency', ['USD', 'AFN'])->default('AFN')->after('amount');
            $table->foreignId('account_id')->nullable()->after('status')->constrained('accounts', 'account_id')->restrictOnDelete();
            $table->dateTime('paid_at')->nullable()->after('account_id');
        });
    }

    public function down(): void
    {
        Schema::table('employee_salaries', function (Blueprint $table) {
            $table->dropForeign(['account_id']);
            $table->dropColumn(['currency', 'account_id', 'paid_at']);
        });
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['salary_amount', 'salary_type', 'salary_schedule_date', 'salary_currency']);
        });
    }
};
