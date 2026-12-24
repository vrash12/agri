# Ask the map and field-visit priority layer

## Additional advice purposes and parcel comparison

November 25 follow-up, local and not deployed. In **Explain this parcel**, staff
can choose general crop-care checks, a field-visit checklist or an explanation of
satellite and rainfall signals. Changing the purpose does not request a provider;
staff must explicitly select the AI action. Responses identify their purpose.
The seven fixed categories and privacy boundary are unchanged. The new purposes
require the current crop year server-side. The default full-page crop-care
contract remains compatible.

`ParcelCropAdvice` selects an application-owned question and reviewed references
for each allowed purpose. It isolates cached results by purpose and includes the
purpose in its redacted audit metadata. Usage reservations, request coordination,
timeouts, strict structured output, citation validation and fallback guidance
continue to use the existing Assistant implementation. The signal explanation
uses reviewed satellite-index and weather guidance; it cannot see imagery or
infer a diagnosis, precise measurements or parcel-level rainfall.

**Compare saved evidence** reads two parcels for the same selected year/season.
The picker lists up to 100 other loaded parcels belonging to the selected farmer,
with an explicit message when additional parcels are omitted. The GET
`farm-plots.agronomy.comparison` requires both parcel view policies before any
briefing is composed, rejects equal IDs and different LGUs, returns at most two
presentation briefings with a 64 KiB limit, and uses private/no-store headers and
its own 30-per-minute throttle. Unknown and unauthorized comparison IDs return
the same unavailable response. It performs no provider call, record mutation,
farm ranking or route optimization. AI actions refer only to the primary parcel,
not to the combined comparison. Each source keeps its actual observation dates.

Harvest briefings now accept valid direct-parcel and season-only links. A saved
season pointer must match the parcel, its LGU and the harvest's year/season;
farmer ownership must also agree. Contradictory links are excluded, while source
records remain unchanged. Units remain separate and only the latest three valid
harvest records are displayed per parcel.

Release the changed PHP/routes, views and public assets together. There are no
new migrations, dependencies, provider settings or background jobs. Production
has not been changed.

Follow-up verification on November 25: 401 focused PHP tests / 4,953 assertions
passed, including purpose validation/cache separation, approved provider inputs,
same-LGU authorization, unavailable/oversized comparisons, harvest-link checks
and existing map/Assistant regressions. All 416 JavaScript tests passed. Changed
PHP files passed Pint and syntax checks; Blade compilation, route checks,
JavaScript syntax and `git diff --check` passed. The synthetic MariaDB run passed 15
scenarios / 100 checks; all fixture transactions were rolled back and no provider
was called. Browser checks used the actual dialog assets with synthetic replies:
task changes made no request, canceled replies stayed discarded, checklists used
numbered list elements, independent comparisons kept each parcel labeled, and
missing crop, historical year, restricted comparison and AI-limit states were
understandable. Escape restored focus; the narrow viewport at 358 CSS pixels had
no horizontal overflow. This was responsive emulation, not physical-device or
screen-reader acceptance, and generated content was mocked rather than assessed
through a live model.

## November 25 GIS assistance expansion — local, not deployed

The parcel list adds **Explain this parcel**, with the existing guidance page as
its ordinary-link fallback. The dialog reads a fresh local briefing only when
opened: saved crop/field evidence for the map's selected year and season, latest
independently dated satellite/rainfall evidence and recent harvest history. It
shows missing/older evidence, source status and a suggested next action. Staff can
open the full crop-guidance or satellite page to inspect its sources.

**Ask AI for suggested checks** is a separate explicit action. It calls the
existing `farm-plots.agronomy.advice` route, which rebuilds evidence server-side
and sends only its seven allowlisted categories through the existing reviewed
references, budget, cache and output validator. No farmer names, IDs, places,
coordinates, notes, raw records or typed map questions are sent to the provider.
Opening or switching parcels makes no paid request. GIS advice is unavailable
when AI is disabled, no crop is recorded or a noncurrent crop year is selected.
This does not alter the existing full-page advice endpoint's period contract.

The new GET `farm-plots.agronomy.briefing` reuses the parcel view policy before
relationships are read, validates year/season, allows 30 requests/minute and sends
`Cache-Control: private, no-store`. Its explicit presentation response excludes
raw models and categories and fails clearly over 32 KiB instead of dropping
evidence. The map client renders text and safe same-origin links, prevents
duplicate requests, and discards stale results after selection/period changes,
close or navigation. AI advice remains general guidance, not a crop diagnosis or
an instruction to change records.

Ask-map shortcuts stage editable questions; they do not submit automatically or
overwrite a nonempty draft. The reply identifies the interpreted period, crop and
recorded location. Priority explanations distinguish overlapping reasons, dated
evidence and missing evidence; no flags is not a clean bill of health. Separate
question/layer revisions prevent old responses from replacing newer filters.

The missing-harvest queries and visit-priority layer now require the harvest's
farmer and LGU to match the parcel's current owner. If both parcel and crop-season
links are saved, both must agree. Corrupt foreign, stale-owner or conflicting
links cannot hide a missing-harvest flag. The priority check uses an EXISTS query
returning only the already-authorized parcel IDs, not every matching harvest row.

