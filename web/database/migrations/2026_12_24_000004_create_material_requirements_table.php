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
        Schema::create('material_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 180);
            $table->text('description');
            $table->string('material_name', 150)->nullable();
            $table->jsonb('required_properties')->nullable();
            $table->decimal('quantity', 12, 3);
            $table->string('unit', 20);
            $table->decimal('max_price_per_unit', 12, 2)->nullable();
            $table->char('currency', 3);
            $table->jsonb('acceptable_conditions')->nullable();
            $table->boolean('exchange_accepted')->default(false);
            $table->string('city', 100);
            $table->char('country_code', 2)->nullable();
            $table->decimal('maximum_distance_km', 8, 2)->nullable();
            $table->date('needed_by')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index(['material_category_id', 'status']);
            $table->index(['city', 'status']);
            $table->index(['country_code', 'city', 'status']);
            $table->index(['business_profile_id', 'status']);
        });

        DB::statement('ALTER TABLE material_requirements ADD CONSTRAINT material_requirements_quantity_positive CHECK (quantity > 0)');
        DB::statement('ALTER TABLE material_requirements ADD CONSTRAINT material_requirements_max_price_per_unit_nonnegative CHECK (max_price_per_unit IS NULL OR max_price_per_unit >= 0)');
        DB::statement('ALTER TABLE material_requirements ADD CONSTRAINT material_requirements_maximum_distance_km_nonnegative CHECK (maximum_distance_km IS NULL OR maximum_distance_km >= 0)');
        DB::statement("ALTER TABLE material_requirements ADD CONSTRAINT material_requirements_status_allowed CHECK (status IN ('active', 'fulfilled', 'cancelled', 'archived'))");
        DB::statement("ALTER TABLE material_requirements ADD CONSTRAINT material_requirements_currency_code CHECK (currency ~ '^[A-Z]{3}$')");
        DB::statement("ALTER TABLE material_requirements ADD CONSTRAINT material_requirements_country_code_iso CHECK (country_code IS NULL OR country_code ~ '^[A-Z]{2}$')");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('material_requirements');
    }
};
