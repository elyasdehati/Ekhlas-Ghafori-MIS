<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('branches')) {
            foreach (['branch_id', 'name', 'location', 'note', 'created_at', 'updated_at'] as $column) {
                if (! Schema::hasColumn('branches', $column)) {
                    throw new RuntimeException("Existing branches table is missing required column [{$column}]; inspect it before applying stock migrations.");
                }
            }
            return;
        }

        Schema::create('branches', function (Blueprint $table) {
            $table->id('branch_id');
            $table->string('name');
            $table->string('location');
            $table->text('note')->nullable();
            $table->boolean('is_main')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Keep branches on rollback: this table may predate this migration in an existing database.
    }
};
