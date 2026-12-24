<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One polygon (map unit) of a soil reference layer; rows are written once at upload. */
class SoilReferenceFeature extends Model
{
    public $timestamps = false;

    protected $fillable = ['soil_reference_layer_id', 'properties', 'geometry', 'min_lat', 'max_lat', 'min_lng', 'max_lng'];

    protected $casts = [
        'soil_reference_layer_id' => 'integer',
        'properties' => 'array',
        'geometry' => 'array',
        'min_lat' => 'float',
        'max_lat' => 'float',
        'min_lng' => 'float',
        'max_lng' => 'float',
    ];

    public function layer(): BelongsTo
    {
        return $this->belongsTo(SoilReferenceLayer::class, 'soil_reference_layer_id');
    }
}
