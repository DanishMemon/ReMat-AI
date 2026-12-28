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
        Schema::create('material_match_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_match_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('feedback', 20);
            $table->text('comment')->nullable();
            $table->timestamp('created_at');

            $table->unique(['material_match_id', 'user_id']);
        });

        DB::statement("ALTER TABLE material_match_feedback ADD CONSTRAINT material_match_feedback_feedback_allowed CHECK (feedback IN ('relevant', 'irrelevant', 'contacted'))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('material_match_feedback');
    }
};
