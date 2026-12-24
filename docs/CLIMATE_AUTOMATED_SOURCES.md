# Automated climate evidence

## December 24, 2026: recent rain moved from CHIRPS to Open-Meteo (local, not deployed)

ClimateSERV, the service that supplied CHIRPS, returned complete daily values for
September 2026 and none for October or November when checked on December 24. The
"Recent rain" card therefore had no usable reading in any municipality.

Two Open-Meteo datasets were compared with CHIRPS at one point near Ramos, over 25
overlapping 30-day periods from January to September 2026, each against 2023-2025:

| Dataset | Correlation of totals | Mean gap in % difference | Same 30%-less decision | Dry prompts missed | Extra prompts |
| --- | --- | --- | --- | --- | --- |
| ECMWF IFS (chosen) | 0.99 | 25 points | 20 of 25 | 0 | 5 |
| ERA5 | 0.95 | 40 points | 20 of 25 | 4 | 1 |

This is one location and overlapping periods, not a rain-gauge validation. In the
dry season, small totals make percentages swing widely, so a prompt still means
"check the field". The planning thresholds are unchanged.

The scheduled refresh now also allows for a run's own duration. Readings saved
seconds after a scheduled start used to look fresh at the next one, so rainfall
was refreshed every second day and the forecast every 12 hours.

Older CHIRPS rows stay in the table and are no longer read. The `CLIMATE_CHIRPS_*`
settings are unused; `CLIMATE_RECENT_RAIN_*` replaces them, with working defaults.

## October 19 monitoring and reliability follow-up

The selected municipality now opens with Automatic monitoring: dated rainfall
and temperature evidence, the number of usable sources, and simple field-check
prompts. Opening the dashboard reads saved summaries, without provider work.
Verified office assessments and their map remain separate. This feature does
not declare a Super El Niño, diagnose crop damage or invent affected parcels.

The transparent, configurable planning triggers are: a forecast high of at
least 35°C; less than 10 mm of rain forecast over seven days; or at least 30%
less recent rain than a complete three-year reference. These are prompts to
inspect irrigation, crop stage and actual farm conditions, not official drought
categories. One usable source can raise a prompt; missing evidence is shown.

Weather must have seven complete consecutive daily rainfall values, cover the
current Philippine date, and have been fetched within 12 hours. Heat prompts
also require seven valid daily temperatures. Recent rain must have 30 complete dated
days, a period ending within the past 21 days, and a fetch within 48 hours.
The deficit prompt requires every configured reference year (at least three)
and a positive baseline. A genuine zero rainfall value remains valid; missing,
negative, duplicate, future, incomplete or stale readings never become zero.

## What runs automatically

The Laravel scheduler registers the forecast every six hours and recent rain daily at
03:15 in application scheduler time. Hosting must invoke `artisan schedule:run`
every minute. Registration alone does not prove the host runs cron. The panel
shows each provider's last completed command run, retained seven days; this is
a run heartbeat, not proof of an installed cron job or successful data for each
area. Deployment receipts distinguish manual refreshes from scheduler proof.

Hostinger hPanel was configured on October 19 with exactly one every-minute
eAgriLGU scheduler job. Its output confirmed a successful Laravel invocation.
The configured UTC schedule means weather refreshes at 02:00, 08:00, 14:00 and
20:00 UTC+8; recent rain is checked at 11:15 UTC+8 daily. The other applications’ cron
entries were preserved. See the scheduler activation deployment receipt.

Unscoped runs cover active municipalities with farmers, an active nonvisitor
municipal office account, or an assessment, under an active province. A rotating
batch defaults to 100 areas with a 240-second runtime allowance. A shared
900-second lock prevents concurrent commands; the cursor advances only past
processed areas. Invalid providers, IDs and batch sizes fail closed.

```text
php artisan climate:refresh-sources --provider=open-meteo --municipality=12
php artisan climate:refresh-sources --provider=recent-rain --municipality=12 --force
```

Weather uses the existing reference-point forecast cache and preserves its
actual fetch timestamp, including stale fallback. Snapshot fingerprints bind
to the current boundary reference point; a changed point requires a refresh.

Recent rain uses the Open-Meteo Historical Weather API with one dataset, ECMWF
IFS (about 9 km), for the current period and every reference year. It sends only
the municipality reference point and dates. The window is 30 complete local days
ending two days ago, and may move back up to seven days to find complete data.
The comparison averages the same dates in the prior three years by default, not
a 30-year climate normal. It is a weather-model estimate for one grid cell, not
a rain gauge, a whole-municipality average or a parcel measurement.

Each area needs one request per year compared (four by default), sent one at a
time because the provider refuses bursts. Requests are bounded and retried twice.
An outage counts as a failure and keeps the last stored reading, which expires
after 48 hours. Incomplete days are stored as unavailable, never as zero rain.

Sentinel-2 remains on-demand by default. Existing opt-in
`CLIMATE_SENTINEL_AUTO_ENABLED` and daily/monthly provider budgets stay intact.
Its configured maximum parcels applies globally per command run, not per
municipality. Completed NDVI snapshots recheck current ownership and boundary;
NDMI, SAVI and EVI are not mixed into NDVI summaries. Opening this dashboard
never starts satellite processing.

## Data and release boundaries

Rows live in the existing `climate_risk_source_readings` table. They do not
create `climate_risk_assessments`, alter Normal/Watch/Alert/Critical, or add
reported-parcel links. Scoped reads select one latest row per source, exclude
moved/deleted parcels and compare current context. Stored metadata is bounded;
no raw provider payloads, farmer fields or coordinates are retained here.

Release command, module classes, configuration, controller, Blade/CSS and
reviewed guide passage together. Rebuild optimized autoloading and config,
route and view caches. No migration, new service, account operation or general
cache clear is required. Preserve quotas and private configuration. Verify
hosting cron separately and run a bounded initial municipality refresh.

## Primary sources

- [Open-Meteo forecast API](https://open-meteo.com/en/docs)
- [Open-Meteo Historical Weather API](https://open-meteo.com/en/docs/historical-weather-api) (CC BY 4.0; free for non-commercial use)
- [PAGASA ENSO advisories](https://www.pagasa.dost.gov.ph/climate/el-nino-la-nina/advisories)
