<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->string('title')->nullable()->after('id');
            $table->string('category', 100)->nullable()->after('title');
            $table->decimal('amount', 18, 2)->nullable()->after('category');
            $table->enum('currency', ['USD', 'AFN'])->default('USD')->after('amount');
            $table->date('expense_date')->nullable()->index()->after('currency');
            $table->text('note')->nullable()->after('expense_date');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex(['expense_date']);
            $table->dropColumn(['title', 'category', 'amount', 'currency', 'expense_date', 'note']);
        });
    }
};
