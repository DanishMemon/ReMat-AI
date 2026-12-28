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
        Schema::create('material_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_requirement_id')->constrained()->cascadeOnDelete();
            $table->decimal('semantic_similarity', 6, 5)->nullable();
            $table->decimal('compatibility_score', 6, 5)->nullable();
            $table->decimal('location_score', 6, 5)->nullable();
            $table->decimal('price_score', 6, 5)->nullable();
            $table->decimal('final_score', 6, 5);
            $table->jsonb('explanation');
            $table->string('status', 20)->default('suggested');
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->unique(['material_listing_id', 'material_requirement_id']);
            $table->index(['material_requirement_id', 'final_score']);
            $table->index(['material_listing_id', 'final_score']);
        });

        DB::statement('ALTER TABLE material_matches ADD CONSTRAINT material_matches_semantic_similarity_range CHECK (semantic_similarity IS NULL OR (semantic_similarity >= 0 AND semantic_similarity <= 1))');
        DB::statement('ALTER TABLE material_matches ADD CONSTRAINT material_matches_compatibility_score_range CHECK (compatibility_score IS NULL OR (compatibility_score >= 0 AND compatibility_score <= 1))');
        DB::statement('ALTER TABLE material_matches ADD CONSTRAINT material_matches_location_score_range CHECK (location_score IS NULL OR (location_score >= 0 AND location_score <= 1))');
        DB::statement('ALTER TABLE material_matches ADD CONSTRAINT material_matches_price_score_range CHECK (price_score IS NULL OR (price_score >= 0 AND price_score <= 1))');
        DB::statement('ALTER TABLE material_matches ADD CONSTRAINT material_matches_final_score_range CHECK (final_score >= 0 AND final_score <= 1)');
        DB::statement("ALTER TABLE material_matches ADD CONSTRAINT material_matches_status_allowed CHECK (status IN ('suggested', 'accepted', 'rejected', 'expired'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('material_matches');
    }
};
