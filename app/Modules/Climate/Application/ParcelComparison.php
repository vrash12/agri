<?php

namespace App\Modules\Climate\Application;

use App\Models\FarmPlot;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Two authorized parcels, presented independently: no provider, ranking or inferred diagnosis. */
final class ParcelComparison
{
    public const LIMITS = 'Crop and field checks use the selected year and season. Harvest history retains each record’s own period; satellite and municipality weather use their latest saved evidence and its own dates, not the selected crop period. Different observation dates, cloud cover and missing evidence can prevent meaningful comparison. Municipality rainfall is shared area evidence, not a measurement at either parcel.';

    public function __construct(private ParcelBriefing $briefings) {}

    public function compare(User $user, FarmPlot $plot, FarmPlot $other, int $year, string $season): array
    {
        // Authorize both before any crop, field, harvest or cached climate evidence
        // is read. An inaccessible comparison target must not reveal its existence.
        Gate::forUser($user)->authorize('view', $plot);
        abort_unless(Gate::forUser($user)->allows('view', $other), 404);
        if ($plot->is($other)) {
            throw ValidationException::withMessages(['compare_plot_id' => 'Choose a different parcel to compare.']);
        }
        abort_unless($plot->farmer && $other->farmer, 404);
        if ((int) $plot->farmer->municipality_id !== (int) $other->farmer->municipality_id) {
            throw ValidationException::withMessages(['compare_plot_id' => 'Choose two parcels belonging to the same LGU.']);
        }

        return [
            'period' => ['year' => $year, 'season' => $season],
            'checked_at' => now('UTC')->toIso8601String(),
            'summary' => 'Side-by-side saved evidence. No AI was used, and neither parcel is ranked as healthier, more productive or more suitable.',
            'limits' => self::LIMITS,
            'parcels' => [
                $this->present($user, $plot, $year, $season, 'Parcel A'),
                $this->present($user, $other, $year, $season, 'Parcel B'),
            ],
        ];
    }

    private function present(User $user, FarmPlot $plot, int $year, string $season, string $label): array
    {
        $briefing = $this->briefings->compose($plot, $user, $year, $season,
            $this->briefings->evidence($plot, $user, $year, $season));

        return [
            'label' => $label, 'name' => trim((string) $plot->name) !== '' ? $plot->name : 'Unnamed parcel',
            'headline' => $briefing['headline'], 'context' => $briefing['context'],
            'items' => array_map(fn (array $item): array => array_intersect_key($item,
                array_flip(['key', 'title', 'status', 'scope', 'text', 'lines'])), $briefing['items']),
            'next_step' => array_intersect_key($briefing['next_step'], array_flip(['title', 'text', 'source'])),
            'unavailable' => $briefing['unavailable'], 'limits' => $briefing['limits'].' '.self::LIMITS,
            'links' => [
                ['label' => 'Crop guidance and field checks', 'url' => route('farm-plots.agronomy.show', ['plot' => $plot->id, 'year' => $year, 'season' => $season])],
                ['label' => 'Review saved satellite checks', 'url' => route('farm-plots.satellite.show', $plot)],
            ],
        ];
    }
}