Deploy the changed PHP/routes, map views and scripts with the new insight CSS/JS
together, and mirror assets to both Hostinger public directories. No migration,
new provider configuration, automatic provider refresh or production record
operation is required. This expansion has not been pushed or deployed.

Verification on November 25: 191 focused PHP tests / 3,126 assertions passed,
including actual farmer-workspace view renders, parcel authorization, briefing,
map questions, satellite and field-check regressions. All 407 JavaScript tests
passed. Pint, PHP/JavaScript syntax checks, Blade compilation, route listing and
`git diff --check` passed. A first integrated run found and fixed a Blade JSON
configuration parsing error before this passing run.

An isolated local MariaDB 10.4.32 check exercised 15 harvest-link scenarios / 98
checks against the migrated schema; both question results and priority flags
passed. All synthetic fixtures were rolled back, row counts restored and zero
provider requests made. No production database was used.

Browser checks used the actual dialog partial/CSS/JavaScript with synthetic
responses: loading/evidence, explicit mock advice as a numbered list, Escape and
focus restoration, historical-year unavailability, permission errors and AI rate
limits. The narrow layout was verified at an effective 398 CSS pixels with one
evidence column and no horizontal overflow. These are desktop-browser responsive
checks, not physical-phone or screen-reader acceptance. Live Google Maps and live
AI provider responses were not exercised in this verification.

## Previously deployed baseline

The earlier map tools were deployed in `43e9b9b` on November 25. See [verification and remaining limits](NOVEMBER24_RELEASE_2026_11_25.md). Local-only descriptions below are historical implementation checkpoints, not the deployment status of the expansion above.

Status: local, not deployed (November 25, 2026). No migration, dependency,
configuration value, account operation, provider call or data write is involved.

## What staff see

The Farmers parcel map has a new **Ask the map** panel below **Crops on the
map** (shortcut "4. Ask the map"). Staff type a short question; the answer is a
plain sentence with counts, and the map either applies the existing crop filter
or outlines matching parcels.

| Example question | Result |
| --- | --- |
| corn parcels with no harvest this wet season | Count of corn parcels with a saved wet-season record and no linked harvest; the crop view switches to corn/wet season and those parcels are outlined in yellow |
| rice parcels 2026 dry season | Count; the existing **Filter parcels by saved crop** control is set to rice / 2026 / dry |
| rice parcels in San Isidro 2026 dry season | As above, plus a yellow outline on the parcels whose farmer's farm location is San Isidro |
| parcels without a boundary | Count of saved parcel records without boundary geometry and of farmers with no parcel; link to the registry's unmapped list (nothing to highlight) |
| farmers without a parcel in San Isidro | Count of farmers in that farm location without a saved parcel; registry link |
| parcels needing a field visit | Turns on the field-visit priority layer for the period |

Also recognized: Filipino/regional words (palay, mais, gulay, prutas, tag-ulan,
tag-araw, walang), "this year", "last year", "parcels with no crop recorded",
"unmapped farmers", "overdue inspections". When a question gives no year or
season, the map's applied crop period is used and the answer names it.

**Field-visit priority** (toggle) outlines loaded parcels with at least one reason:

- *Planned visit overdue* — the latest field check for that parcel/year/season
  has an open follow-up whose next-visit date is today or earlier, recorded
  against the current owner, office and boundary;
- *Greenness/moisture fell* — saved NDVI or NDMI history (completed checks only)
  shows a fall of at least 0.05 between two comparable, current pictures;
- *No harvest recorded* — a saved crop season for the period with no harvest
  linked to the parcel or its crop season.

Orange (thicker) = visit first: an overdue visit or two or more reasons. Amber =
one reason. Reason chips with dates appear in the hover card and the selected
farmer's parcel list; the legend shows counts and states that this is a
visit-planning aid, not a diagnosis. **Show only highlighted** hides other loaded
parcels; **Clear highlight** removes it.

## Rules

- **Local and allowlisted.** `MapQuestionInterpreter` uses fixed vocabularies
  built from `ParcelCropSeason::CROPS` / `SEASONS` and
  `HarvestRecord::COMMODITY_LABELS`, plus bounded regular expressions over at
  most 200 characters. No model, provider or user-supplied pattern is used.
  Category words only: "mango" does not widen to all fruit.
- **Clarify, never widen.** Write/export verbs, area or quantity limits,
  rankings, comparisons, two years/seasons/crops, fish/livestock/poultry,
  diagnosis words (pests, drought, damage…), people/assistance filters,
  positive "harvested" questions, out-of-range years, period words on
  boundary/coverage questions and unrecognized questions return a
  clarification with the five examples and no counts. A place name is matched
  only against farm locations (and municipality names) inside the current map
  view; an unknown or foreign place clarifies.
- **Scope.** Every query applies `MunicipalityAccess::scope()` and then the
  municipality IDs resolved by `FarmerWorkspace` from the same
  region/province/municipality parameters as the parcel request. The request
  URLs carry those parameters; omitting them can only fall back to the
  account's own scope. Policies (`FarmPlot` `viewAny`) and the existing
  route-name allowlists deny Provincial Veterinary, GIS Evaluator and visitor
  accounts.
