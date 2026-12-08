<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->decimal('amount_paid', 18, 2)->default(0);
            $table->boolean('financially_posted')->default(false);
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->boolean('financially_posted')->default(false);
        });
        Schema::table('dues', function (Blueprint $table) {
            $table->boolean('financially_posted')->default(false);
        });
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('account_id')->nullable()->after('id')->constrained('accounts', 'account_id')->restrictOnDelete();
            $table->boolean('financially_posted')->default(false)->after('account_id');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('account_id');
            $table->dropColumn('financially_posted');
        });
        Schema::table('dues', fn (Blueprint $table) => $table->dropColumn('financially_posted'));
        Schema::table('sales', fn (Blueprint $table) => $table->dropColumn('financially_posted'));
        Schema::table('purchases', fn (Blueprint $table) => $table->dropColumn(['amount_paid', 'financially_posted']));
    }
};
