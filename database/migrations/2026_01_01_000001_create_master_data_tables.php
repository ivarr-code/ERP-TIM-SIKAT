<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 120);
            $table->enum('type', ['warehouse', 'store', 'branch', 'event']);
            $table->string('address')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'purchasing', 'manager', 'warehouse', 'sales'])->default('admin')->after('password');
            $table->foreignId('location_id')->nullable()->after('role')->constrained('locations')->nullOnDelete();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 25)->unique();
            $table->string('name', 150);
            $table->string('phone', 40)->nullable();
            $table->string('email', 120)->nullable();
            $table->text('address')->nullable();
            $table->unsignedInteger('lead_time_days')->default(7);
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 25)->unique();
            $table->string('name', 150);
            $table->string('type', 40)->default('RETAIL');
            $table->string('phone', 40)->nullable();
            $table->string('email', 120)->nullable();
            $table->text('address')->nullable();
            $table->foreignId('branch_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->unsignedInteger('payment_term_days')->default(0);
            $table->timestamps();
        });

        Schema::create('metal_prices', function (Blueprint $table) {
            $table->id();
            $table->enum('metal_type', ['gold', 'silver']);
            $table->unsignedInteger('purity')->default(999);
            $table->decimal('price_per_gram', 15, 2);
            $table->date('effective_date');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['metal_type', 'effective_date']);
        });

        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 160);
            $table->enum('type', ['RM', 'SC', 'FG']);
            $table->string('category_code', 15);
            $table->string('base_uom', 20);
            $table->string('alt_uom', 20)->nullable();
            $table->boolean('has_dual_uom')->default(false);
            $table->enum('metal_type', ['gold', 'silver'])->nullable();
            $table->unsignedInteger('purity')->default(0);
            $table->decimal('standard_weight_gram', 12, 3)->default(0);
            $table->decimal('making_charge', 15, 2)->default(0);
            $table->decimal('stone_value', 15, 2)->default(0);
            $table->decimal('min_stock', 12, 3)->default(0);
            $table->decimal('standard_cost', 15, 2)->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
        Schema::dropIfExists('metal_prices');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('suppliers');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('location_id');
            $table->dropColumn('role');
        });
        Schema::dropIfExists('locations');
    }
};
