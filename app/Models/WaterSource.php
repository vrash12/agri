<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One small-scale irrigation facility or water source owned by a municipality.
 * Writes go through App\Modules\Agriculture\Application\WaterSources.
 */
class WaterSource extends Model
{
    public const TYPES = [
        'small_water_impounding' => 'Small water impounding project',
        'small_diversion_dam' => 'Small diversion dam',
        'small_farm_reservoir' => 'Small farm reservoir',
        'shallow_tube_well' => 'Shallow tube well',
        'pump_irrigation' => 'Pump irrigation',
        'communal_irrigation' => 'Communal irrigation system',
        'national_irrigation' => 'National irrigation system',
        'other' => 'Other water source',
    ];

    public const STATUSES = [
        'functional' => 'Functional',
        'needs_repair' => 'Needs repair',
        'not_functional' => 'Not functional',
        'planned' => 'Planned',
    ];

    /** Statuses that cannot currently deliver water to a service area. */
    public const NOT_SERVING_STATUSES = ['not_functional', 'planned'];

    // Ownership, actor and derived service-area columns are assigned by the
    // application service, never mass-assigned from a request.
    protected $fillable = [
        'name',
        'type',
        'status',
        'barangay',
        'latitude',
        'longitude',
        'managed_by',
        'year_completed',
        'information_source',
        'notes',
    ];

    protected $casts = [
        'municipality_id' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
        'service_area' => 'array',
        'service_area_ha' => 'float',
        'service_area_min_lat' => 'float',
        'service_area_max_lat' => 'float',
        'service_area_min_lng' => 'float',
        'service_area_max_lng' => 'float',
        'year_completed' => 'integer',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst(str_replace('_', ' ', (string) $this->type));
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function getIsServingAttribute(): bool
    {
        return ! in_array($this->status, self::NOT_SERVING_STATUSES, true);
    }
}
