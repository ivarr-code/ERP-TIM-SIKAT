<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('sales_orders', 'pp_status')) {
                $table->string('pp_status', 120)->nullable()->after('status');
            }
            if (! Schema::hasColumn('sales_orders', 'pp_promise_date')) {
                $table->date('pp_promise_date')->nullable()->after('pp_status');
            }
            if (! Schema::hasColumn('sales_orders', 'pp_spk_number')) {
                $table->string('pp_spk_number', 60)->nullable()->after('pp_promise_date');
            }
        });

        // On existing PostgreSQL databases, drop legacy enum CHECK constraints if present
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE purchase_requisitions DROP CONSTRAINT IF EXISTS purchase_requisitions_source_type_check');
            DB::statement('ALTER TABLE purchase_requisitions ALTER COLUMN source_type TYPE VARCHAR(50)');
            DB::statement('ALTER TABLE stock_movements DROP CONSTRAINT IF EXISTS stock_movements_movement_type_check');
            DB::statement('ALTER TABLE stock_movements ALTER COLUMN movement_type TYPE VARCHAR(50)');
        }
    }

    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $cols = array_filter(
                ['pp_status', 'pp_promise_date', 'pp_spk_number'],
                fn (string $c) => Schema::hasColumn('sales_orders', $c)
            );
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
