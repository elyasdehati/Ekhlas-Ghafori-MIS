<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            UPDATE employee_salaries AS salaries
            INNER JOIN employees ON employees.employee_id = salaries.employee_id
            SET salaries.amount = employees.salary_amount, salaries.status = 'unpaid'
            WHERE salaries.status = 'paid'
              AND employees.salary_amount IS NOT NULL
              AND salaries.amount < employees.salary_amount
        SQL);
    }

    public function down(): void
    {
        // Keep corrected salary totals and payment history intact on rollback.
    }
};
