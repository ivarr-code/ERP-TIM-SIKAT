<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_orders', function (Blueprint $table) {
            $table->id();
            $table->string('so_number', 40)->unique();
            $table->foreignId('customer_id')->constrained('customers');
            $table->foreignId('sales_location_id')->constrained('locations');
            $table->enum('channel', ['STORE', 'BRANCH', 'EVENT'])->default('STORE');
            $table->date('order_date');
            $table->enum('availability_status', ['AVAILABLE', 'SHORTAGE_PR_TRIGGERED'])->default('AVAILABLE');
            $table->enum('status', ['OPEN', 'DELIVERED', 'BILLED', 'PAID'])->default('OPEN');
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('so_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('so_id')->constrained('sales_orders')->cascadeOnDelete();
            $table->foreignId('material_id')->constrained('materials');
            $table->foreignId('batch_id')->nullable()->constrained('material_batches')->nullOnDelete();
            $table->decimal('qty', 14, 3);
            $table->decimal('alt_qty', 14, 3)->nullable();
            $table->decimal('weight_gram', 12, 3)->default(0);
            $table->unsignedInteger('purity')->default(0);
            $table->decimal('metal_price_per_gram', 15, 2)->default(0);
            $table->decimal('making_charge', 15, 2)->default(0);
            $table->decimal('stone_value', 15, 2)->default(0);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('subtotal', 18, 2);
            $table->decimal('available_qty_at_order', 14, 3)->default(0);
            $table->decimal('shortage_qty', 14, 3)->default(0);
            $table->timestamps();
        });

        Schema::create('outbound_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('delivery_number', 40)->unique();
            $table->enum('delivery_type', ['SO', 'STO']);
            $table->unsignedBigInteger('reference_id');
            $table->foreignId('from_location_id')->constrained('locations');
            $table->foreignId('to_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->date('delivery_date');
            $table->enum('picking_status', ['PENDING', 'PICKED'])->default('PENDING');
            $table->enum('pgi_status', ['PENDING', 'POSTED'])->default('PENDING');
            $table->timestamp('pgi_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pgi_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['delivery_type', 'reference_id']);
        });

        Schema::create('delivery_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained('outbound_deliveries')->cascadeOnDelete();
            $table->unsignedBigInteger('so_item_id')->nullable();
            $table->unsignedBigInteger('sto_item_id')->nullable();
            $table->foreignId('material_id')->constrained('materials');
            $table->foreignId('batch_id')->nullable()->constrained('material_batches')->nullOnDelete();
            $table->decimal('qty_required', 14, 3);
            $table->decimal('qty_picked', 14, 3)->default(0);
            $table->decimal('alt_qty_required', 14, 3)->nullable();
            $table->decimal('alt_qty_picked', 14, 3)->default(0);
            $table->string('scanned_barcode', 60)->nullable();
            $table->timestamps();
        });

        Schema::create('billing_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 40)->unique();
            $table->foreignId('so_id')->constrained('sales_orders');
            $table->foreignId('delivery_id')->constrained('outbound_deliveries');
            $table->foreignId('customer_id')->constrained('customers');
            $table->date('invoice_date');
            $table->date('due_date');
            $table->decimal('total_amount', 18, 2);
            $table->decimal('paid_amount', 18, 2)->default(0);
            $table->enum('ar_status', ['UNPAID', 'PARTIAL', 'PAID'])->default('UNPAID');
            $table->boolean('fi_ar_posted')->default(true);
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_method', 50)->nullable();
            $table->string('payment_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('document_flows', function (Blueprint $table) {
            $table->id();
            $table->string('root_type', 30);
            $table->unsignedBigInteger('root_id');
            $table->unsignedInteger('step_order')->default(1);
            $table->string('doc_type', 30);
            $table->string('doc_number', 60);
            $table->unsignedBigInteger('doc_id');
            $table->string('status', 40);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['root_type', 'root_id', 'step_order']);
            $table->index(['doc_type', 'doc_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_flows');
        Schema::dropIfExists('billing_invoices');
        Schema::dropIfExists('delivery_items');
        Schema::dropIfExists('outbound_deliveries');
        Schema::dropIfExists('so_items');
        Schema::dropIfExists('sales_orders');
    }
};
