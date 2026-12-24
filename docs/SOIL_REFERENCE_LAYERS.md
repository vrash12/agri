# Soil and land-suitability map layers

**Status:** built locally on December 10, 2026. **Deployed December 24, 2026.**
**Owner decision (December 10, 2026):** upload soil or land-suitability maps
(GeoJSON/KML), show each parcel's mapped soil type and suitability class next to
staff field readings, be ready for BSWM (Bureau of Soils and Water Management)
data, and let the System Owner and Super Administrators upload them, like
municipal boundaries.

## What it does

- **Soil & suitability maps** (Administration menu) lists the uploaded maps per
  province, with an upload form and a detail page for each map.
- Each upload stores the map's polygons and their attributes. The file itself is
  not kept.
- Common attribute names are detected automatically and linked to eight reference
  fields: soil series/type, texture, pH, drainage, rice/corn/mungbean suitability
  and a general suitability class. Managers can correct that mapping later on the
  detail page. No re-upload is needed.
- **Crop checks & suitability** (`farm-plots.agronomy.show`) shows a panel titled
  "Mapped soil reference — not a field measurement" after "Compare crop options".
  For every active map of the parcel's own province (plot → farmer → municipality
  → `province_id`, up to 10 maps), it lists:
  - the map area that contains a point inside the parcel;
  - the map's name, kind, source agency/title/date and licence note;
  - the mapped values exactly as written in the source.
- Texture, pH and drainage are compared with the latest current field reading for
  the selected season only when both sides are clearly comparable:
  - **pH:** numeric on both sides; they match when within 0.5 pH units. Ranges
    such as "5.5–6.0" are only shown, not compared.
  - **Texture:** USDA class names and codes map to sandy/loamy/clayey. A series
    name ending in a texture class (for example "San Manuel silt loam") is also
    recognized. Clay loam, silty clay loam and sandy clay loam are not compared.
  - **Drainage:** well drained → good; moderately (well) drained → moderate;
    poorly or very poorly drained → poor. Other classes are not compared.
  - The result reads "Matches field reading" or "Differs from field reading —
    verify in the field".
- Panel states:
  - No active map in the province: the panel is not shown.
  - The parcel is outside every map: "No soil map covers this parcel yet."
  - The parcel has no usable boundary: a one-line notice.

## Supported formats and limits

| Item | Limit |
| --- | --- |
| Formats | `.geojson`/`.json` (FeatureCollection or Feature), `.kml`, `.kmz` (first `doc.kml`/`.kml` entry) |
| Coordinates | WGS 84 longitude/latitude (EPSG:4326). A GeoJSON `crs` other than CRS84/4326 is refused |
| File size | 20 MB (the KML inside a KMZ is also limited to 20 MB uncompressed) |
| Shapes | 5,000 per file; Polygon and MultiPolygon only (KML Polygon / MultiGeometry) |
| Area | every point inside lng 116–127, lat 4–21.5 |
| Detail | 1,000 points per shape. In total, the sum of squared point counts per shape may be at most 10,000,000 |
| Properties | scalar values only, 40 keys per shape (80 distinct keys per map), key ≤ 64 characters, value ≤ 200 characters, control characters removed |

- Points, lines, shapes outside the Philippines, overly detailed shapes and
  invalid shapes are skipped. The skips are counted and reported after upload.
  A file with no valid shape is refused.
- Each shape is validated with `GeoGeometry::prepare($geometry, false)`.
  Coordinates are rounded to 7 decimals (about 1 cm).
- That validation is quadratic. On the developer machine it took about 13 ms for
  100 points, 360 ms for 500 points and 1.4 s for 1,000 points. The total limit
  keeps one upload's validation to roughly 15 seconds there.
- Very detailed maps must be simplified (for example to a 5 m tolerance in QGIS)
  or split, for example by municipality. Each part becomes its own map.
- Owner decision (December 11, 2026): keep these limits. A real BSWM map that
  exceeds them is simplified or split before upload rather than raising the caps.
- XML is parsed without network access. KML containing `<!DOCTYPE`/`<!ENTITY` is
  refused, and so is KML in UTF-16 or another encoding that is not ASCII-compatible.
- Duplicates are detected with a SHA-256 checksum of the normalized features, so
  the same data as KML, KMZ or GeoJSON counts as one map.
  - An active map with the same checksum in the same province is refused.
  - Re-uploading is allowed after the earlier copy is deactivated.
  - A province can have at most 10 active maps.

## Mapping BSWM attributes

Detection ignores case and non-alphanumeric characters. Examples of recognized
names:

| Field | Recognized names (examples) |
| --- | --- |
| Soil series/type | `SOIL_SERIES`, `SERIES`, `SOIL_NAME`, `SOIL_TYPE`, `SOIL`, `MAP_UNIT`, `MUNAME` |
| Texture | `TEXTURE`, `SOIL_TEXTURE`, `TEXTURAL_CLASS` |
| pH | `PH`, `SOIL_PH`, `PH_H2O` |
| Drainage | `DRAINAGE`, `DRAINAGE_CLASS`, `DRAIN` |
| Rice / corn / mungbean | `SUIT_RICE`, `RICE`, `PALAY`; `SUIT_CORN`, `CORN`, `MAIZE`; `SUIT_MUNGBEAN`, `MUNGBEAN`, `MUNGGO` |
| General class | `SUITABILITY`, `SUIT_CLASS`, `LAND_SUITABILITY`, `LSC` |

