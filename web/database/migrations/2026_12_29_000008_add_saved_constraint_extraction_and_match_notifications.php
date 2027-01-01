<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('material_listings', function (Blueprint $table) {
            $table->jsonb('extracted_constraints')->nullable();
            $table->string('extraction_status', 20)->nullable();
            $table->string('extraction_content_hash', 64)->nullable();
            $table->timestamp('extracted_at')->nullable();
        });

        Schema::table('material_requirements', function (Blueprint $table) {
            $table->jsonb('extracted_constraints')->nullable();
            $table->string('extraction_status', 20)->nullable();
            $table->string('extraction_content_hash', 64)->nullable();
            $table->timestamp('extracted_at')->nullable();
        });

        Schema::table('material_matches', function (Blueprint $table) {
            $table->timestamp('notified_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('material_listings', function (Blueprint $table) {
            $table->dropColumn([
                'extracted_constraints',
                'extraction_status',
                'extraction_content_hash',
                'extracted_at',
            ]);
        });

        Schema::table('material_requirements', function (Blueprint $table) {
            $table->dropColumn([
                'extracted_constraints',
                'extraction_status',
                'extraction_content_hash',
                'extracted_at',
            ]);
        });

        Schema::table('material_matches', function (Blueprint $table) {
            $table->dropColumn('notified_at');
        });
    }
};
