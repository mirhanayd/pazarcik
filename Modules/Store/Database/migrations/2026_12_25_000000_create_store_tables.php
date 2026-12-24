<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('type', 24);
            $table->string('status', 24)->default('pending');
            $table->string('name', 120);
            $table->string('slug', 160);
            $table->text('description')->nullable();
            $table->string('phone', 32);
            $table->jsonb('categories')->default('[]');
            $table->string('city', 120);
            $table->unsignedBigInteger('district_id')->index();
            $table->string('district', 120);
            $table->string('address');
            $table->jsonb('delivery_district_ids')->default('[]');
            $table->jsonb('opening_hours')->default('{}');
            $table->string('currency', 3)->default('TRY');
            $table->decimal('minimum_order', 10, 2)->default(0);
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->decimal('free_delivery_over', 10, 2)->nullable();
            $table->unsignedSmallInteger('delivery_minutes')->default(40);
            $table->boolean('is_accepting_orders')->default(true);
            $table->boolean('accepts_cash')->default(true);
            $table->boolean('accepts_card')->default(false);
            $table->decimal('rating_average', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->string('locale', 8)->default('tr');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'status']);
        });

        DB::statement('CREATE UNIQUE INDEX stores_slug_unique ON stores (slug) WHERE deleted_at IS NULL');
        DB::statement('CREATE INDEX stores_delivery_district_ids_index ON stores USING gin (delivery_district_ids)');

        Schema::create('store_sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->index()->constrained('stores');
            $table->string('name', 80);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('store_products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->index()->constrained('stores');
            $table->foreignId('store_section_id')->nullable()->index()->constrained('store_sections');
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->string('unit', 24)->nullable();
            $table->unsignedInteger('stock')->nullable();
            $table->boolean('is_available')->default(true);
            $table->jsonb('options')->default('[]');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('store_orders', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 12)->unique();
            $table->foreignId('store_id')->constrained('stores');
            $table->unsignedBigInteger('user_id');
            $table->uuid('request_key');
            $table->string('status', 24)->default('pending');
            $table->string('customer_name', 120);
            $table->string('customer_phone', 32);
            $table->string('city', 120);
            $table->unsignedBigInteger('district_id');
            $table->string('district', 120);
            $table->string('address');
            $table->string('payment_method', 24);
            $table->string('currency', 3)->default('TRY');
            $table->decimal('subtotal', 10, 2);
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->string('note', 280)->nullable();
            $table->string('locale', 8)->default('tr');
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancelled_by', 24)->nullable();
            $table->string('cancel_reason', 200)->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('review')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'request_key']);
            $table->index(['store_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('store_order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_order_id')->index()->constrained('store_orders');
            $table->unsignedBigInteger('store_product_id')->index();
            $table->string('name', 120);
            $table->string('unit', 24)->nullable();
            $table->jsonb('choices')->default('[]');
            $table->decimal('unit_price', 10, 2);
            $table->unsignedSmallInteger('quantity');
            $table->decimal('total', 10, 2);
            $table->string('note', 140)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_order_items');
        Schema::dropIfExists('store_orders');
        Schema::dropIfExists('store_products');
        Schema::dropIfExists('store_sections');
        Schema::dropIfExists('stores');
    }
};
