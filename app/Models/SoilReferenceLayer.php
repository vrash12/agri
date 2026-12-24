<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One uploaded soil or land-suitability reference map for a province. */
class SoilReferenceLayer extends Model
{
    public const KINDS = [
        'soil_map' => 'Soil map',
        'land_suitability' => 'Land-suitability map',
    ];

    protected $fillable = [
        'province_id', 'name', 'kind', 'source_agency', 'source_title', 'source_date', 'license_note',
        'mapping', 'detected_properties', 'feature_count', 'skipped_count', 'checksum', 'is_active', 'uploaded_by',
    ];

    protected $casts = [
        'province_id' => 'integer',
        'source_date' => 'date',
        'mapping' => 'array',
        'detected_properties' => 'array',
        'feature_count' => 'integer',
        'skipped_count' => 'integer',
        'is_active' => 'boolean',
        'uploaded_by' => 'integer',
    ];

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function features(): HasMany
    {
        return $this->hasMany(SoilReferenceFeature::class);
    }

    public function kindLabel(): string
    {
        return self::KINDS[$this->kind] ?? 'Reference map';
    }
}
