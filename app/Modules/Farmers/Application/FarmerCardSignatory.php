<?php

namespace App\Modules\Farmers\Application;

use App\Models\Farmer;
use App\Models\Municipality;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

/**
 * Resolves the office signatory printed on the back of a farmer registry card, with the
 * signatory's stored signature when the LGU has uploaded one.
 *
 * A saved LGU profile takes precedence, including a deliberately blank pair.
 * Legacy config entries remain a fallback for offices without profiles, using
 * municipality name and supervising province to avoid same-name office matches.
 */
final class FarmerCardSignatory
{
    /** @return array{name: string, title: string, signature_url?: string}|null */
    public function forFarmer(Farmer $farmer): ?array
    {
        if ($farmer->municipality_id === null) {
            return null;
        }

        $municipality = Municipality::query()->active()->whereKey($farmer->municipality_id)
            ->whereHas('supervisingProvince', fn (Builder $query) => $query->active())->first();

        return $municipality ? $this->forMunicipality($municipality) : null;
    }

    /** @return array{name: string, title: string, signature_url?: string}|null */
    public function forMunicipality(Municipality $municipality): ?array
    {
        if (! $municipality->is_active || ! $municipality->supervisingProvince?->is_active) {
            return null;
        }
        if (Schema::hasTable('municipality_profiles') && ($profile = $municipality->profile)) {
            if (! ($profile->signatory_name && $profile->signatory_title)) {
                return null;
            }
            $signatory = ['name' => $profile->signatory_name, 'title' => $profile->signatory_title];
            // Only a signature saved for this named signatory is offered; the image itself is
            // served by an authorized office route, never embedded in public pages.
            if (Schema::hasColumn('municipality_profiles', 'signatory_signature_path') && $profile->signatory_signature_path) {
                $signatory['signature_url'] = route('settings.lgu.signature', $municipality)
                    .'?v='.substr(sha1($profile->signatory_signature_path), 0, 12);
            }

            return $signatory;
        }

        foreach ((array) config('farmer_card.signatories', []) as $entry) {
            $name = trim((string) ($entry['name'] ?? ''));
            $title = trim((string) ($entry['title'] ?? ''));
            $municipalities = array_values(array_filter((array) ($entry['municipalities'] ?? []), 'is_string'));
            $province = (string) ($entry['province'] ?? '');

            // An incomplete entry prints nothing rather than a half-filled signature block.
            if ($name === '' || $title === '' || $municipalities === [] || $province === '') {
                continue;
            }

            $matches = Municipality::query()->active()
                ->whereKey($municipality->getKey())
                ->whereIn('name', $municipalities)
                ->whereHas('supervisingProvince', fn (Builder $query) => $query->active()->where('name', $province))
                ->exists();

            if ($matches) {
                return ['name' => $name, 'title' => $title];
            }
        }

        return null;
    }
}
