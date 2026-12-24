<?php

namespace App\Modules\Land\Application;

use App\Models\Province;
use App\Models\SoilReferenceFeature;
use App\Models\SoilReferenceLayer;
use App\Models\User;
use App\Support\AuditTrail;
use App\Support\ConcurrentWrite;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Upload, attribute mapping and activation of soil and land-suitability reference
 * maps. Audit records carry identifiers and counts only — never file names,
 * paths, property values or free text.
 */
final class SoilReferenceLayers
{
    public const AUDIT_MODULE = 'Soil reference maps';

    public const MAX_ACTIVE_PER_PROVINCE = 10;

    public const FIELDS = [
        'soil_series' => 'Soil series or type',
        'soil_texture' => 'Soil texture',
        'soil_ph' => 'Soil pH',
        'drainage' => 'Drainage',
        'suitability_rice' => 'Rice suitability',
        'suitability_corn' => 'Corn suitability',
        'suitability_mungbean' => 'Mungbean suitability',
        'suitability' => 'General suitability class',
    ];

    /** Common attribute names (lowercase letters and digits only), in priority order per field. */
    private const ALIASES = [
        'soil_series' => ['soilseries', 'series', 'seriesname', 'soilseriesname', 'soilname', 'soiltype', 'soil', 'soilunit', 'mapunit', 'mapunitname', 'muname', 'soilmappingunit', 'smu'],
        'soil_texture' => ['soiltexture', 'texture', 'texturalclass', 'textureclass', 'surfacetexture', 'topsoiltexture', 'txtr'],
        'soil_ph' => ['soilph', 'ph', 'phh2o', 'phwater', 'phvalue', 'topsoilph', 'surfaceph'],
        'drainage' => ['drainage', 'drainageclass', 'soildrainage', 'drain', 'drng'],
        'suitability_rice' => ['suitabilityrice', 'ricesuitability', 'suitrice', 'ricesuit', 'riceclass', 'rice', 'lowlandrice', 'irrigatedrice', 'palay'],
        'suitability_corn' => ['suitabilitycorn', 'cornsuitability', 'suitcorn', 'cornsuit', 'cornclass', 'corn', 'maizesuitability', 'suitmaize', 'maize', 'mais'],
        'suitability_mungbean' => ['suitabilitymungbean', 'mungbeansuitability', 'suitmungbean', 'mungbeansuit', 'mungbeanclass', 'mungbean', 'munggo', 'mongo', 'mung'],
        'suitability' => ['suitability', 'suitabilityclass', 'landsuitability', 'landsuitabilityclass', 'suitclass', 'suit', 'lsc'],
    ];

    private const INSERT_ROWS = 100;

    private const INSERT_BYTES = 1_000_000;

    public function __construct(private ConcurrentWrite $writes) {}

    /** False until the additive migration has run, so code can deploy before it. */
    public static function installed(): bool
    {
        return once(fn (): bool => Schema::hasTable('soil_reference_layers') && Schema::hasTable('soil_reference_features'));
    }

    /** @return list<string> */
    public static function detectedKeys(SoilReferenceLayer $layer): array
    {
        return array_values(array_filter(array_map(
            fn ($entry) => is_array($entry) ? (string) ($entry['key'] ?? '') : '',
            is_array($layer->detected_properties) ? $layer->detected_properties : []
        ), fn (string $key): bool => $key !== ''));
    }

