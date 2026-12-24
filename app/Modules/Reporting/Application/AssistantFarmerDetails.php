<?php

namespace App\Modules\Reporting\Application;

use App\Models\AgriculturalMachinery;
use App\Models\Farmer;
use App\Models\FarmerRegistrySourceRow;
use App\Models\FarmersCooperative;
use App\Models\FarmPlot;
use App\Models\ParcelFieldAssessment;
use App\Models\User;
use App\Support\MunicipalityAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

/** Bounded local farmer context. No private payload, provider request or inferred relationship. */
final class AssistantFarmerDetails
{
    private const NAMES_LIMIT = 5;

    public function __construct(private MunicipalityAccess $access) {}

    /** @return array{items:list<string>,limitations:list<string>} */
    public function read(User $user, Farmer $farmer, int $year): array
    {
        Gate::forUser($user)->authorize('viewAny', Farmer::class);
        abort_unless($year >= 1900 && $year <= 2100, 422, 'Choose one reporting year between 1900 and 2100.');
        // Re-read ownership instead of trusting an earlier caller's model or loaded relations.
        $base = $this->access->scope(Farmer::query(), $user)->whereKey($farmer->getKey());
        $columns = ['id', 'municipality_id'];
        foreach (['farm_location', 'ecosystem'] as $column) {
            if (Schema::hasColumn('farmers', $column)) {
                $columns[] = $column;
            }
        }
        $current = (clone $base)->first($columns);
        abort_unless($current, 404, 'That farmer is unavailable in your permitted area.');
        Gate::forUser($user)->authorize('view', $current);

        $items = [
            'Recorded farm location: '.(in_array('farm_location', $columns, true) ? $this->description($current->farm_location) : 'unavailable in this installation'),
            'Recorded ecosystem: '.(in_array('ecosystem', $columns, true) ? $this->description($current->ecosystem) : 'unavailable in this installation'),
        ];
        $references = [];
        foreach (['rsbsa_no' => 'RSBSA', 'ffrs' => 'FFRS'] as $column => $label) {
            $status = 'unavailable in this installation';
            if (Schema::hasColumn('farmers', $column)) {
                // The identifier itself is never selected or included in the response.
                $recorded = (clone $base)->whereNotNull($column)->whereRaw('TRIM('.$column.") <> ''")->exists();
                $status = $recorded ? 'recorded' : 'not recorded';
            }
            $references[] = $label.' '.$status;
        }
        $items[] = 'Registry reference coverage: '.implode('; ', $references).' (values stay on the authorized farmer record)';
        $items[] = $this->workbook($user, $current);
        $items[] = $this->cooperatives($user, $current);
        $items[] = $this->machinery($user, $current);
        $items[] = $this->fieldChecks($user, $current, $year);

        return ['items' => $items, 'limitations' => [
            'Workbook rows, memberships and machinery assignments are current saved records, not a historical snapshot or proof of eligibility or ownership.',
            'Field checks count saved visits. Follow-up figures use the last saved entry per parcel and season, which may refer to an earlier boundary; review parcel guidance before acting. They do not establish current crop condition or overdue work.',
            'Only explicit same-LGU links are used. Animal Health owner names are not linked to farmer identities; files, raw workbook data, private notes and satellite cache contents are not read into this summary.',
        ]];
    }

    private function workbook(User $user, Farmer $farmer): string
    {
        // Retained workbook rows use the registry's existing permission.
        Gate::forUser($user)->authorize('viewAny', Farmer::class);
        if (! $this->available('farmer_registry_source_rows', ['municipality_id', 'farmer_id', 'record_status'])) {
            return 'Linked workbook rows: unavailable in this installation';
        }
        $base = $this->forFarmer(FarmerRegistrySourceRow::query(), $user, $farmer);
        $known = [FarmerRegistrySourceRow::STATUS_ACTIVE => 'active', FarmerRegistrySourceRow::STATUS_OUTSIDE_LGU => 'Outside LGU', FarmerRegistrySourceRow::STATUS_DELISTED => 'Delisted'];
        $groups = (clone $base)->whereIn('record_status', array_keys($known))
            ->selectRaw('record_status, COUNT(*) as total')->groupBy('record_status')->get()->keyBy('record_status');
        $total = (clone $base)->count();
        $parts = [];
        $recognized = 0;
        foreach ($known as $key => $label) {
            $count = (int) ($groups->get($key)?->total ?? 0);
            $recognized += $count;
            $parts[] = RecordReplyText::number($count).' '.$label;
        }
        if ($total > $recognized) {
            $parts[] = RecordReplyText::number($total - $recognized).' with an unrecognized status';
        }

        return 'Linked workbook rows: '.RecordReplyText::number($total).' ('.implode(', ', $parts).'). These are imported rows, not distinct people; Delisted rows are references, not active registrations';
    }

