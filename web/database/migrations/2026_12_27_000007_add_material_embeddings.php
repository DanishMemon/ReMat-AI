<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Persist MiniLM embeddings so matching can reuse vectors and query them with pgvector.
     */
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector');

        Schema::table('material_listings', function (Blueprint $table) {
            $table->vector('embedding', 384)->nullable();
            $table->string('embedding_model', 120)->nullable();
            $table->string('embedding_content_hash', 64)->nullable();
            $table->timestamp('embedded_at')->nullable();
            $table->vectorIndex('embedding');
        });

        Schema::table('material_requirements', function (Blueprint $table) {
            $table->vector('embedding', 384)->nullable();
            $table->string('embedding_model', 120)->nullable();
            $table->string('embedding_content_hash', 64)->nullable();
            $table->timestamp('embedded_at')->nullable();
            $table->vectorIndex('embedding');
        });
    }

    public function down(): void
    {
        Schema::table('material_listings', function (Blueprint $table) {
            $table->dropVectorIndex(['embedding']);
            $table->dropColumn([
                'embedding',
                'embedding_model',
                'embedding_content_hash',
                'embedded_at',
            ]);
        });

        Schema::table('material_requirements', function (Blueprint $table) {
            $table->dropVectorIndex(['embedding']);
            $table->dropColumn([
                'embedding',
                'embedding_model',
                'embedding_content_hash',
                'embedded_at',
            ]);
        });
    }
};
