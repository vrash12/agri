<?php

namespace App\Modules\Climate\Application;

use App\Models\ClimateRiskAssessment;
use App\Models\ParcelFieldAssessment;
use App\Models\User;
use App\Modules\Climate\Infrastructure\ChirpsRainfallService;
use App\Support\LocalTime;

/**
 * The reviewable "Methods & thresholds" page.
 *
 * Every value is read from the live configuration or the class constants the
 * checks themselves use, so the page cannot drift from the running rules. It
 * reads no operational records except the scoped confirmation counts.
 */
final class EvidenceMethods
{
    public const SENTINEL_DATA_URL = 'https://docs.sentinel-hub.com/api/latest/data/sentinel-2-l2a/';

    public const SENTINEL_STATISTICS_URL = 'https://documentation.dataspace.copernicus.eu/APIs/SentinelHub/Statistical.html';

    public const SENTINEL_QUOTAS_URL = 'https://documentation.dataspace.copernicus.eu/Quotas.html';

    public const OPEN_METEO_URL = 'https://open-meteo.com/en/docs';

    public const PAGASA_ENSO_URL = 'https://www.pagasa.dost.gov.ph/climate/el-nino-la-nina/advisories';

    /** Kilometres per degree of latitude, for the plain-language rainfall area size. */
    private const KM_PER_DEGREE_LATITUDE = 111.32;

    public function __construct(private SatelliteWarningConfirmations $confirmations) {}

    /** @return array<string, mixed> */
    public function page(User $user): array
    {
        return [
            'generated_at' => LocalTime::now(),
            'profile_version' => (string) config('agronomy.profile_version'),
            'scope' => $user->scopeLabel(),
            'suitability' => $this->suitability(),
            'satellite' => $this->satellite(),
            'rainfall' => $this->rainfall(),
            'visit_priority' => $this->visitPriority(),
            'sources' => $this->sources(),
            'not_meaning' => $this->notMeaning(),
            'confirmation' => $this->confirmations->summarize($user),
        ];
    }

    /** Plain decimal text without trailing zeros, e.g. 5.5, 7, 0.05, 2,000. */
    public static function number(int|float $value): string
    {
        $text = rtrim(rtrim(number_format((float) $value, 4, '.', ','), '0'), '.');

        return $text === '-0' ? '0' : $text;
    }