    private function cooperatives(User $user, Farmer $farmer): string
    {
        Gate::forUser($user)->authorize('viewAny', FarmersCooperative::class);
        if (! $this->available('farmers_cooperatives', ['id', 'municipality_id', 'name'])
            || ! $this->available('cooperative_farmer', ['farmer_id', 'farmers_cooperative_id'])) {
            return 'Cooperative memberships: unavailable in this installation';
        }
        $base = $this->access->scope(FarmersCooperative::query(), $user)
            ->where('municipality_id', $farmer->municipality_id)
            ->whereHas('farmers', fn (Builder $q) => $q->whereKey($farmer->id)->where('farmers.municipality_id', $farmer->municipality_id));
        $total = (clone $base)->count();
        $names = (clone $base)->orderBy('name')->orderBy('id')->limit(self::NAMES_LIMIT)->pluck('name')
            ->map(fn ($name) => $this->description($name))->all();

        return 'Cooperative memberships: '.RecordReplyText::count($total, 'linked cooperative')
            .($names ? ' — '.implode('; ', $names) : '')
            .($total > self::NAMES_LIMIT ? '; showing the first '.self::NAMES_LIMIT.' names; open the cooperative register for the rest' : '');
    }

    private function machinery(User $user, Farmer $farmer): string
    {
        Gate::forUser($user)->authorize('viewAny', AgriculturalMachinery::class);
        if (! $this->available('agricultural_machineries', ['municipality_id', 'farmer_id', 'availability_status'])) {
            return 'Directly linked machinery: unavailable in this installation';
        }
        $base = $this->forFarmer(AgriculturalMachinery::query(), $user, $farmer);
        $total = (clone $base)->count();
        $groups = (clone $base)->whereIn('availability_status', array_keys(AgriculturalMachinery::AVAILABILITY_STATUSES))
            ->selectRaw('availability_status, COUNT(*) as total')->groupBy('availability_status')->get()->keyBy('availability_status');
        $parts = [];
        $recognized = 0;
        foreach (AgriculturalMachinery::AVAILABILITY_STATUSES as $key => $label) {
            $count = (int) ($groups->get($key)?->total ?? 0);
            $recognized += $count;
            if ($count > 0) {
                $parts[] = RecordReplyText::number($count).' '.mb_strtolower($label);
            }
        }
        if ($total > $recognized) {
            $parts[] = RecordReplyText::number($total - $recognized).' with an unrecognized availability status';
        }

        return 'Directly linked machinery: '.RecordReplyText::count($total, 'asset').($parts ? ' ('.implode(', ', $parts).')' : '')
            .'; cooperative assets are not automatically assigned to each member';
    }

    private function fieldChecks(User $user, Farmer $farmer, int $year): string
    {
        Gate::forUser($user)->authorize('viewAny', FarmPlot::class);
        if (! $this->available('parcel_field_assessments', ['id', 'municipality_id', 'farmer_id', 'farm_plot_id', 'crop_year', 'season'])
            || ! $this->available('farm_plots', ['id', 'farmer_id'])) {
            return "Field checks for {$year}: unavailable in this installation";
        }
        $base = $this->forFarmer(ParcelFieldAssessment::query(), $user, $farmer)
            ->where('crop_year', $year)
            ->whereIn('farm_plot_id', FarmPlot::query()->where('farmer_id', $farmer->id)->select('id'));
        $total = (clone $base)->count();
        $parcels = (clone $base)->distinct()->count('farm_plot_id');
        $line = "Field checks for {$year}: ".RecordReplyText::count($total, 'saved check').' on '.RecordReplyText::count($parcels, 'parcel');
        if (! Schema::hasColumn('parcel_field_assessments', 'evidence')) {
            return $line.'; follow-up status is unavailable in this installation';
        }
        if ($total === 0) {
            return $line.'; no linked field observations are recorded for this year';
        }
        // Append-only history is not a count of currently open tasks. Use the
        // last entry per valid parcel/season, selecting JSON statuses only in SQL.
        $latestIds = (clone $base)->whereIn('season', ['dry', 'wet'])->selectRaw('MAX(id)')->groupBy('farm_plot_id', 'season');
        $latest = (clone $base)->whereIn('id', $latestIds);
        $snapshots = (clone $latest)->count();
        $open = (clone $latest)->where('evidence->follow_up_status', 'open')->count();
        $completed = (clone $latest)->where('evidence->follow_up_status', 'completed')->count();
        $unknownSeason = (clone $base)->where(fn (Builder $query) => $query->whereNull('season')->orWhereNotIn('season', ['dry', 'wet']))->count();

        return $line.'. Latest saved follow-up per parcel/season: '.RecordReplyText::number($open).' marked open, '
            .RecordReplyText::number($completed).' marked completed, '.RecordReplyText::number($snapshots - $open - $completed).' status not recognized'
            .($unknownSeason > 0 ? '; '.RecordReplyText::count($unknownSeason, 'check has', 'checks have').' an unrecognized season and cannot establish a seasonal follow-up' : '')
            .'; these are saved snapshots, not a live condition or overdue-work assessment';
    }

    private function forFarmer(Builder $query, User $user, Farmer $farmer): Builder
    {
        return $this->access->scope($query, $user)->where('farmer_id', $farmer->id)->where('municipality_id', $farmer->municipality_id);
    }

    /** @param list<string> $columns */
    private function available(string $table, array $columns): bool
    {
        return Schema::hasTable($table) && Schema::hasColumns($table, $columns);
    }

    private function description(mixed $value): string
    {
        if (! is_string($value) || trim($value) === '' || mb_strtoupper(trim($value)) === 'UNKNOWN') {
            return 'not recorded';
        }

        $text = preg_replace('/[\p{C}\s]+/u', ' ', trim($value));

        return mb_strlen($text) > 160 ? mb_substr($text, 0, 157).'…' : $text;
    }
}