    /**
     * Suggest a property name per reference field from common attribute names (case-insensitive).
     * A property is assigned to at most one field.
     *
     * @param  list<string>  $keys
     * @return array<string, string|null>
     */
    public function detectMapping(array $keys): array
    {
        $normalized = [];
        foreach ($keys as $key) {
            $normalized[] = [(string) $key, (string) preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $key))];
        }

        $mapping = [];
        $used = [];
        foreach (self::ALIASES as $field => $aliases) {
            $mapping[$field] = null;
            foreach ($aliases as $alias) {
                foreach ($normalized as [$key, $simple]) {
                    if ($simple === $alias && ! in_array($key, $used, true)) {
                        $mapping[$field] = $key;
                        $used[] = $key;

                        continue 3;
                    }
                }
            }
        }

        return $mapping;
    }

    /**
     * @param  array<string, mixed>  $details  Validated name, kind, source and licence fields
     * @param  array<string, mixed>  $import  SoilReferenceImporter::import() result
     * @param  array<string, mixed>  $overrides  Optional property name per field
     */
    public function store(User $user, int $provinceId, array $details, array $import, array $overrides = []): SoilReferenceLayer
    {
        Gate::forUser($user)->authorize('createForProvince', [SoilReferenceLayer::class, $provinceId]);
        $keys = array_column($import['detected'], 'key');
        $mapping = $this->resolveMapping(array_map('strval', $keys), $overrides, true);
        $attributes = $this->details($details) + [
            'province_id' => $provinceId,
            'mapping' => $mapping,
            'detected_properties' => $import['detected'],
            'feature_count' => count($import['features']),
            'skipped_count' => (int) $import['skipped_count'],
            'checksum' => $import['checksum'],
            'is_active' => true,
            'uploaded_by' => $user->id,
        ];

        $layer = $this->writes->transaction(function () use ($provinceId, $attributes, $import): SoilReferenceLayer {
            // Lock the province so two uploads cannot both pass the duplicate and active-layer checks.
            $province = Province::query()->whereKey($provinceId)->lockForUpdate()->first(['id', 'is_active']);
            if ($province === null || ! $province->is_active) {
                throw ValidationException::withMessages(['province_id' => 'Choose an active province.']);
            }
            $this->assertCanBeActive($provinceId, $attributes['checksum'], null, 'file');
            $layer = SoilReferenceLayer::query()->create($attributes);
            $this->insertFeatures($layer, $import['features']);

            return $layer;
        });

        AuditTrail::record('soil_layer_uploaded', self::AUDIT_MODULE, 'Uploaded a soil reference map.', [
            'actor' => $user, 'auditable' => $layer,
            'metadata' => $this->auditMetadata($layer) + ['skipped_count' => $layer->skipped_count],
        ]);

        return $layer;
    }

    /** @param  array<string, mixed>  $mapping  Property name per field; empty means not mapped */
    public function updateMapping(User $user, SoilReferenceLayer $layer, ?string $version, array $mapping): SoilReferenceLayer
    {
        Gate::forUser($user)->authorize('update', $layer);
        $changed = false;

        /** @var SoilReferenceLayer $updated */
        $updated = $this->writes->execute($layer, $version, function (SoilReferenceLayer $current) use ($user, $mapping, &$changed): SoilReferenceLayer {
            Gate::forUser($user)->authorize('update', $current);
            $current->mapping = $this->resolveMapping(self::detectedKeys($current), $mapping, false);
            $changed = $current->isDirty('mapping');
            if ($changed) {
                $current->save();
            }

            return $current;
        });

        if ($changed) {
            AuditTrail::record('soil_layer_mapping_updated', self::AUDIT_MODULE, 'Updated the attribute mapping of a soil reference map.', [
                'actor' => $user, 'auditable' => $updated, 'metadata' => $this->auditMetadata($updated),
            ]);
        }

        return $updated;
    }

    public function activate(User $user, SoilReferenceLayer $layer): SoilReferenceLayer
    {
        return $this->setActive($user, $layer, true);
    }

    public function deactivate(User $user, SoilReferenceLayer $layer): SoilReferenceLayer
    {
        return $this->setActive($user, $layer, false);
    }

    public function delete(User $user, SoilReferenceLayer $layer): void
    {
        Gate::forUser($user)->authorize('delete', $layer);

        $deleted = $this->writes->locked($layer, function (SoilReferenceLayer $current) use ($user): SoilReferenceLayer {
            Gate::forUser($user)->authorize('delete', $current);
            SoilReferenceFeature::query()->where('soil_reference_layer_id', $current->id)->delete();
            $current->delete();

            return $current;
        });

        AuditTrail::record('soil_layer_deleted', self::AUDIT_MODULE, 'Deleted a soil reference map.', [
            'actor' => $user, 'auditable' => $deleted, 'metadata' => $this->auditMetadata($deleted),
        ]);
    }

    private function setActive(User $user, SoilReferenceLayer $layer, bool $active): SoilReferenceLayer
    {
        $ability = $active ? 'activate' : 'deactivate';
        Gate::forUser($user)->authorize($ability, $layer);
        $changed = false;

        $updated = $this->writes->transaction(function () use ($user, $layer, $active, $ability, &$changed): SoilReferenceLayer {
            Province::query()->whereKey($layer->province_id)->lockForUpdate()->first(['id']);
            $current = SoilReferenceLayer::query()->lockForUpdate()->findOrFail($layer->id);
            Gate::forUser($user)->authorize($ability, $current);
            if ($current->is_active === $active) {
                return $current;
            }
            if ($active) {
                $this->assertCanBeActive((int) $current->province_id, (string) $current->checksum, (int) $current->id, 'layer');
            }
            $current->is_active = $active;
            $current->save();
            $changed = true;

            return $current;
        });

        if ($changed) {
            AuditTrail::record($active ? 'soil_layer_activated' : 'soil_layer_deactivated', self::AUDIT_MODULE,
                $active ? 'Activated a soil reference map.' : 'Deactivated a soil reference map.', [
                    'actor' => $user, 'auditable' => $updated, 'metadata' => $this->auditMetadata($updated),
                ]);
        }

        return $updated;
    }

    private function assertCanBeActive(int $provinceId, string $checksum, ?int $exceptId, string $errorKey): void
    {
        $active = SoilReferenceLayer::query()->where('province_id', $provinceId)->where('is_active', true)
            ->when($exceptId !== null, fn ($query) => $query->whereKeyNot($exceptId));
        if ((clone $active)->where('checksum', $checksum)->exists()) {
            throw ValidationException::withMessages([$errorKey => 'The same map is already active for this province. Deactivate or delete that copy first.']);
        }
        if ($active->count() >= self::MAX_ACTIVE_PER_PROVINCE) {
            throw ValidationException::withMessages([$errorKey => 'This province already has '.self::MAX_ACTIVE_PER_PROVINCE.' active soil maps. Deactivate one before adding another.']);
        }
    }

    /**
     * @param  list<string>  $keys
     * @param  array<string, mixed>  $values
     * @return array<string, string|null>
     */
    private function resolveMapping(array $keys, array $values, bool $detect): array
    {
        $mapping = $detect ? $this->detectMapping($keys) : array_fill_keys(array_keys(self::FIELDS), null);
        $byLowercase = [];
        foreach ($keys as $key) {
            $byLowercase[mb_strtolower($key)] ??= $key;
        }

        $errors = [];
        foreach (array_keys(self::FIELDS) as $field) {
            $value = $values[$field] ?? null;
            if (! is_string($value) || trim($value) === '') {
                continue;
            }
            $match = $byLowercase[mb_strtolower(trim($value))] ?? null;
            if ($match === null) {
                $errors['mapping.'.$field] = 'This property name is not in the uploaded map. Use one of the detected properties.';

                continue;
            }
            $mapping[$field] = (string) $match;
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $mapping;
    }

    /**
     * @param  array<string, mixed>  $details
     * @return array<string, mixed>
     */
    private function details(array $details): array
    {
        $clean = [
            'name' => SoilReferenceImporter::cleanText($details['name'] ?? null, 150),
            'kind' => array_key_exists($details['kind'] ?? '', SoilReferenceLayer::KINDS) ? $details['kind'] : null,
            'source_agency' => SoilReferenceImporter::cleanText($details['source_agency'] ?? null, 150),
            'source_title' => SoilReferenceImporter::cleanText($details['source_title'] ?? null, 255),
            'source_date' => is_string($details['source_date'] ?? null) && $details['source_date'] !== '' ? $details['source_date'] : null,
            'license_note' => SoilReferenceImporter::cleanText($details['license_note'] ?? null, 255),
        ];
        $errors = [];
        foreach (['name' => 'Enter a name for this map.', 'kind' => 'Choose the kind of map.',
            'source_agency' => 'Enter the source agency.', 'source_title' => 'Enter the source title.'] as $field => $message) {
            if ($clean[$field] === null) {
                $errors[$field] = $message;
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $clean;
    }

    /** @param  list<array{properties: array<string, string>, geometry: array<string, mixed>, bounds: array<string, float>}>  $features */
    private function insertFeatures(SoilReferenceLayer $layer, array $features): void
    {
        $rows = [];
        $bytes = 0;
        foreach ($features as $feature) {
            $row = [
                'soil_reference_layer_id' => $layer->id,
                'properties' => json_encode((object) $feature['properties'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'geometry' => json_encode($feature['geometry'], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION),
                'min_lat' => $feature['bounds']['min_lat'], 'max_lat' => $feature['bounds']['max_lat'],
                'min_lng' => $feature['bounds']['min_lng'], 'max_lng' => $feature['bounds']['max_lng'],
            ];
            $size = strlen($row['properties']) + strlen($row['geometry']);
            // Bound each statement by rows and bytes so large shapes stay under the server packet limit.
            if ($rows !== [] && (count($rows) >= self::INSERT_ROWS || $bytes + $size > self::INSERT_BYTES)) {
                SoilReferenceFeature::query()->insert($rows);
                $rows = [];
                $bytes = 0;
            }
            $rows[] = $row;
            $bytes += $size;
        }
        if ($rows !== []) {
            SoilReferenceFeature::query()->insert($rows);
        }
    }

    /** @return array<string, int|string> */
    private function auditMetadata(SoilReferenceLayer $layer): array
    {
        return [
            'layer_id' => (int) $layer->id,
            'province_id' => (int) $layer->province_id,
            'kind' => (string) $layer->kind,
            'feature_count' => (int) $layer->feature_count,
            'mapped_fields' => count(array_filter(is_array($layer->mapping) ? $layer->mapping : [])),
        ];
    }
}