    /** @return array<string, mixed> */
    private function suitability(): array
    {
        $profiles = [];
        foreach (ParcelSuitability::CROPS as $crop) {
            $profile = config('agronomy.profiles.'.$crop);
            if (! is_array($profile)) {
                continue;
            }
            $profiles[] = [
                'crop' => (string) ($profile['label'] ?? $crop),
                'ph' => self::range($profile['ph'] ?? []),
                'temperature' => self::range($profile['temperature'] ?? [], ' °C'),
                'textures' => self::labels($profile['textures'] ?? []),
                'drainage' => self::labels($profile['drainage'] ?? []),
                'source' => is_string($profile['source'] ?? null) ? $profile['source'] : null,
            ];
        }
        $ecocrop = ['label' => 'FAO Ecocrop crop profiles (linked per crop above)', 'url' => $profiles[0]['source'] ?? null];
        $minimumClimate = (int) config('agronomy.minimum_climate_period_days', 30);
        $reliable = ParcelFieldAssessment::WATER['reliable'];

        return [
            'profiles' => $profiles,
            'rules' => [
                self::rule('Soil acidity (pH)', 'The recorded soil pH (0–14) compared with the crop’s reference range.',
                    'Matches when the value is inside the crop’s pH range in the table above; otherwise “review”.',
                    $ecocrop, 'Species-wide range. Local varieties, liming and soil management can change what is workable.'),
                self::rule('Soil texture', 'The recorded texture class (sandy, loamy or clayey).',
                    'Matches when the class is one listed for the crop above.',
                    $ecocrop, 'Three broad classes only; it is not a laboratory particle-size analysis.'),
                self::rule('Drainage', 'The recorded drainage class (good, moderate or poor).',
                    'Matches when the class is one listed for the crop above. For irrigated lowland rice, slow (poor) drainage is the reference.',
                    ['label' => 'FAO lowland rice soil and basin irrigation', 'url' => ParcelSuitability::RICE_SOIL_SOURCE],
                    'A field observation, not a drainage measurement. Flood depth and bunds still need checking.'),
                self::rule('Slope and irrigation layout', 'The recorded slope in percent.',
                    'Matches when below '.self::number(ParcelSuitability::GENTLE_SLOPE_PERCENT).'% (the same value for every crop).',
                    ['label' => 'FAO surface-irrigation terrain reference', 'url' => ParcelSuitability::SLOPE_SOURCE],
                    'A steeper slope does not rule out a crop; terraces, runoff and the irrigation layout decide it.'),
                self::rule('Growing-period temperature', 'The recorded average temperature for a dated growing period.',
                    'Matches when inside the crop’s temperature range above. The period must be '.$minimumClimate.'–'
                        .ParcelSuitability::MAXIMUM_CLIMATE_PERIOD_DAYS.' days long and end on or before the assessment date.',
                    $ecocrop, 'An average hides hot or cold spells at sensitive stages such as flowering.'),
                self::rule('Verified water availability', 'The water supply recorded in a recent, sourced field record.',
                    'Matches only when the record says “'.$reliable.'”.',
                    ['label' => 'FAO crop water needs', 'url' => ParcelSuitability::WATER_SOURCE],
                    'Timing, amount and quality of water still need checking. A seasonal rainfall total is shown for context and never counts as water availability.'),
            ],
            'freshness' => $this->freshness(),
            'statuses' => [
                ['label' => ParcelSuitability::STATUSES['potentially_suitable']['label'],
                    'rule' => 'Every factor has current evidence and matches its reference.',
                    'meaning' => ParcelSuitability::STATUSES['potentially_suitable']['summary']],
                ['label' => ParcelSuitability::STATUSES['review_needed']['label'],
                    'rule' => 'Every factor has current evidence and at least one is outside its reference.',
                    'meaning' => ParcelSuitability::STATUSES['review_needed']['summary']],
                ['label' => ParcelSuitability::STATUSES['insufficient_evidence']['label'],
                    'rule' => 'Any factor is missing or too old, the crop has no reference profile, or the assessment does not match the current parcel boundary.',
                    'meaning' => ParcelSuitability::STATUSES['insufficient_evidence']['summary']],
            ],
            'limits' => ParcelSuitability::LIMITS,
        ];
    }

