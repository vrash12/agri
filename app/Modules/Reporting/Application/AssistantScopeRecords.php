<?php

namespace App\Modules\Reporting\Application;

use App\Models\ClimateRiskAssessment;
use App\Models\Farmer;
use App\Models\FarmPlot;
use App\Models\Municipality;
use App\Models\MunicipalityProfile;
use App\Models\MunicipalityWebsite;
use App\Models\ParcelFieldAssessment;
use App\Models\User;
use App\Modules\Assistant\Contracts\OfficeRecordReader;
use App\Support\MunicipalityAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

/** Additional local overview sources; never loads notes, evidence JSON or provider data. */
final class AssistantScopeRecords
{
    public function __construct(private MunicipalityAccess $access) {}

    /** @return list<string> */
    public function lines(User $user, int $year): array
    {
        Gate::forUser($user)->authorize('use', OfficeRecordReader::class);
        // Authorize every source before starting any operational query. Website
        // read access delegates to the LGU profile policy; field checks to plots.
        foreach ([MunicipalityProfile::class, Farmer::class, FarmPlot::class, ClimateRiskAssessment::class] as $model) {
            Gate::forUser($user)->authorize('viewAny', $model);
        }
        abort_unless($year >= 1900 && $year <= 2100, 422, 'Choose one reporting year between 1900 and 2100.');

        return [$this->profiles($user), $this->fields($user, $year), $this->climate($user, $year)];
    }

    private function profiles(User $user): string
    {
        if (! Schema::hasColumns('municipality_profiles', ['municipality_id'])) {
            return 'LGU setup: unavailable in this installation.';
        }
        $offices = $this->access->scopeMunicipalities(Municipality::query()->active(), $user)
            ->whereHas('supervisingProvince', fn (Builder $query) => $query->active());
        $officeIds = (clone $offices)->select('municipalities.id');
        $profiles = $this->access->scope(MunicipalityProfile::query(), $user)->whereIn('municipality_id', $officeIds);
        $websites = Schema::hasColumns('municipality_websites', ['municipality_id', 'is_published'])
            ? RecordReplyText::count($this->access->scope(MunicipalityWebsite::query(), $user)->publiclyVisible()->count(), 'published page')
            : 'public website records unavailable';

        return 'LGU setup (current): '.RecordReplyText::count((clone $offices)->count(), 'active office').', '
            .RecordReplyText::count($profiles->count(), 'configured profile').', '.$websites.'; publication does not confirm DNS or HTTPS.';
    }

    private function fields(User $user, int $year): string
    {
        if (! Schema::hasColumns('parcel_field_assessments', ['municipality_id', 'farmer_id', 'farm_plot_id', 'crop_year'])) {
            return "Field checks for crop year {$year}: unavailable in this installation.";
        }
        // Both the recorded owner and municipality must still match the plot's
        // current farmer, even when the caller can oversee multiple LGUs.
        $checks = $this->access->scope(ParcelFieldAssessment::query(), $user)->where('crop_year', $year)
            ->whereHas('farmPlot.farmer', fn (Builder $query) => $query
                ->whereColumn('farmers.id', 'parcel_field_assessments.farmer_id')
                ->whereColumn('farmers.municipality_id', 'parcel_field_assessments.municipality_id'));

        return "Field checks for crop year {$year}: ".RecordReplyText::count((clone $checks)->count(), 'saved observation').' on '
            .RecordReplyText::count((clone $checks)->distinct()->count('farm_plot_id'), 'parcel').'; these are archived checks, not live field conditions.';
    }

    private function climate(User $user, int $year): string
    {
        if (! Schema::hasColumns('climate_risk_assessments', ['municipality_id', 'observed_on'])) {
            return "Climate assessments observed in {$year}: unavailable in this installation.";
        }
        $assessments = $this->access->scope(ClimateRiskAssessment::query(), $user)
            ->where('observed_on', '>=', $year.'-01-01')->where('observed_on', '<', ($year + 1).'-01-01');

        return "Climate assessments observed in {$year}: ".RecordReplyText::count($assessments->count(), 'saved office assessment')
            .'; these are saved reports, not unique events or a live risk assessment.';
    }
}
