<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Columns may already exist if an older create_sale_entries included them.
        if (! Schema::hasColumn('sale_entries', 'gross_profit')) {
            Schema::table('sale_entries', function (Blueprint $table) {
                $table->decimal('gross_profit', 14, 2)->nullable()->after('via');
            });
        }

        if (! Schema::hasColumn('sale_entries', 'loss')) {
            Schema::table('sale_entries', function (Blueprint $table) {
                $after = Schema::hasColumn('sale_entries', 'gross_profit') ? 'gross_profit' : 'via';
                $table->decimal('loss', 14, 2)->nullable()->after($after);
            });
        }
    }

    public function down(): void
    {
        $columns = array_values(array_filter([
            Schema::hasColumn('sale_entries', 'gross_profit') ? 'gross_profit' : null,
            Schema::hasColumn('sale_entries', 'loss') ? 'loss' : null,
        ]));

        if ($columns !== []) {
            Schema::table('sale_entries', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