- **Bounded.** Highlights and priority flags are requested only for parcel IDs
  already loaded on the map, at most 200 per request, sequentially, with stale
  responses ignored. Responses contain counts, parcel IDs, reason keys and
  dates — no names, identifiers, addresses or geometry. Satellite history is a
  cache read through `ParcelSatelliteHistory::forPlot()`; nothing calls
  Copernicus or any other provider.
- **Read-only.** No records, audit rows or caches are written. The question POST
  skips the operational-write `synchronized` lock (like map usage) and keeps
  CSRF, authentication, idle, account-scope and role middleware.
- **Throttled.** Named limiters: `map-questions` 20/minute and
  `map-layer-batches` 60/minute per account (`RouteServiceProvider`).
- **Rendering.** Highlights change only the stroke colour/width of existing
  parcel polygons; no extra Maps 3D objects are created. The red selected-parcel
  boundary and crop fills/badges take precedence and are unchanged. Highlights
  follow the loaded parcel set (debounced reload) and are cleared/replaced by
  the next question or the Clear button. Saved geometry and colours are never
  modified.

## Query and payload bounds

- Question: one place-name lookup (distinct farm locations in scope, at most
  2,000) when a place is typed, plus 1–3 aggregate queries. The no-harvest answer
  adds one query per 500 farmers for the unlinked-harvest note.
- Match batch: one count plus one joined query for ≤200 IDs.
- Priority batch: parcels (with geometry kept server-side for the evidence
  fingerprint), latest field check per parcel (one `MAX(id)` subquery), crop
  seasons and harvests — four queries — plus one cache read per parcel.
- A 2,000-parcel map therefore makes at most 10 batch requests per layer.

## UX changes

- Ask panel with loading ("Checking…"), answer, clarification-with-examples,
  session/throttle/failure messages, retryable highlight errors and an empty
  state that explains when highlights become available.
- Phone (≤720px): in-map legend wraps inside the map, farmer search and its
  button stack full width, 44px touch targets in the toolbar, the map hint is
  hidden, the scope strip wraps; the ask form stacks at ≤520px. A synthetic
  375px render had no horizontal page scroll. The farmer panel keeps its
  existing stacked layout below the map.

## Files

- `app/Modules/Land/Application/MapQuestionInterpreter.php` (pure parser)
- `app/Modules/Land/Application/MapQuestionAnswers.php` (scoped counts, matches, place resolution)
- `app/Modules/Climate/Application/ParcelVisitPriority.php` (priority flags; Climate owns the satellite history, so no new cross-module import)
- `app/Http/Controllers/ParcelMapQuestionController.php`
- `routes/web.php` (`farm-plots.map-questions`, `farm-plots.map-matches`, `farm-plots.visit-priority`), `app/Providers/RouteServiceProvider.php`
- `public/js/parcel-map-assistant.js` (new, testable), `public/js/farmers-maps.js` (stroke/visibility/hover/list hooks)
- `resources/views/farmers/partials/map-ask.blade.php` (new), `resources/views/farmers/maps.blade.php`, `resources/views/farmers/partials/maps-scripts.blade.php`
- Tests: `tests/Feature/ParcelMapQuestionTest.php`, `tests/Unit/MapQuestionInterpreterTest.php`, `tests/JavaScript/parcel-map-assistant.test.cjs`, one added case and a `parcelHighlights: null` context global in `tests/JavaScript/farmers-map-rendering.test.cjs`

## Verification (local, synthetic data, in-memory SQLite)

- PHPUnit: new feature/unit suites plus ModularArchitecture, ParcelCropSeason,
  ParcelAgronomy, ParcelSatelliteHistory, ParcelSatellite and both
  FarmerWorkspace suites — 183 tests / 2,929 assertions passed.
- `node --test tests/JavaScript/*.test.cjs` — 381 passed.
- Pint (explicit paths, then `--test`), `php -l`, `git diff --check` on touched
  files, `php artisan view:cache` / `view:clear`, `php artisan route:list --path=farm-plots`.
- Not verified: signed-in Google Maps 3D rendering of the coloured strokes,
  MySQL `JSON_EXTRACT` path against real data, production query timings.

## Limitations

- Recognizers are finite; unusual phrasings clarify rather than guess.
- Location means the farmer's recorded farm location text (or a municipality
  name in view), not parcel geometry inside a barangay boundary.
- "No harvest" counts harvests only when linked to the parcel or its crop
  season; unlinked farmer-level harvests are reported as a note, not matched.
  It does not know whether the season has ended.
- Highlights cover only parcels loaded on the map (the parcel cap still applies);
  answer counts cover the whole current map view.
- The 0.05 NDVI/NDMI threshold is a planning heuristic, not an agronomic standard.

## Release

Deploy the PHP classes, controller, routes, provider, both views/partial and
both scripts together; mirror `public/js/parcel-map-assistant.js` and
`public/js/farmers-maps.js` to both public directories and rebuild Blade/route
caches. No migration or data operation.
