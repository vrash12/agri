<?php

namespace App\Http\Requests;

use App\Models\SoilReferenceLayer;
use App\Modules\Land\Application\SoilReferenceImporter;
use App\Modules\Land\Application\SoilReferenceLayers;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSoilReferenceLayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', SoilReferenceLayer::class);
    }

    public function rules(): array
    {
        $user = $this->user();

        return [
            'file' => ['required', 'file', 'max:'.intdiv(SoilReferenceImporter::MAX_BYTES, 1024), 'extensions:'.implode(',', SoilReferenceImporter::EXTENSIONS)],
            // A Super Administrator uploads only for their own assigned province.
            'province_id' => $user->isSystemOwner()
                ? ['required', 'integer', Rule::exists('provinces', 'id')->where('is_active', true)]
                : ['nullable', 'integer', Rule::in([(int) $user->province_id])],
            'name' => ['required', 'string', 'max:150'],
            'kind' => ['required', Rule::in(array_keys(SoilReferenceLayer::KINDS))],
            'source_agency' => ['required', 'string', 'max:150'],
            'source_title' => ['required', 'string', 'max:255'],
            'source_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'license_note' => ['nullable', 'string', 'max:255'],
            'mapping' => ['nullable', 'array:'.implode(',', array_keys(SoilReferenceLayers::FIELDS))],
            'mapping.*' => ['nullable', 'string', 'max:64'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.max' => 'The map file must be 20 MB or smaller.',
            'file.extensions' => 'Upload a GeoJSON (.geojson or .json), KML or KMZ file.',
            'province_id.in' => 'You can upload maps only for your assigned province.',
        ];
    }
}
