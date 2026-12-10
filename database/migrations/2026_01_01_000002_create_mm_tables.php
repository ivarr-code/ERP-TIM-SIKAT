<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requisitions', function (Blueprint $table) {
            $table->id();
            $table->string('pr_number', 40)->unique();
            $table->enum('source_type', ['MANUAL', 'LOW_STOCK', 'SO_SHORTAGE'])->default('MANUAL');
            $table->unsignedBigInteger('source_so_id')->nullable()->index();
            $table->foreignId('request_location_id')->constrained('locations');
            $table->enum('status', ['DRAFT', 'PENDING_APPROVAL', 'RELEASED', 'REJECTED', 'CONVERTED_TO_PO'])->default('PENDING_APPROVAL');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('pr_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pr_id')->constrained('purchase_requisitions')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materials');
            $table->decimal('qty_requested', 14, 3);
            $table->decimal('alt_qty_requested', 14, 3)->nullable();
            $table->decimal('estimated_price', 15, 2)->default(0);
            $table->date('required_date')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_number', 40)->unique();
            $table->foreignId('pr_id')->nullable()->constrained('purchase_requisitions')->nullOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->foreignId('destination_location_id')->constrained('locations');
            $table->date('order_date');
            $table->date('due_date');
            $table->enum('status', ['OPEN', 'PARTIAL_RECEIVED', 'RECEIVED', 'CLOSED', 'CANCELLED'])->default('OPEN');
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('po_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('po_id')->constrained('purchase_orders')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materials');
            $table->decimal('qty_ordered', 14, 3);
            $table->decimal('qty_received', 14, 3)->default(0);
            $table->decimal('alt_qty_ordered', 14, 3)->nullable();
            $table->decimal('alt_qty_received', 14, 3)->default(0);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('subtotal', 18, 2);
            $table->timestamps();
        });

        Schema::create('material_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained('materials');
            $table->string('serial_number', 60)->unique();
            $table->string('barcode', 60)->unique();
            $table->string('spk_number', 50)->nullable();
            $table->foreignId('po_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->decimal('actual_weight_gram', 12, 3)->nullable();
            $table->decimal('actual_carat', 12, 3)->nullable();
            $table->unsignedInteger('purity')->default(0);
            $table->timestamp('received_at')->nullable();
            $table->enum('status', ['ACTIVE', 'IN_TRANSIT', 'SOLD', 'DEPLETED', 'RETURNED'])->default('ACTIVE');
            $table->timestamps();
        });

        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained('materials');
            $table->foreignId('batch_id')->constrained('material_batches');
            $table->foreignId('location_id')->constrained('locations');
            $table->decimal('qty_available', 14, 3)->default(0);
            $table->decimal('qty_reserved', 14, 3)->default(0);
            $table->decimal('qty_in_transit', 14, 3)->default(0);
            $table->decimal('alt_qty_available', 14, 3)->nullable();
            $table->decimal('alt_qty_in_transit', 14, 3)->nullable();
            $table->timestamps();

            $table->unique(['material_id', 'batch_id', 'location_id']);
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->string('movement_number', 40)->unique();
            $table->enum('movement_type', ['GR_PO', 'GR_STO', 'GI_SO', 'GI_STO', 'GI_RETURN', 'TRANSFER', 'OPNAME_ADJ']);
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('material_id')->constrained('materials');
            $table->foreignId('batch_id')->nullable()->constrained('material_batches')->nullOnDelete();
            $table->foreignId('from_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('to_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->decimal('qty_base', 14, 3);
            $table->decimal('qty_alt', 14, 3)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('stock_transport_orders', function (Blueprint $table) {
            $table->id();
            $table->string('sto_number', 40)->unique();
            $table->foreignId('from_location_id')->constrained('locations');
            $table->foreignId('to_location_id')->constrained('locations');
            $table->date('order_date');
            $table->date('expected_date')->nullable();
            $table->enum('status', ['OPEN', 'DELIVERED_IN_TRANSIT', 'RECEIVED'])->default('OPEN');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('sto_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sto_id')->constrained('stock_transport_orders')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materials');
            $table->foreignId('batch_id')->nullable()->constrained('material_batches')->nullOnDelete();
            $table->decimal('qty_requested', 14, 3);
            $table->decimal('qty_shipped', 14, 3)->default(0);
            $table->decimal('qty_received', 14, 3)->default(0);
            $table->decimal('alt_qty_requested', 14, 3)->nullable();
            $table->decimal('alt_qty_shipped', 14, 3)->default(0);
            $table->decimal('alt_qty_received', 14, 3)->default(0);
            $table->timestamps();
        });

        Schema::create('goods_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('gr_number', 40)->unique();
            $table->enum('gr_type', ['PO', 'STO']);
            $table->unsignedBigInteger('reference_id');
            $table->foreignId('location_id')->constrained('locations');
            $table->string('delivery_note_ref', 80)->nullable();
            $table->enum('qc_status', ['PASSED', 'RETURNED'])->default('PASSED');
            $table->string('fi_status', 40)->default('POSTED_INVENTORY');
            $table->text('notes')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('received_at');
            $table->timestamps();

            $table->index(['gr_type', 'reference_id']);
        });

        Schema::create('gr_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gr_id')->constrained('goods_receipts')->cascadeOnDelete();
            $table->unsignedBigInteger('po_item_id')->nullable();
            $table->unsignedBigInteger('sto_item_id')->nullable();
            $table->foreignId('material_id')->constrained('materials');
            $table->foreignId('batch_id')->nullable()->constrained('material_batches')->nullOnDelete();
            $table->decimal('qty_received', 14, 3);
            $table->decimal('alt_qty_received', 14, 3)->nullable();
            $table->decimal('actual_weight_gram', 12, 3)->nullable();
            $table->string('spk_number', 50)->nullable();
            $table->enum('qc_status', ['PASSED', 'RETURNED'])->default('PASSED');
            $table->timestamps();
        });

        Schema::create('supplier_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->string('supplier_invoice_no', 80);
            $table->foreignId('po_id')->constrained('purchase_orders');
            $table->foreignId('gr_id')->constrained('goods_receipts');
            $table->foreignId('supplier_id')->constrained('suppliers');
            $table->date('invoice_date');
            $table->decimal('invoiced_qty', 14, 3);
            $table->decimal('invoiced_amount', 18, 2);
            $table->decimal('po_qty', 14, 3)->default(0);
            $table->decimal('po_amount', 18, 2);
            $table->decimal('gr_qty', 14, 3);
            $table->decimal('gr_amount', 18, 2)->default(0);
            $table->enum('three_way_match_status', ['MATCHED', 'MISMATCH']);
            $table->text('mismatch_reason')->nullable();
            $table->enum('fi_ap_status', ['PENDING', 'POSTED_AP', 'PAID'])->default('PENDING');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('physical_inventories', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number', 40)->unique();
            $table->foreignId('location_id')->constrained('locations');
            $table->date('count_date');
            $table->enum('status', ['COUNTING', 'PENDING_APPROVAL', 'POSTED'])->default('COUNTING');
            $table->string('fi_status', 40)->default('PENDING');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('physical_inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('physical_inventory_id')->constrained('physical_inventories')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materials');
            $table->foreignId('batch_id')->constrained('material_batches');
            $table->decimal('system_qty', 14, 3)->default(0);
            $table->decimal('counted_qty', 14, 3)->default(0);
            $table->decimal('difference_qty', 14, 3)->default(0);
            $table->decimal('variance_pct', 8, 2)->default(0);
            $table->decimal('system_alt_qty', 14, 3)->nullable();
            $table->decimal('counted_alt_qty', 14, 3)->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('physical_inventory_items');
        Schema::dropIfExists('physical_inventories');
        Schema::dropIfExists('supplier_invoices');
        Schema::dropIfExists('gr_items');
        Schema::dropIfExists('goods_receipts');
        Schema::dropIfExists('sto_items');
        Schema::dropIfExists('stock_transport_orders');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_balances');
        Schema::dropIfExists('material_batches');
        Schema::dropIfExists('po_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('pr_items');
        Schema::dropIfExists('purchase_requisitions');
    }
};
