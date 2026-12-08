<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('financial_settings', 'rate_source')) $table->string('rate_source', 30)->default('legacy');
            if (! Schema::hasColumn('financial_settings', 'rate_date')) $table->date('rate_date')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('financial_settings', function (Blueprint $table) {
            $columns = array_values(array_filter(['rate_source', 'rate_date'], fn ($column) => Schema::hasColumn('financial_settings', $column)));
            if ($columns) $table->dropColumn($columns);
        });
    }
};
