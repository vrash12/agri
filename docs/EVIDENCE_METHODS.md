# Methods & thresholds page

Status: **local, not deployed.** Owner decision, December 10, 2026: “One printable
page listing every rule, threshold and source behind crop suitability, satellite
checks and El Niño readiness, for experts to review. Adds a count of how often
satellite warnings were confirmed by later field checks. No database change.”

## Purpose

Bureau of Soils and Water Management (BSWM) reviewers and office staff can read,
print or save as PDF the exact rules the running system applies. The page is
read-only and makes no provider request.

- Route: `GET /methods-and-thresholds`, named `evidence-methods.show`, inside the
  authenticated office group (`auth`, `idle`, `account-scope`, `provincial-vet-scope`,
  `gis-evaluator-scope`, `visitor-scope`, `synchronized`) plus `throttle:30,1`.
- Links: the El Niño readiness header and the “How to use these checks” panel on
  the parcel crop-guidance page.
- Response is `private, no-store`. The print button uses `public/js/print-page.js`
  (`[data-print-page]` → `window.print()`); an `@media print` stylesheet hides
  navigation and controls and prints the generation date, crop profile version and
  account scope from the header.

## Where every value comes from

`App\Modules\Climate\Application\EvidenceMethods` assembles the page from live
configuration and the constants the checks use. The view contains no thresholds.

| Section | Source of values |
| --- | --- |
| Crop suitability | `config/agronomy.php` (profiles, `profile_version`, `freshness_days`, `minimum_climate_period_days`) and `ParcelSuitability::CROPS`, `GENTLE_SLOPE_PERCENT`, `MAXIMUM_CLIMATE_PERIOD_DAYS`, `STATUSES`, `LIMITS`, source URL constants |
| Satellite NDVI/NDMI | `SatelliteIndex::definition()`, `USABLE_SCENE_CLASSES`, `AUTOMATIC_SCENE_CLOUD_LIMIT`; `ParcelSatelliteHistory::KEEP_DAYS`, `MAX_PICTURES`; `agronomy.satellite_*_gap_days`; `ParcelStressMonitor::ACTIVE_STAGES`; `config/sentinel.php` budgets/cache; `climate.sources.sentinel2.*` |
| Rainfall / El Niño | `ClimateAutomaticMonitor::thresholds()` (`climate.monitoring.*`), `FORECAST_DAYS`, `RAINFALL_PERIOD_DAYS`, `RAINFALL_LATEST_END_DAYS`, `MINIMUM_BASELINE_YEARS`, `MAX_AGE_HOURS`; `ChirpsRainfallService::AREA_HALF_WIDTH_DEGREES`, `PUBLICATION_LAG_DAYS`, URLs; `climate.sources.*`; `ClimateRiskAssessment::LEVELS` |
| Field-visit priority | `ParcelVisitPriority::REASONS`, `DECLINE_THRESHOLD`, `BATCH` |
| Data sources / limits | The same constants plus FAO, Copernicus, CHIRPS/ClimateSERV, Open-Meteo and PAGASA links |

Constants extracted for this page (behavior unchanged; existing tests pass and the
Sentinel evalscripts are byte-identical): the ones listed above in `ParcelSuitability`,
`ClimateAutomaticMonitor`, `ParcelStressMonitor` (`STRESS_CONDITIONS`, `ACTIVE_STAGES`),
`ParcelSatelliteHistory`, `SatelliteIndex` and `ChirpsRainfallService`;
`RefreshClimateSources` now uses `SatelliteIndex::AUTOMATIC_SCENE_CLOUD_LIMIT`.
`SentinelImagery.php` and `SentinelParcel.php` were deliberately not edited: their
file hashes are part of the saved satellite-history cache key, so any edit would
discard every parcel’s saved history. Their grid/size limits are therefore not
listed with numbers.

## Satellite warning confirmation statistic

`SatelliteWarningConfirmations::summarize()` returns aggregate counts only.

- **Warning:** a saved NDVI or NDMI picture whose mean fell by at least
  `ParcelVisitPriority::DECLINE_THRESHOLD` (0.05) from the previous comparable
  picture — the nearest earlier picture of the same index and series at least
  `satellite_minimum_gap_days` earlier, provided it is no more than
  `satellite_maximum_gap_days` earlier. This is the visit-priority comparison applied
  to every saved picture (the live 14-day freshness requirement is not reapplied,
  and crop stage/planting date are not used). The warning date is the later picture’s
  date. Declines on one parcel within `CONFIRMATION_WINDOW_DAYS` (30) of a counted
  warning merge into it, so one visit is not counted twice. NDVI and NDMI declines
  on the same date are one warning.
- **Confirmed:** the first field check (`parcel_field_assessments`, by
  `observed_on`, then id) dated on the warning date or within 30 days after it,
  recorded for the parcel’s current farmer, municipality and boundary fingerprint,
  whose `evidence.field_condition` is `wilting`, `yellowing` or `waterlogged`.
- **Not confirmed:** that first check records `normal` (“No visible problem observed”).
- **No field check yet:** no such check with a recorded condition in the window.
  `unknown` (“Not checked”) checks are skipped.
- **Agreement share** = confirmed ÷ (confirmed + not confirmed), shown only when at
  least `MINIMUM_CHECKED_WARNINGS` (20) warnings have a field check; otherwise the page
  says “Too few to judge”.
- **Period:** saved history is kept for `ParcelSatelliteHistory::KEEP_DAYS` (90) days,
  so only pictures dated in the last 90 days can produce warnings.

Data and bounds: saved history is a cache read (`ParcelSatelliteHistory::forPlots`,
one `Cache::many` per 200-parcel batch); no provider is called. Up to `MAX_PARCELS`
(2,000) of the most recently added mapped parcels in scope are examined; the page
says when more exist. Because history is keyed by the boundary, `polygon_json` is
read server-side to locate it but is never returned or rendered. Field checks are
read only for parcels with warnings, scoped with `MunicipalityAccess`, capped at
5,000 per batch.

## Permissions

Allowed: office accounts that pass `viewAny` on `FarmPlot` or `ClimateRiskAssessment`
(municipal staff/head, provincial staff, super administrator, regional head, system
owner) with a usable scope. The statistic is scoped through `MunicipalityAccess` by
numeric municipality IDs. Provincial veterinary, GIS evaluator and visitor accounts
are redirected by their middleware (JSON: 403); guests are sent to sign-in.

## Release notes

No migration, dependency, environment or account change. Release together:
the two Climate services, `EvidenceMethodsController`, the route, the two views under
`resources/views/evidence_methods/`, the climate-risk and agronomy link edits, the
constant extractions listed above, `public/js/print-page.js` (mirror to both public
directories) and `tests/Feature/EvidenceMethodsTest.php`.

## Limitations

- The statistic measures agreement between saved pictures and later recorded field
  checks, not satellite accuracy. Who chooses to check which parcels biases it.
- Satellite history exists only where checks were run (or the optional automatic
  refresh is on) and is lost if the boundary, owner or processing code changes.
- Sentinel processing limits inside `SentinelImagery`/`SentinelParcel` are described
  qualitatively (see above).
- Not browser-checked by this change; not deployed.
