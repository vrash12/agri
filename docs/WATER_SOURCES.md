# Water sources and irrigation

Status: **deployed December 24, 2026.** Owner decision of December 10, 2026:

> Staff record irrigation facilities (water impounding, diversion dams, farm
> reservoirs, tube wells) with location, status and service area on the parcel
> map. Parcels show whether they're served. Same edit rights as machinery
> inventory; oversight roles view only.

Before this, water availability was only typed manually in parcel field checks
and El Niño readiness relied on rainfall alone. The registry makes recorded
irrigation access visible per parcel and is shaped for later BSWM small-scale
irrigation data (a GeoJSON `Feature` or bare Polygon/MultiPolygon is accepted).

## What it does

- **Water sources page** (`water-sources.index`, nav item "Water sources" right
  after "Machinery Inventory"): search by name/barangay/manager, filter by
  type, status and (for province/region/owner accounts) municipality; summary
  counts by status and type and the total mapped service area (ha); paginated
  register; CSV export (`water-sources.export`, formula-injection protected via
  `CsvExport`, audited as `exported` with row count and filters only).
- **Create/edit form**: name, type, status, barangay, latitude/longitude
  (required, inside the Philippines: lat 4–21.5, lng 116–127), managed by,
  year completed, information source, notes. A Google map (core Maps API, no
  Drawing library) sets the point by click/drag and has a "Draw service area"
  mode: one vertex per click, Undo, Clear, Finish, Cancel and Remove. The
  outline is stored as GeoJSON in a hidden field. Without JavaScript the point
  can still be typed; an existing service area is kept.
- **Parcel map layer**: a "Water sources" toggle in Map tools. Nothing loads
  until it is switched on. It requests `water-sources.map` with the same
  region/province/municipality workspace parameters as the parcel request,
  shows one marker per source (colour by type, muted when not serving, a flag
  for needs repair / not functional, dashed ring when planned) and the service
  areas as non-interactive polygons. Selecting a marker opens a card (name,
  type, status, barangay, municipality, service area ha); all text is set with
  `textContent`. Turning it off aborts/ignores pending responses.
- **Parcel irrigation access** (crop checks page,
  `farm_plots/partials/irrigation-access.blade.php`): "Within the service area
  of: …" with type and status (flagged when not functional/planned or needing
  repair), or "No recorded irrigation service area covers this parcel" with a
  note that records may be incomplete and, for users who can create, a link to
  record one.

## Types and statuses

Types: small water impounding project, small diversion dam, small farm
reservoir, shallow tube well, pump irrigation, communal irrigation system,
national irrigation system, other. Statuses: functional, needs repair, not
functional, planned. Not functional and planned sources are treated as "not
currently serving".

## Permissions

`WaterSourcePolicy` uses `AuthorizesMunicipalityRecords`, exactly like the
machinery inventory. Municipal Staff/Head write for their municipality;
Provincial Agriculture Staff write only after selecting an authorized
municipality (`MunicipalityAccess::resolveForWrite`); System Owner, Regional
Head and Super Administrator view only; veterinary, GIS evaluator and visitor
accounts are denied (route middleware redirects or answers 403). Updates and
deletes re-check ownership on the freshly locked row.

The parcel panel checks service areas from the parcel's municipality and the
other municipalities of the same province. Facilities in a municipality the
viewer cannot access are only counted ("a recorded facility in a neighbouring
LGU"); their names and details are never returned.

## Data model

Additive migration `2026_12_10_000200_create_water_sources_table.php`, table
`water_sources`: `municipality_id` (FK restrict), `name`, `type`, `status`,
`barangay`, `latitude`/`longitude` decimal(10,7), `service_area` JSON,
`service_area_ha`, service-area bounding box (`service_area_min/max_lat/lng`,
indexed with the municipality for prefiltering), `managed_by`,
`year_completed`, `information_source`, `notes`, `created_by`/`updated_by`
(FK users, null on delete), timestamps. Indexes: (municipality, type, status)
and the two bounding-box indexes. Like machinery, stale-write protection uses
`ConcurrentWrite` version hashes, so there is no version column.

Service areas are validated with `GeoGeometry::prepare($geometry, false)` (no
self-intersection, measurable rings, valid holes), capped at 500 vertices and
60 KB, must lie inside the Philippine extent, and their area is computed with
`GeoGeometry::areaHectares`. Manual drawing in the form is limited to 200
points.

Audit events `water_source_created`, `water_source_updated` and
`water_source_deleted` (module "Water sources") carry metadata only: source ID,
municipality, type, status, whether a service area exists, changed field
*names* on update and the previous municipality ID when moved. Names, notes and
other free text are never written to the audit trail.

## Hidden until migrated

`WaterSources::installed()` (`once(fn () => Schema::hasTable('water_sources'))`)
gates the nav item, the map toggle and the parcel panel; the
`EnsureWaterSourcesInstalled` middleware makes every water-source route answer
404. The code can therefore deploy before the migration.

## Bounds and performance

- Map endpoint: at most 500 sources per response (`total`/`truncated`
  reported), display-only simplification (coordinates rounded to ~0.1 m, at
  most 150 points per ring) and a 40,000-vertex response budget beyond which
  service areas are omitted and `areas_truncated` is set. Throttled with the
  existing `map-layer-batches` limiter. No requests on hover.
- Parcel panel: one SQL bounding-box prefilter (at most 200 candidates) and an
  exact `PointInPolygon::contains` check.

## Limitations

- A parcel is tested at one interior point (`GeoGeometry::labelPosition`,
  falling back to the centroid). A parcel crossing a service-area edge may be
  only partly served; the panel says so.
- Coverage reflects recorded data only; an empty result does not prove a
  parcel lacks irrigation.
- The simple editor draws one polygon. Redrawing a MultiPolygon replaces it
  with a single polygon.
- No BSWM/NIA import exists yet; El Niño readiness does not yet use this data.

## Release steps (after explicit owner authorization)

1. Verify a private database backup.
2. Push the reviewed commit to GitHub and `git pull --ff-only` on Hostinger
   (see [GITHUB_DEPLOYMENT.md](GITHUB_DEPLOYMENT.md)).
3. Apply only this migration by explicit path:
   `php artisan migrate --path=database/migrations/2026_12_10_000200_create_water_sources_table.php --force`
4. Mirror the new public files `public/js/water-source-form.js` and
   `public/js/water-sources-layer.js` (and the changed `public/js/farmers-maps.js`)
   to both public directories.
5. Refresh route, config and view caches.
6. Verify sign-ins, the nav item, municipality isolation, oversight read-only
   access and that existing records are preserved.

Files: `app/Models/WaterSource.php`, `app/Policies/WaterSourcePolicy.php`,
`app/Modules/Agriculture/Application/WaterSources.php`,
`app/Modules/Agriculture/Application/WaterAccessLookup.php`,
`app/Http/Controllers/WaterSourceController.php`,
`app/Http/Middleware/EnsureWaterSourcesInstalled.php`, `resources/views/water_sources/*`,
`resources/views/farmers/partials/water-sources-layer.blade.php`,
`resources/views/farm_plots/partials/irrigation-access.blade.php`, the two new
JavaScript files, and edits to `routes/web.php`,
`app/Providers/AuthServiceProvider.php`, `resources/views/layouts/app.blade.php`,
`resources/views/farmers/maps.blade.php` and `public/js/farmers-maps.js`.
Tests: `tests/Feature/WaterSourcesTest.php`,
`tests/JavaScript/water-sources-layer.test.cjs`.
