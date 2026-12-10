<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('dues', function (Blueprint $table) {
            $table->id();
            $table->enum('due_type', ['PRODUCT', 'BRANCH', 'OTHER'])->default('OTHER');
            $table->string('title');
            $table->string('debtor_name');
            $table->enum('currency', ['USD', 'AFN'])->default('USD');
            $table->decimal('amount', 18, 2);
            $table->unsignedBigInteger('payment_account_id');
            $table->decimal('amount_paid', 18, 2)->default(0);
            $table->decimal('due_amount', 18, 2);
            $table->date('loan_date');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['due_type', 'loan_date']);
            $table->index(['debtor_name', 'currency']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dues');
    }
};