- If BSWM uses other names, type them in **Property names (optional)** on the
  upload form, or choose them on the map's detail page. The detail page shows
  every detected key with up to three sample values.
- Mapping edits use the version token: a stale form is refused, and the manager
  reloads before saving again.
- Suitability classes (for example S1/S2/S3/N) are shown exactly as written. They
  are never re-scored.

## Permissions

| Account | Upload / map / activate / delete | Parcel panel |
| --- | --- | --- |
| System Owner | Any province | Wherever it can open parcel crop guidance |
| Super Administrator | Own assigned province only | Same |
| Other office roles | No | Yes, whenever `FarmPlotPolicy` already lets them open the parcel's agronomy page |
| Provincial Veterinary, GIS evaluator, visitor, inactive accounts | No | No (no access to the agronomy page) |

`SoilReferenceLayerPolicy` mirrors `MunicipalityBoundaryPolicy` and adds a
`createForProvince` check. Super Administrators cannot open, change or delete
another province's maps. Upload POSTs are throttled to 6 per minute.

## Data model

Migration: `2026_12_10_000100_create_soil_reference_layers.php`. It is additive
only.

**`soil_reference_layers`**
- `province_id` (restrict), `name`, `kind` (`soil_map` | `land_suitability`)
- `source_agency`, `source_title`, `source_date`, `license_note`
- `mapping` JSON (property name per field)
- `detected_properties` JSON (list of `{key, samples}`)
- `feature_count`, `skipped_count`, `checksum`, `is_active`
- `uploaded_by` (null on user delete), timestamps
- Indexes: (province, active) and (province, checksum)

**`soil_reference_features`**
- `soil_reference_layer_id` (cascade)
- `properties` JSON (sanitized strings)
- `geometry` longText GeoJSON
- `min/max_lat`, `min/max_lng` decimal(10,7), with a per-layer bounding-box index

**Code**
- `App\Modules\Land\Application\SoilReferenceImporter`: parsing and validation.
- `SoilReferenceLayers`: install check, mapping detection, store/mapping/activation/
  delete and audit.
- `SoilReferenceLookup`: parcel lookup and comparison.
- `SoilReferenceLayerController`, `StoreSoilReferenceLayerRequest`,
  `EnsureSoilReferencesInstalled`.
- Views: `soil_reference_layers/*` and `farm_plots/partials/soil-reference`.

**Lookup**
- The parcel point comes from `GeoGeometry::labelPosition`, or the centroid. A
  parcel over 500 points uses its vertex average.
- A SQL bounding-box prefilter runs on each active layer. At most 25 candidates
  per layer are then tested exactly with `PointInPolygon::contains`. The lowest matching
  feature id wins.
- Results are cached for 6 hours. The key holds the province, the parcel geometry
  hash and the active layers' id/checksum/creation time. Only feature IDs are
  cached; the mapping is read fresh.
- Lookup failures are reported, and the panel then shows an "unavailable" line
  (best effort).

**Audit** (module "Soil reference maps")
- Events: `soil_layer_uploaded`, `soil_layer_mapping_updated`,
  `soil_layer_activated`, `soil_layer_deactivated`, `soil_layer_deleted`.
- Metadata: only layer id, province, kind, feature/skipped counts and the number
  of mapped fields. Never file names, paths, property values or free text.

**Hidden until migrated**
- `SoilReferenceLayers::installed()` (`once(Schema::hasTable…)`) gates the routes
  (404), the navigation item and the parcel panel.
- The code can therefore deploy before the migration runs.

## Release steps (after explicit owner authorization)

1. Verify a private database backup.
2. Push the reviewed commit to GitHub and `git pull --ff-only` on Hostinger (see
   `docs/GITHUB_DEPLOYMENT.md`).
3. Apply only this migration, by explicit path:
   `php artisan migrate --path=database/migrations/2026_12_10_000100_create_soil_reference_layers.php --force`
4. Refresh the route, config and view caches (`php artisan optimize:clear`, then
   the documented cache commands).
5. Verify the following:
   - a System Owner and a Super Administrator see **Soil & suitability maps**;
   - other roles do not;
   - a synthetic sample upload succeeds and its parcel panel appears;
   - existing parcel pages are unchanged in provinces without maps.

No dependency, environment or account change is required. PHP `zip` is needed only
for KMZ.

## Limitations

- These are reference maps, not field measurements:
  - Map scale (often 1:50,000 or coarser) means one map area can include several
    soils.
  - A parcel is checked at one interior point only; area-weighted overlap is not
    computed.
  - Field readings and laboratory tests take precedence.
  - Nothing here is an official certification unless the source says so.
- Upload is synchronous. Very detailed provincial maps must be simplified or split
  (see limits). Decoding a 20 MB GeoJSON can use a few hundred MB of PHP memory.
  Confirm the Hostinger `memory_limit` and execution time before uploading
  near-limit files.
- Reprojection is not supported. Export in WGS 84.
- Suitability crop codes and classes are not interpreted or compared.
- Tested only with synthetic sample shapes; no real BSWM file has been loaded yet.
