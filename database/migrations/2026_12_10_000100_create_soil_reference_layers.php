<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: uploaded soil and land-suitability reference maps (for example
 * BSWM) and their polygons. No existing table or row is changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('soil_reference_layers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('province_id')->constrained('provinces')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('kind', 20);
            $table->string('source_agency', 150);
            $table->string('source_title', 255);
            $table->date('source_date')->nullable();
            $table->string('license_note', 255)->nullable();
            // Source property name per reference field, and the detected keys with up to three sample values.
            $table->json('mapping');
            $table->json('detected_properties');
            $table->unsignedInteger('feature_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            // SHA-256 of the normalized features, so the same map in KML, KMZ or GeoJSON is one upload.
            $table->char('checksum', 64);
            $table->boolean('is_active')->default(true);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['province_id', 'is_active'], 'soil_reference_layers_province_active');
            $table->index(['province_id', 'checksum'], 'soil_reference_layers_province_checksum');
        });

        Schema::create('soil_reference_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('soil_reference_layer_id')->constrained()->cascadeOnDelete();
            $table->json('properties');
            $table->longText('geometry');
            $table->decimal('min_lat', 10, 7);
            $table->decimal('max_lat', 10, 7);
            $table->decimal('min_lng', 10, 7);
            $table->decimal('max_lng', 10, 7);
            // Bounding-box prefilter for one layer before the exact point-in-polygon test.
            $table->index(['soil_reference_layer_id', 'min_lat', 'max_lat', 'min_lng', 'max_lng'], 'soil_reference_features_bbox');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('soil_reference_features');
        Schema::dropIfExists('soil_reference_layers');
    }
};
