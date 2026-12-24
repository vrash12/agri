<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: the municipality-owned registry of small-scale irrigation and
 * water sources (December 10, 2026). No existing table or row is changed.
 *
 * Stale-write protection follows the machinery inventory: ConcurrentWrite hashes
 * the persisted attributes, so no separate version column is required.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('water_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('municipality_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->string('type', 40);
            $table->string('status', 30)->default('functional');
            $table->string('barangay', 150)->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            // GeoJSON Polygon/MultiPolygon validated by GeoGeometry; the area and
            // bounding box are derived from it on every save.
            $table->json('service_area')->nullable();
            $table->decimal('service_area_ha', 12, 4)->nullable();
            $table->decimal('service_area_min_lat', 10, 7)->nullable();
            $table->decimal('service_area_max_lat', 10, 7)->nullable();
            $table->decimal('service_area_min_lng', 10, 7)->nullable();
            $table->decimal('service_area_max_lng', 10, 7)->nullable();
            $table->string('managed_by', 150)->nullable();
            $table->unsignedSmallInteger('year_completed')->nullable();
            $table->string('information_source', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['municipality_id', 'type', 'status'], 'water_sources_municipality_type_status');
            // Bounding-box prefilter for "which service areas could cover this parcel?".
            $table->index(
                ['municipality_id', 'service_area_min_lat', 'service_area_max_lat'],
                'water_sources_municipality_area_lat'
            );
            $table->index(
                ['municipality_id', 'service_area_min_lng', 'service_area_max_lng'],
                'water_sources_municipality_area_lng'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('water_sources');
    }
};
