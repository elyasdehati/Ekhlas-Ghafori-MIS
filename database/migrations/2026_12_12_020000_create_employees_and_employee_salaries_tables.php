<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id('employee_id');
            $table->string('name', 100);
            $table->string('last_name', 100);
            $table->string('phone', 40)->nullable();
            $table->text('address')->nullable();
            $table->foreignId('branch_id')->constrained('branches', 'branch_id')->restrictOnDelete();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->index(['branch_id', 'status']);
            $table->index(['name', 'last_name']);
        });

        Schema::create('employee_salaries', function (Blueprint $table) {
            $table->id('salary_id');
            $table->foreignId('employee_id')->constrained('employees', 'employee_id')->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->date('salary_date');
            $table->enum('status', ['unpaid', 'paid'])->default('unpaid');
            $table->timestamps();
            $table->index(['salary_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_salaries');
        Schema::dropIfExists('employees');
    }
};
