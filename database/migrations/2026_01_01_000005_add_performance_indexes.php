<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_balances', function (Blueprint $table) {
            $table->index(['location_id', 'qty_available'], 'idx_sb_loc_avail');
            $table->index(['location_id', 'qty_in_transit'], 'idx_sb_loc_transit');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->index('created_at', 'idx_sm_created_at');
        });

        Schema::table('sales_orders', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'idx_so_status_created');
            $table->index('order_date', 'idx_so_order_date');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->index(['status', 'due_date'], 'idx_po_status_due');
        });

        Schema::table('purchase_requisitions', function (Blueprint $table) {
            $table->index('status', 'idx_pr_status');
        });

        Schema::table('stock_transport_orders', function (Blueprint $table) {
            $table->index('status', 'idx_sto_status');
        });

        Schema::table('outbound_deliveries', function (Blueprint $table) {
            $table->index(['pgi_status', 'delivery_type'], 'idx_do_pgi_type');
        });

        Schema::table('billing_invoices', function (Blueprint $table) {
            $table->index('ar_status', 'idx_bi_ar_status');
        });

        Schema::table('physical_inventories', function (Blueprint $table) {
            $table->index('status', 'idx_pi_status');
        });

        Schema::table('supplier_invoices', function (Blueprint $table) {
            $table->index(['gr_id', 'three_way_match_status'], 'idx_si_gr_match');
        });

        Schema::table('document_flows', function (Blueprint $table) {
            $table->index(['root_type', 'root_id'], 'idx_df_root');
        });
    }

    public function down(): void
    {
        Schema::table('stock_balances', function (Blueprint $table) {
            $table->dropIndex('idx_sb_loc_avail');
            $table->dropIndex('idx_sb_loc_transit');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropIndex('idx_sm_created_at');
        });

        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropIndex('idx_so_status_created');
            $table->dropIndex('idx_so_order_date');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropIndex('idx_po_status_due');
        });

        Schema::table('purchase_requisitions', function (Blueprint $table) {
            $table->dropIndex('idx_pr_status');
        });

        Schema::table('stock_transport_orders', function (Blueprint $table) {
            $table->dropIndex('idx_sto_status');
        });

        Schema::table('outbound_deliveries', function (Blueprint $table) {
            $table->dropIndex('idx_do_pgi_type');
        });

        Schema::table('billing_invoices', function (Blueprint $table) {
            $table->dropIndex('idx_bi_ar_status');
        });

        Schema::table('physical_inventories', function (Blueprint $table) {
            $table->dropIndex('idx_pi_status');
        });

        Schema::table('supplier_invoices', function (Blueprint $table) {
            $table->dropIndex('idx_si_gr_match');
        });

        Schema::table('document_flows', function (Blueprint $table) {
            $table->dropIndex('idx_df_root');
        });
    }
};