    /** @return list<array{group: string, days: int, applies: string}> */
    private function freshness(): array
    {
        $groups = [
            'assessment' => ['Parcel assessment', 'The assessment date itself. An older assessment makes every factor “missing”.'],
            'soil' => ['Soil record', 'pH, texture and drainage, by the soil observation date.'],
            'terrain' => ['Terrain record', 'Slope, by the terrain observation date.'],
            'climate' => ['Growing-period climate record', 'Temperature and rainfall, by the end of the recorded period.'],
            'water' => ['Water-supply check', 'Water availability, by the water observation date.'],
            'field' => ['Field check', 'Crop stage, field condition and planting date used for field-check prompts.'],
            'satellite' => ['Satellite picture', 'The newest saved picture must be this recent to describe a current change.'],
        ];
        $days = (array) config('agronomy.freshness_days', []);
        $rows = [];
        foreach ($groups as $key => [$label, $applies]) {
            if (isset($days[$key]) && is_numeric($days[$key])) {
                $rows[] = ['group' => $label, 'days' => (int) $days[$key], 'applies' => $applies];
            }
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    private function satellite(): array
    {
        $ndvi = SatelliteIndex::definition('ndvi');
        $ndmi = SatelliteIndex::definition('ndmi');
        $data = ['label' => 'Sentinel-2 Level-2A data and Scene Classification', 'url' => self::SENTINEL_DATA_URL];
        $statistics = ['label' => 'Copernicus Data Space Statistical API', 'url' => self::SENTINEL_STATISTICS_URL];
        $classes = ['4' => 'vegetation', '5' => 'not vegetated', '6' => 'water'];
        $kept = implode(', ', array_map(fn (int $class): string => $class.' ('.($classes[(string) $class] ?? 'class '.$class).')',
            SatelliteIndex::USABLE_SCENE_CLASSES));
        $minimumGap = (int) config('agronomy.satellite_minimum_gap_days', 3);
        $maximumGap = (int) config('agronomy.satellite_maximum_gap_days', 45);
        $fresh = (int) config('agronomy.freshness_days.satellite', 14);
        $stages = implode(', ', array_map(fn (string $stage): string => ParcelFieldAssessment::STAGES[$stage] ?? $stage,
            ParcelStressMonitor::ACTIVE_STAGES));
        $automatic = (bool) config('climate.sources.sentinel2.enabled', false);
        $others = array_map(fn (string $id): string => strtoupper($id).' '.SatelliteIndex::definition($id)['formula'],
            array_values(array_diff(SatelliteIndex::IDS, SatelliteWarningConfirmations::DECLINE_INDICES)));

        return [
            'rules' => [
                self::rule('Picture source', 'Surface reflectance from the Copernicus Sentinel-2 satellites (Level-2A, harmonized values).',
                    'One least-cloudy picture mosaic per UTC day, clipped to the saved parcel boundary. The boundary is never simplified for measurement.',
                    $statistics, 'Sentinel-2 passes every few days; clouds can leave long gaps with no usable picture.'),
                self::rule('Plant greenness (NDVI)', 'How green the plants inside the parcel look from space.',
                    $ndvi['formula'].' on a '.$ndvi['resolution_m'].' m grid; possible values '.self::number($ndvi['minimum']).' to '.self::number($ndvi['maximum']).'.',
                    $data, $ndvi['reading_help']),
                self::rule('Water signal in plants (NDMI)', 'The near-infrared / shortwave-infrared contrast linked to water in leaves.',
                    $ndmi['formula'].' on a '.$ndmi['resolution_m'].' m grid; possible values '.self::number($ndmi['minimum']).' to '.self::number($ndmi['maximum']).'.',
                    $data, $ndmi['reading_help']),
                self::rule('Other indices', 'Alternative greenness views offered on the satellite page.',
                    implode('; ', $others).'. Shown for viewing only; not used for warnings or visit priority.',
                    $data, 'Compare pictures from a similar growth stage.'),
                self::rule('How a reading is taken', 'One number per picture day for the whole parcel.',
                    'The mean of all usable pixels inside the boundary, saved with its usable-pixel count. A day with no usable pixels is “no data”, never zero.',
                    $statistics, 'Edge pixels can mix the parcel with roads, bunds or neighbouring fields, especially on small parcels.'),
                self::rule('Cloud and no-data handling', 'Which pixels are allowed into the average.',
                    'Kept: Scene Classification classes '.$kept.', with valid data and non-negative reflectance in every band used; near-zero denominators are no data. The scene cloud-cover filter is chosen for each check (0–100%); the automatic refresh uses '
                        .SatelliteIndex::AUTOMATIC_SCENE_CLOUD_LIMIT.'%.',
                    $data, 'The classification is automated; thin cloud, haze or shadow can still pass the mask.'),
                self::rule('Saved picture history', 'Which earlier readings can be compared.',
                    'Readings from checks already run are kept for '.ParcelSatelliteHistory::KEEP_DAYS.' days, at most '.ParcelSatelliteHistory::MAX_PICTURES
                        .' per index. A different cloud filter, boundary, owner or processing method starts a new series that is not compared with the old one.',
                    null, 'Only checks someone ran (or the optional automatic refresh) are saved; there is no complete archive.'),
                self::rule('Comparable pictures', 'When two readings describe a change.',
                    'Same index and series, taken '.$minimumGap.'–'.$maximumGap.' days apart. The newest picture must be within '.$fresh.' days of today; older pictures are history only.',
                    null, 'Sun angle, haze, soil moisture and the share of visible pixels can still differ between two comparable pictures.'),
                self::rule('Parcel-page satellite prompt', 'When the parcel’s field-check guidance mentions a satellite decrease.',
                    'Any decrease in NDVI or NDMI between the newest and the previous comparable picture, shown only when the latest field check records a growing crop ('
                        .$stages.'), a planting date is recorded (earlier pictures are ignored) and a water, crop-condition or area weather concern also exists.',
                    null, 'Supports a field visit; it cannot identify the cause or confirm drought.'),
                self::rule('Request budget', 'How many processing requests the office may send.',
                    'Local ceilings of '.self::number((int) config('sentinel.daily_requests')).' requests per day and '.self::number((int) config('sentinel.monthly_requests'))
                        .' per month for all accounts together. Results are reused for '.(int) config('sentinel.cache_minutes').' minutes, or '
                        .(int) config('sentinel.historical_cache_days').' days once the period is more than '.(int) config('sentinel.settlement_days').' days old.',
                    ['label' => 'Copernicus Data Space quotas', 'url' => self::SENTINEL_QUOTAS_URL],
                    'A local safeguard only; the provider account has its own separate quota.'),
                self::rule('Automatic refresh', 'Whether NDVI is refreshed without a staff request.',
                    $automatic ? 'On: up to '.(int) config('climate.sources.sentinel2.max_plots').' parcels per run, skipping parcels refreshed within '
                        .(int) config('climate.sources.sentinel2.refresh_hours').' hours. Only the newest NDVI reading is kept.'
                        : 'Off. Readings exist only where staff ran a satellite check.',
                    null, 'Coverage depends on which parcels were checked, so it is not a full survey.'),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function rainfall(): array
    {
        $thresholds = ClimateAutomaticMonitor::thresholds();
        $configured = (int) config('climate.sources.chirps.baseline_years', 3);
        $baselineNote = $configured < ClimateAutomaticMonitor::MINIMUM_BASELINE_YEARS
            ? ' With fewer than '.ClimateAutomaticMonitor::MINIMUM_BASELINE_YEARS.' years configured, this prompt cannot appear.' : '';
        $chirps = ['label' => 'CHIRPS rainfall estimates', 'url' => ChirpsRainfallService::PROVIDER_URL];
        $forecast = ['label' => 'Open-Meteo forecast API', 'url' => self::OPEN_METEO_URL];
        $width = 2 * ChirpsRainfallService::AREA_HALF_WIDTH_DEGREES;
        $period = ClimateAutomaticMonitor::RAINFALL_PERIOD_DAYS;

        return [
            'rules' => [
                self::rule('Recent rainfall', 'Estimated rain over the municipality area from CHIRPS daily data, requested through ClimateSERV.',
                    'Total of '.$period.' complete consecutive days, averaged over a '.self::number($width).'° square (about '
                        .self::number(round($width * self::KM_PER_DEGREE_LATITUDE, 1)).' km north–south) centred on the municipality boundary’s reference point. The window ends no later than the latest completed 5-day (pentad) period, allowing '
                        .ChirpsRainfallService::PUBLICATION_LAG_DAYS.' days for publication, and must end within '.ClimateAutomaticMonitor::RAINFALL_LATEST_END_DAYS.' days of today.',
                    $chirps, 'A satellite-and-gauge estimate for an area, not a rain-gauge reading for a parcel. Missing days are never counted as zero.'),
                self::rule('Rainfall reference', 'What “normal” means for the same time of year.',
                    'The average '.$period.'-day total for the same calendar window in each of the previous '.$configured
                        .' year(s) (configurable from 1 to 5). Every reference year must be complete.',
                    $chirps, 'A short recent reference, not a 30-year climate normal.'),
                self::rule('Rainfall deficit prompt', 'Whether recent rain is well below the reference.',
                    'Prompt when 100 × (recent − reference) ÷ reference ≤ −'.self::number($thresholds['rainfall_deficit']).'%. Requires at least '
                        .ClimateAutomaticMonitor::MINIMUM_BASELINE_YEARS.' complete reference years.'.$baselineNote,
                    $chirps, 'One area and one month. It does not say whether a particular field has enough water.'),
                self::rule('Hot weather prompt', 'The highest daily maximum temperature in the forecast.',
                    'Prompt when the '.ClimateAutomaticMonitor::FORECAST_DAYS.'-day forecast maximum is at least '.self::number($thresholds['temperature'])
                        .' °C, with all '.ClimateAutomaticMonitor::FORECAST_DAYS.' daily values present.',
                    $forecast, 'A model forecast at one reference point; field temperatures can differ.'),
                self::rule('Little forecast rain prompt', 'Forecast rain for the coming week.',
                    'Prompt when the '.ClimateAutomaticMonitor::FORECAST_DAYS.'-day forecast total is below '.self::number($thresholds['forecast_rain']).' mm.',
                    $forecast, 'Forecast rain is uncertain, especially for local showers.'),
                self::rule('Current readings', 'When a stored reading is still used for prompts.',
                    'The forecast must have been fetched within '.ClimateAutomaticMonitor::MAX_AGE_HOURS['open_meteo'].' hours and cover today; the rainfall reading within '
                        .ClimateAutomaticMonitor::MAX_AGE_HOURS['chirps'].' hours. Older or incomplete readings are shown as waiting, not as dry.',
                    null, 'A delayed source shows as missing evidence rather than as a normal reading.'),
                self::rule('Refresh schedule', 'How often the server asks the sources for new readings.',
                    'Forecast: when the stored reading is older than '.(int) config('climate.sources.open_meteo.refresh_hours').' hours ('
                        .(config('climate.sources.open_meteo.enabled', true) ? 'on' : 'off').'). Rainfall: older than '.(int) config('climate.sources.chirps.refresh_hours')
                        .' hours ('.(config('climate.sources.chirps.enabled', true) ? 'on' : 'off').'). The jobs run from the server scheduler and only store evidence.',
                    null, 'If the scheduler stops, readings age and prompts stop rather than guessing.'),
                self::rule('Office risk level', 'The level shown on the El Niño readiness map.',
                    'Entered by staff ('.implode(', ', ClimateRiskAssessment::LEVELS).') from a dated PAGASA reference or field review, with a review-by date. Never computed from the readings above.',
                    ['label' => 'PAGASA El Niño / La Niña advisories', 'url' => self::PAGASA_ENSO_URL],
                    'A local response priority, not an official ENSO or drought category.'),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function visitPriority(): array
    {
        $fresh = (int) config('agronomy.freshness_days.satellite', 14);
        $gap = (int) config('agronomy.satellite_minimum_gap_days', 3).'–'.(int) config('agronomy.satellite_maximum_gap_days', 45);
        $rules = [
            'visit_overdue' => ['The latest field check for the selected year and season, recorded for the parcel’s current boundary and owner, has an open follow-up whose next inspection date is today or earlier.',
                'A due visit does not mean the crop is damaged.'],
            'satellite_decline' => ['Saved NDVI or NDMI fell by at least '.self::number(ParcelVisitPriority::DECLINE_THRESHOLD).' between the newest picture (within '
                .$fresh.' days of today) and the previous comparable picture ('.$gap.' days earlier). The planting date is not used here.',
                'Harvest, growth stage, water in the field and clouds can also lower these values.'],
            'no_harvest' => ['A crop is saved for the selected year and season, and no harvest record for the same farmer, year and season is linked to the parcel or its crop section.',
                'The harvest may simply not be recorded yet.'],
        ];
        $rows = [];
        foreach (ParcelVisitPriority::REASONS as $key => $label) {
            $rows[] = self::rule($label, 'Map field-visit priority reason.', $rules[$key][0] ?? 'See the map legend.', null,
                $rules[$key][1] ?? 'A planning aid only.');
        }

        return [
            'rules' => $rows,
            'level' => '“High” when a visit is overdue or more than one reason applies; otherwise “Check”. Reasons are worked out for up to '
                .ParcelVisitPriority::BATCH.' loaded parcels at a time, from saved records only.',
        ];
    }

    /** @return list<array{label: string, url: string, used_for: string}> */
    private function sources(): array
    {
        $sources = [];
        foreach (ParcelSuitability::CROPS as $crop) {
            $profile = config('agronomy.profiles.'.$crop);
            if (is_array($profile) && is_string($profile['source'] ?? null)) {
                $sources[] = ['label' => 'FAO Ecocrop: '.($profile['label'] ?? $crop), 'url' => $profile['source'], 'used_for' => 'Crop pH, temperature, texture and drainage ranges'];
            }
        }

        return [...$sources,
            ['label' => 'FAO surface-irrigation terrain reference', 'url' => ParcelSuitability::SLOPE_SOURCE, 'used_for' => 'Slope rule'],
            ['label' => 'FAO crop water needs', 'url' => ParcelSuitability::WATER_SOURCE, 'used_for' => 'Water-availability rule'],
            ['label' => 'FAO lowland rice soil and basin irrigation', 'url' => ParcelSuitability::RICE_SOIL_SOURCE, 'used_for' => 'Rice drainage reference'],
            ['label' => 'Sentinel-2 Level-2A data and Scene Classification', 'url' => self::SENTINEL_DATA_URL, 'used_for' => 'NDVI, NDMI and cloud masking'],
            ['label' => 'Copernicus Data Space Statistical API', 'url' => self::SENTINEL_STATISTICS_URL, 'used_for' => 'Parcel averages and pixel counts'],
            ['label' => 'Copernicus Data Space quotas', 'url' => self::SENTINEL_QUOTAS_URL, 'used_for' => 'Provider request limits'],
            ['label' => 'CHIRPS rainfall estimates (Climate Hazards Center)', 'url' => ChirpsRainfallService::PROVIDER_URL, 'used_for' => 'Recent rainfall and its reference'],
            ['label' => 'ClimateSERV API (SERVIR)', 'url' => ChirpsRainfallService::API_URL, 'used_for' => 'CHIRPS area averages'],
            ['label' => 'Open-Meteo forecast API', 'url' => self::OPEN_METEO_URL, 'used_for' => 'Heat and forecast-rain prompts'],
            ['label' => 'PAGASA El Niño / La Niña advisories', 'url' => self::PAGASA_ENSO_URL, 'used_for' => 'Official reference for office risk levels'],
        ];
    }

    /** @return list<string> */
    private function notMeaning(): array
    {
        return [
            '“'.ParcelSuitability::STATUSES['potentially_suitable']['label'].'” is a screening against broad FAO Ecocrop ranges. It is not a land-suitability classification, soil test, certification or yield forecast.',
            'A satellite change shows that greenness or the plant water signal changed. It does not diagnose disease, pests, drought, nutrient problems or damage, and it cannot tell a harvest from crop stress.',
            'Rainfall and heat prompts are inspection reminders for the office. They are not an El Niño, dry-spell or drought declaration; PAGASA issues the official advisories and assessments.',
            'No automatic reading sets an office risk level or marks a parcel as affected. Staff record those decisions with a dated source.',
            'Field-visit priority is a planning aid. It does not decide eligibility for assistance, insurance or damage claims.',
            'Missing data stays missing: a day without a reading is never counted as zero rain or zero greenness.',
        ];
    }

    /** @param  array<string, string>|null  $source */
    private static function rule(string $rule, string $measures, string $values, ?array $source, string $limit): array
    {
        return ['rule' => $rule, 'measures' => $measures, 'values' => $values,
            'source' => is_string($source['url'] ?? null) ? $source : null, 'limit' => $limit];
    }

    private static function range(mixed $range, string $unit = ''): string
    {
        return is_array($range) && count($range) === 2 && is_numeric($range[0]) && is_numeric($range[1])
            ? self::number($range[0]).'–'.self::number($range[1]).$unit : 'Not set';
    }

    /** @param  mixed  $values */
    private static function labels($values): string
    {
        $values = array_filter(is_array($values) ? $values : [], 'is_string');

        return $values === [] ? 'Not set' : implode(', ', array_map(fn (string $value): string => ucfirst($value), $values));
    }
}
