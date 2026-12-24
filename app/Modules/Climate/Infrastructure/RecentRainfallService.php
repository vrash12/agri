<?php

namespace App\Modules\Climate\Infrastructure;

use App\Support\LocalTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Recent 30-day rainfall and its same-dates reference from the Open-Meteo
 * Historical Weather API. Only the scheduled refresh calls this; pages read the
 * stored summary.
 *
 * Replaced CHIRPS through ClimateSERV on December 24, 2026: that feed returned no
 * daily values after September 30, 2026. See docs/CLIMATE_AUTOMATED_SOURCES.md.
 */
class RecentRainfallService
{
    public const PROVIDER_URL = 'https://open-meteo.com/en/docs/historical-weather-api';

    /** One dataset for every year, so a comparison never mixes models. */
    public const MODEL = 'ecmwf_ifs';

    public const DATASET = 'open-meteo-ecmwf-ifs';

    /** Approximate width of one model grid cell. */
    public const GRID_KM = 9;

    public const PERIOD_DAYS = 30;

    /** The newest local days are left out while their values can still change. */
    public const SETTLING_DAYS = 2;

    /** How many days the window may move back to find 30 complete days. */
    public const MAX_SHIFT_DAYS = 7;

    /**
     * Provider failures throw, so an outage is reported as a failure and never
     * replaces a stored reading. Incomplete days return an unavailable result.
     *
     * @param  array<string, mixed>  $coordinates
     * @return array<string, mixed>
     */
    public function forCoordinates(array $coordinates): array
    {
        if (! is_numeric($coordinates['latitude'] ?? null) || ! is_numeric($coordinates['longitude'] ?? null)
            || abs((float) $coordinates['latitude']) > 90 || abs((float) $coordinates['longitude']) > 180) {
            return $this->unavailable('The municipality rainfall reference point is unavailable.');
        }

        $latest = CarbonImmutable::parse(LocalTime::now()->toDateString(), 'UTC')->subDays(self::SETTLING_DAYS);
        $series = $this->daily($coordinates, $latest->subDays(self::PERIOD_DAYS - 1 + self::MAX_SHIFT_DAYS), $latest);
        $end = $this->latestCompleteEnd($series, $latest);
        if ($end === null) {
            return $this->unavailable('Waiting for '.self::PERIOD_DAYS.' complete daily rainfall estimates. Missing days are not counted as zero rainfall.');
        }

        $rainfall = round((float) $this->total($series, $end), 2);
        $requested = min(5, max(1, (int) config('climate.sources.recent_rain.baseline_years', 3)));
        $totals = [];
        for ($year = 1; $year <= $requested; $year++) {
            $to = $end->subYearsNoOverflow($year);
            $total = $this->total($this->daily($coordinates, $to->subDays(self::PERIOD_DAYS - 1), $to), $to);
            if ($total !== null) {
                $totals[] = $total;
            }
        }
        $baseline = count($totals) === $requested ? round(array_sum($totals) / $requested, 2) : null;

        return [
            'available' => true,
            'status_message' => $baseline === null ? 'Rainfall is available. The comparison is waiting for complete earlier years.' : null,
            'observed_on' => $end->toDateString(),
            'period_start' => $end->subDays(self::PERIOD_DAYS - 1)->toDateString(),
            'period_end' => $end->toDateString(),
            'rainfall_mm' => $rainfall,
            'baseline_mm' => $baseline,
            'anomaly_percent' => $baseline !== null && $baseline > 0 ? round(100 * ($rainfall - $baseline) / $baseline, 2) : null,
            'baseline_years' => count($totals),
            'baseline_years_requested' => $requested,
            'days_available' => self::PERIOD_DAYS,
            'coverage_complete' => true,
            'fetched_at' => now()->utc()->toIso8601String(),
        ];
    }

    /**
     * Valid daily totals in millimetres, keyed by local date. Missing, repeated
     * or impossible values are left out instead of becoming zero.
     *
     * @return array<string, float>
     */
    private function daily(array $coordinates, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $payload = Http::acceptJson()->connectTimeout(5)
            ->timeout(min(30, max(5, (int) config('climate.sources.recent_rain.timeout_seconds', 20))))
            ->retry(3, 1000)
            ->get((string) config('climate.sources.recent_rain.endpoint'), [
                'latitude' => (float) $coordinates['latitude'],
                'longitude' => (float) $coordinates['longitude'],
                'start_date' => $from->toDateString(),
                'end_date' => $to->toDateString(),
                'daily' => 'precipitation_sum',
                'timezone' => LocalTime::timezone(),
                'models' => self::MODEL,
            ])->throw()->json();

        $dates = $payload['daily']['time'] ?? null;
        $amounts = $payload['daily']['precipitation_sum'] ?? null;
        if (! is_array($dates) || ! is_array($amounts) || count($dates) !== count($amounts)
            || ($payload['daily_units']['precipitation_sum'] ?? null) !== 'mm') {
            throw new RuntimeException('The rainfall provider returned an unexpected response.');
        }

        $values = [];
        $seen = [];
        foreach (array_values($dates) as $index => $date) {
            if (! is_string($date) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
                || $date < $from->toDateString() || $date > $to->toDateString()) {
                continue;
            }
            $amount = array_values($amounts)[$index];
            if (isset($seen[$date])) {
                unset($values[$date]);
            } elseif ((is_int($amount) || is_float($amount)) && is_finite((float) $amount) && $amount >= 0 && $amount <= 2000) {
                $values[$date] = (float) $amount;
            }
            $seen[$date] = true;
        }

        return $values;
    }

    private function latestCompleteEnd(array $series, CarbonImmutable $latest): ?CarbonImmutable
    {
        for ($shift = 0; $shift <= self::MAX_SHIFT_DAYS; $shift++) {
            if ($this->total($series, $latest->subDays($shift)) !== null) {
                return $latest->subDays($shift);
            }
        }

        return null;
    }

    /** Null unless every day of the window ending on this date is present. */
    private function total(array $series, CarbonImmutable $end): ?float
    {
        $total = 0.0;
        for ($day = 0; $day < self::PERIOD_DAYS; $day++) {
            $date = $end->subDays($day)->toDateString();
            if (! array_key_exists($date, $series)) {
                return null;
            }
            $total += $series[$date];
        }

        return $total;
    }

    /** @return array<string, mixed> */
    private function unavailable(string $message): array
    {
        return ['available' => false, 'status_message' => $message];
    }
}
