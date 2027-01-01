<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('material_listings', function (Blueprint $table) {
            $table->string('featured_image_path')->nullable()->after('status');
            $table->jsonb('gallery_images')->nullable()->after('featured_image_path');
        });

        Schema::table('material_requirements', function (Blueprint $table) {
            $table->string('featured_image_path')->nullable()->after('status');
            $table->jsonb('gallery_images')->nullable()->after('featured_image_path');
        });
    }

    public function down(): void
    {
        Schema::table('material_listings', function (Blueprint $table) {
            $table->dropColumn(['featured_image_path', 'gallery_images']);
        });

        Schema::table('material_requirements', function (Blueprint $table) {
            $table->dropColumn(['featured_image_path', 'gallery_images']);
        });
    }
};
