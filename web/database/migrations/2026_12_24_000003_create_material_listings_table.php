<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('material_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_category_id')->constrained()->restrictOnDelete();
            $table->string('title', 180);
            $table->text('description');
            $table->string('material_name', 150);
            $table->jsonb('material_properties')->nullable();
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 20);
            $table->string('condition', 50)->nullable();
            $table->decimal('price_per_unit', 12, 2)->nullable();
            $table->char('currency', 3);
            $table->boolean('exchange_allowed')->default(false);
            $table->decimal('minimum_order_quantity', 12, 3)->nullable();
            $table->string('city', 100);
            $table->char('country_code', 2)->nullable();
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->date('available_from')->nullable();
            $table->date('available_until')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['material_category_id', 'status']);
            $table->index(['city', 'status']);
            $table->index(['country_code', 'city', 'status']);
            $table->index(['business_profile_id', 'status']);
        });

        DB::statement('ALTER TABLE material_listings ADD CONSTRAINT material_listings_quantity_positive CHECK (quantity > 0)');
        DB::statement('ALTER TABLE material_listings ADD CONSTRAINT material_listings_price_per_unit_nonnegative CHECK (price_per_unit IS NULL OR price_per_unit >= 0)');
        DB::statement('ALTER TABLE material_listings ADD CONSTRAINT material_listings_minimum_order_quantity_positive CHECK (minimum_order_quantity IS NULL OR minimum_order_quantity > 0)');
        DB::statement('ALTER TABLE material_listings ADD CONSTRAINT material_listings_latitude_range CHECK (latitude IS NULL OR (latitude >= -90 AND latitude <= 90))');
        DB::statement('ALTER TABLE material_listings ADD CONSTRAINT material_listings_longitude_range CHECK (longitude IS NULL OR (longitude >= -180 AND longitude <= 180))');
        DB::statement('ALTER TABLE material_listings ADD CONSTRAINT material_listings_available_dates_valid CHECK (available_until IS NULL OR available_from IS NULL OR available_until >= available_from)');
        DB::statement("ALTER TABLE material_listings ADD CONSTRAINT material_listings_status_allowed CHECK (status IN ('active', 'reserved', 'completed', 'archived'))");
        DB::statement("ALTER TABLE material_listings ADD CONSTRAINT material_listings_currency_code CHECK (currency ~ '^[A-Z]{3}$')");
        DB::statement("ALTER TABLE material_listings ADD CONSTRAINT material_listings_country_code_iso CHECK (country_code IS NULL OR country_code ~ '^[A-Z]{2}$')");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('material_listings');
    }
};
