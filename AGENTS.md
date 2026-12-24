# Agriculture Information System — Developer Guide

December 22 signatory signature (deployed December 24, 2026): owner decision that each LGU stores its card signatory's signature and cards place it on the back; this replaces "no signature image is stored" for the office line only (the cardholder still signs in ink). `municipality_profiles.signatory_signature_path` (additive migration `2026_12_22_000100_...`, by explicit path; feature hidden via `MunicipalityProfiles::signatureReady()` until applied) holds a generated private-disk path under `lgu-signatures/{municipality}/`. `LocalGovernment\Application\SignatureImage` re-encodes uploads with GD (white ground, trimmed, metadata dropped). `MunicipalityProfiles::save` removes the signature when the signatory's name changes or is cleared. `settings.lgu.signature` serves it with the profile `view` policy and inert-image headers; never expose it on public LGU pages or to farmer/veterinary/evaluator/visitor identities. `FarmerCardSignatory` adds `signature_url`; the card draws it in the same box in CSS (`.farmer-card-signature-image`) and canvas (`signatureImage()`), checked by `farmer-card-layout.test.cjs`. Audit metadata records only `signature_changed`/`signature_on_file`. See `docs/LGU_SIGNATORY_SIGNATURE.md`. The same day's logo follow-up draws `FarmerCardIssuer`'s `logo_url` on the card back as well (`.farmer-card-issuer-seal`, tile at 48,24 80×80; office text moved to x 144, width 434) in CSS and `renderBack()`.

December 15 farmer card redesign (deployed December 24, 2026): the card is rendered twice on one 1011 × 638 grid, in `public/css/farmer-id-card.css` (`calc(N * var(--u))`, page and print) and in `renderFront()`/`renderBack()` in `farmers/id-card.blade.php` (PNG). Move fields in both; `farmer-card-layout.test.cjs` checks the front. Screen and print both lay the card out at 1011 px and scale it (`.is-scaled` with `--card-scale` from `scaleCards()`; print inside a `contain: strict` article), so text is measured once and fits identically everywhere; never fit text against the on-screen card width. Keep text 15 px or larger and 30 px from the edges, signature lines at y=550, and the download's QR drawn on whole pixels by `drawQr()`. Keep the full field artwork without white information boxes, the cream QR quiet zone, the crisp-edge QR modules and the accent padding on clipped names. See [details](docs/FARMER_CARD_REDESIGN_2026_12_15.md).

December 15 UX refresh (deployed December 24, 2026): presentation only, and it already contains the December 7 design commit from `claude/release-2026-12-07` (do not apply that commit again). Menu groups live in `$navigationSections` in `layouts/app.blade.php`; unlisted routes fall back to Daily work. `public/js/page-comforts.js` provides opt-in phone filter collapsing (`form.module-filter[data-filter-collapse]` with a `module-field-search` field; all fields stay visible without JavaScript or when a filter is active), the compact assistant button and `details.module-header-menu` dismissal. Keep one primary header action visible and put less-used ones in that menu. `.sr-only` is now defined in the layout. No migration, permission or query changed. See [details](docs/UX_REFRESH_2026_12_15.md).

December 10 soil/water/methods follow-up (deployed December 24, 2026): `Land\Application\SoilReference{Importer,Layers,Lookup}` import province-owned soil/land-suitability layers (`soil_reference_layers`, `soil_reference_features`; System Owner any province, Super Administrator own province, mirroring boundary administration) and match a parcel by one interior point (`GeoGeometry::labelPosition` + `App\Support\PointInPolygon`; `GeoGeometry.php` is hashed into the saved satellite-history key, so never edit it for unrelated helpers) with bbox prefiltering; the panel is a labelled map reference and never changes the field-evidence suitability screen. `Agriculture\Application\WaterSources`/`WaterAccessLookup` own `water_sources` with machinery-identical permissions, `ConcurrentWrite`, body-free audits, a bounded `water-sources.map` layer and a parcel coverage panel that hides details of LGUs the viewer cannot access. `Climate\Application\EvidenceMethods`/`SatelliteWarningConfirmations` render `evidence-methods.show` from live config/class constants — never copy thresholds into views; satellite processing scripts are fingerprinted, so do not edit `SentinelImagery`/`SentinelParcel` casually. Migrations `2026_12_10_000100_create_soil_reference_layers.php` and `2026_12_10_000200_create_water_sources_table.php` apply by explicit path after a verified backup; `EnsureSoilReferencesInstalled`/`EnsureWaterSourcesInstalled` return 404 until then. Mirror `public/js/water-source-form.js`, `water-sources-layer.js`, `print-page.js` and the changed `farmers-maps.js`. See `docs/SOIL_REFERENCE_LAYERS.md`, `docs/WATER_SOURCES.md`, `docs/EVIDENCE_METHODS.md`.

December 7 farmer ↔ LGU messaging (deployed December 24, 2026): `App\Modules\Messaging\Application\FarmerMessaging` owns one conversation per farmer and municipality (`farmer_conversations`, `farmer_messages`) plus municipality announcements (`lgu_announcements`). Owner decision: only active Municipal Staff/Head whose numeric `municipality_id` matches may read or answer (`FarmerConversationPolicy`, `LguAnnouncementPolicy`); every other office role, including read-only oversight, is denied. Farmers reach only their own usable portal/mobile account's conversation and see the office name, never staff names. Notifications are in-app only. Keep bodies out of audit metadata, logs, caches and providers (audits record character counts only); render bodies as escaped text; keep read markers forward-only and bounded by delivered IDs; serialize sends with the conversation row lock. `EnsureFarmerMessagingInstalled` returns 404 and navigation hides until migration `2026_12_07_000100_create_farmer_messaging_tables.php` is applied by explicit path after a verified backup. Release the module, models, policies, controllers, routes/limiters, views, `public/js/message-thread.js`, `public/js/farmer-message-alerts.js`, `public/css/farmer-portal.css` and the mobile screens together. See [messaging](docs/FARMER_LGU_MESSAGING.md).

Expo navigation/design follow-up (local): the same React Native screens support Android, iOS and Expo web, using Home / My farm / raised Services / Records / Account tabs. The center action opens existing record shortcuts, not a QR scanner. Keep native safe-area spacing, keyboard focus, selected/expanded accessibility states (explicit ARIA for react-native-web), reduced-motion behavior and illustrative-image labels. Expo web uses a centered 480-pixel maximum app shell; production Blade interfaces are unchanged.

November 25 Expo farmer app (local, not deployed): `mobile/farmer-app` opens the farmer dashboard after sign-in, with own parcels/current-year crops, assistance, harvests and a basic profile. A fictional sample preview inserts no records. Central `/api/farmer-mobile` routes default off (`FARMER_MOBILE_ENABLED=false`). Dedicated bearer sessions reuse farmer credential/scope checks and policies, expire after eight hours/idle timeout and honor session-version revocation; never add `HasApiTokens` to the farmer model or allow these tokens into staff APIs. Native SecureStore holds only the token; private records stay in memory. Browser sign-in remains unchanged. No new migration, production setting, account or cloud build was applied. Keep app/API contracts and isolation tests synchronized; see [setup and verification](docs/FARMER_MOBILE_APP.md) and the mobile package's `AGENTS.md`.

November 25 GIS follow-up (local, not deployed): the parcel dialog adds explicit `field_visit` and `explain_signals` advice purposes alongside the backward-compatible `crop_care` default. Purposes are fixed server-owned questions; all use the same seven categorical values, reviewed references, shared usage limits and purpose-specific cache identity. New purposes require the current crop year. A separate local two-parcel comparison authorizes both records before evidence retrieval and permits only the same LGU; it never requests AI or ranks farms. The picker uses the selected farmer's loaded parcels, and advice always concerns the primary parcel only. Harvest briefings include valid season-only links and reject contradictory parcel/season/ownership links. Keep period changes, comparison selection and advice-purpose changes safe against stale responses. See [GIS follow-up](docs/GIS_MAP_ASSISTANT.md#additional-advice-purposes-and-parcel-comparison).

November 25 GIS assistance expansion (local, not deployed): **Explain this parcel** opens a map-side dialog with a fresh, authorized local briefing and an explicit optional AI-checks action. `farm-plots.agronomy.briefing` is a throttled GET with an allowlisted, private/no-store presentation response; it never fetches providers or serializes models, notes, geometry or provider categories. The AI action reuses the existing server-composed seven-category advice endpoint and budgets. Keep current/independently dated satellite, weather and harvest evidence distinct from the selected crop period; GIS AI advice is unavailable for noncurrent years. Parcel/farmer/period changes and close/navigation must invalidate pending evidence and advice. Ask-map shortcuts stage editable questions; question and layer revisions prevent stale requests from changing filters. Harvest-based map flags require exact current farmer, LGU and consistent parcel/season links. No migration/provider setting/data write is needed. See [GIS assistance](docs/GIS_MAP_ASSISTANT.md).

November 25 scoped Assistant expansion (local, not deployed): natural full-farmer questions use the existing signed chooser and reauthorize on every turn. `AssistantFarmerDetails` adds farm location/ecosystem, registry-reference presence (never identifier values), linked workbook statuses, bounded cooperative names, direct machinery assignments and saved field-check/follow-up summaries. Exact farmer, municipality and current parcel ownership must all agree, including for System Owners. `AssistantScopeRecords` expands the LGU overview to eleven source groups with active office setup, saved field checks and dated climate-report coverage. This remains bounded local reporting; no raw database, private record, note, file or chat is sent to a provider. Current relationships are explicitly distinct from annual activity; unknown/missing sources are unavailable, not fabricated zero. Chat evidence supports up to twelve sources. No migration/configuration/provider change is required; release all changed PHP, the shared chat view and JavaScript together. See [coverage and checks](docs/ASSISTANT_LGU_RECORDS.md#expanded-scoped-records--november-25-2026-local-not-deployed).

November 25 production release: runtime `43e9b9b` deploys the November 24 reports/import/map/parcel-advice features after PHP, JavaScript, synthetic MariaDB and browser checks. All 27 existing tables / 10,077 rows, settings and provider budgets were preserved; only the report archive table and its migration receipt were added. Live scoped renders/queries and public assets passed. Historical local-only notes below are superseded. See [release evidence](docs/NOVEMBER24_RELEASE_2026_11_25.md).

October 27 homepage showcase (deployed in `a095aaa`): the public homepage adds 28 original SVG feature previews across its seven existing workflows, a revised introduction and a native dialog image viewer with Previous/Next, Escape and focus return. All names, figures, maps and records in the previews are static fictional illustrations, never production screenshots or inserted operational rows. Preserve the zero-database/provider-request homepage contract, sample labels, direct-image fallback without JavaScript, existing native feature disclosures and role redirects. `scripts/build-homepage-previews.mjs` regenerates `public/images/showcase/` without application data. Release the two welcome views, showcase CSS/JS and all 28 assets together; no migration, configuration, provider or permission change is required. Eight focused PHP tests / 469 assertions and 24 related JavaScript tests passed; browser gallery, keyboard and responsive checks passed. The release preserves all 27 tables / 10,039 existing rows. See [the implementation addendum](docs/HOMEPAGE_FEATURE_CATALOG.md#october-27-sample-showcase).

October 27 domain cutover: `https://agri-lgu.online` is the primary production address, attached in Hostinger as a parked alias of the existing `agritarlac.online` installation. Only `APP_URL` changed in the private environment. Exact old-root/www GET/HEAD requests redirect to the new host with paths and query strings preserved; existing LGU hosts retain `LGU_WEBSITE_DOMAIN=agritarlac.online` and now send sign-in to the new central host. Keep the original application directory, cron path, database, app key, host-only sessions and isolated demo. Do not deploy a second operational database or rename the installation. All 27 tables / 10,039 rows and other private settings matched the verified backup. HTTPS routes, CSRF denial and actual Google satellite tile loading passed. See [the domain deployment receipt](docs/DOMAIN_CUTOVER_2026_10_27.md).

October 26 production update: runtime `6cdf65a` deploys the Assistant guidance refinement and colorful Registry insights described below. GitHub main and Hostinger were updated by fast-forward pull; all 27 tables / 10,030 rows, schemas, environment and provider counters were preserved. No migration or provider call ran. Live scoped renders, report/intent checks, public HTTPS and all three served assets passed. The demo remains pinned. This supersedes the local-only deployment labels on the following two development notes. See [the release receipt](docs/ASSISTANT_REGISTRY_RELEASE_2026_10_26.md).

October 25 Assistant guidance refinement (local; not deployed): ordinary harvest-improvement, yellow-crop and watering-frequency questions no longer fall into software-entry/report paths. Broad or multiple farm topics offer at most three application-owned guidance choices; `help_topics` are presentation hints only, never persisted references or provider text. Veterinary suggestions remain role-limited. Complete account-relative “our LGU” phrases retain current scope; named suffixes and unsupported irrigation-input report filters clarify instead of silently returning broader totals. The optional topic picker stages editable drafts, while reply labels distinguish agriculture/system help and generated/cached/reviewed delivery. The 1,043-test Assistant PHP suite and 62 chat JavaScript tests pass. Release all changed Assistant PHP, shared Blade and CSS/JS together; no migration, model, provider, configuration or record change. See [scope, testing and limitations](docs/ASSISTANT_AGRICULTURE_TYPING.md#october-25-guidance-refinement-local-not-deployed).

October 25 registry-insight redesign (local; not deployed): `farmers.partials.registry-insights` replaces the mixed figures table and delayed Chart.js canvases with server-rendered gender and ranked farm-location bars. Counts and shares remain readable without JavaScript; the total, scope and current filter labels establish the denominator. Five locations appear first, with a native disclosure for the remaining supplied top-ten entries and an explicit other/unrecorded remainder. Category colors and rank accents use fixed presentation-only keys; location colors follow rank, not location identity or status. Empty or unknown location labels are not ranked as real locations. The existing controller aggregates, filters, municipality scope and map scope are unchanged. Release the two Blade partials, Farmers index and `public/css/farmer-registry-insights.css` together; see [the UX record](docs/OPERATIONAL_UX_2026_10_25.md).

October 25 production release: runtime `cdbc85c` is deployed through GitHub main and Hostinger fast-forward pull, including the tested Assistant/RAG, dashboard, parcel/satellite, finder, workbook-section, LGU sign-in/footer and sharp-card-mark changes. All 27 tables / 10,028 rows, schemas, migration receipts, environment and provider counters were preserved against a verified private backup. No migration, account provisioning, provider call or general-cache clear ran; the fresh-installation source is for new environments. The isolated demo remains pinned. The local-only notes immediately below describe the earlier development checkpoints; see [the verified release receipt](docs/OPERATIONAL_RELEASE_2026_10_25.md) for current status and acceptance limits.

October 25 local refinement (not deployed): shared `FarmerIdentitySearch` handles bounded, literal full-name parts and canonical IDs after existing finder/picker scope; punctuation is escaped consistently on SQLite and MariaDB. Clearing or changing a map search immediately invalidates older responses. Satellite default/preset dates share the last complete UTC day, and browser Back retains readings and retry deadlines without issuing new requests. The Assistant's current-only workbook, cooperative, machinery and LGU setup reports reject explicit reporting years and year follow-ups instead of relabeling today's data as historical. Annual crop/assistance/harvest/Animal Health reports remain available. See [UX verification](docs/OPERATIONAL_UX_2026_10_25.md) and [Assistant limits](docs/ASSISTANT_LGU_RECORDS.md).

October 25 local operational UX follow-up (not deployed): the dashboard now exposes scoped mapping, annual assistance reach and current-year input-weight charts without opening reports or loading Chart.js. Each chart states its period and units; figures remain accessible. Saved parcels precede optional profile/assistance details, carry applied crop period/classification, and distinguish no selection, loading, failed retrieval and confirmed empty results. A failed load must never become “no parcels.” Satellite checks now have beginner guidance, purpose-first index choices, recent-date shortcuts and explicit result/retry states; changing filters clears old results and closing pending work leaves an honest retry state. No new provider request, permission, route, schema or operational data change is introduced. Ship the related views/assets together. See [operational UX verification](docs/OPERATIONAL_UX_2026_10_25.md).

October 24 local LGU Assistant follow-up (not deployed): `AssistantOperationalReports` extends local policy/scoped reads to retained workbook rows, separate Outside LGU/Delisted reports, cooperative memberships, machinery, seasonal crop counts and LGU profile setup. `AssistantRecordTopics` recognizes bounded exact report phrases; unsupported scope/status/age/exclusion/ranking/period filters clarify instead of broader totals. Current saved data and annual records stay distinct, units are never combined, and stale cross-LGU relationships are excluded. Record replies include application-owned source links, scope, period, query time and limitations. Private data never enters provider prompts/caches; help RAG has 44 curated passages / 41 topics and requires the primary retrieved source citation. Source disclosures, mobile controls, draft-safe starters and Stop checking improve the shared chat. No migration/provider/configuration/data change is needed for this follow-up. See [LGU retrieval and UX](docs/ASSISTANT_LGU_RECORDS.md) for coverage, exclusions, evidence and deployment dependencies.

October 24 local follow-up (not deployed): new empty installations are reproducible through the full migration chain and interactive `system:bootstrap-owner`, with legacy adoption guards and no automatic office/operational data. Transactional integration suites build isolated in-memory schema; MySQL-only backup checks remain engine-specific. `ReportDateSql` preserves native MySQL completed-year calculations while supporting SQLite tests, and farmer-picker literal searches use explicit SQL escaping. The Ramos reference checksum now matches the committed LF artifact, with the old CRLF hash reproduced and no geometry change. See [fresh installation](docs/FRESH_INSTALLATION.md) and [acceptance evidence](docs/ACCEPTANCE_2026_10_24.md). Registry/chat browser and keyboard checks passed on synthetic data; real devices, screen-reader audio and staff approval remain unverified.

October 21 farmer workbook sections (local source; not deployed): Farmers has
municipality-scoped **Outside LGU** and **Delisted** reference sections at
`farmers.registry-sources.index`. `FarmerRegistrySources` scopes retained source
rows before counts, search and pagination. Counts measure workbook rows, not
farmers; repeated parcel/commodity rows stay separate. Outside addresses never
transfer ownership. Delisted rows have no active-profile or ID actions, even
with a stale farmer link. Only same-municipality outside-LGU links are shown.
Existing office read permissions apply; veterinary, evaluator, visitor and
farmer-portal identities gain no access. No migration, re-import or data write
is required. The normal workbook importer is unchanged. See
[workbook reference sections](docs/FARMER_WORKBOOK_SECTIONS.md).

October 21 Assistant refinement (local source; not deployed): the Assistant remains limited to agriculture, related farm topics and permitted AgriLGU help/records. The proposed General questions mode was withdrawn and removed; arbitrary questions stay local and are declined. Improved prompts, first-question numbered steps and the gradual typing effect remain. See [agriculture scope and typing](docs/ASSISTANT_AGRICULTURE_TYPING.md).

October 21, 2026: an isolated staff demonstration is live at `https://demo.agritarlac.online`, using synthetic records and normal municipal-staff permissions. It has a separate database, credentials, application key, sessions and storage. Following explicit owner authorization, AI, satellite and Google Maps use the existing provider accounts. Demo limits are 20 AI requests/day (200/month) and 10 satellite requests/day (100/month); automatic satellite refresh remains disabled. Production visitor permissions are unchanged. See [the demo operations note](docs/STAFF_DEMO.md).

October 20 AgriLGU rename (deployed in runtime `e804e57`): visible application branding
now reads AgriLGU. The wordmark removes the e and uses the original A mark plus
Poppins Bold green griLGU; `agrilgu-wordmark-v2.svg` is 306 x 104 and its PNG is
1,224 x 416. The shared component, titles, navigation, public LGU pages, farmer
portal, identifier labels and Assistant copy use the new name. Existing farmer
IDs, QR destinations, routes, stored namespaces, private APP_NAME, provider
headers and original compact mark remain compatible. Both old/new names still
resolve in the Assistant. Cards retain their standalone front mark. The release
also preserves the LGU Settings/public-site design from `8d5b497`. See
[the verified deployment receipt](docs/AGRILGU_NAME_DEPLOYMENT_2026_10_20.md).

October 20 full-field farmer-card revision (deployed in runtime `ddcc8d8`): the landscape
extends to every edge on both sides without boxed information panels. Dark
forest-green text sits over a continuous warm wash in the shared background;
the QR keeps a small opaque cream scan area. Logo white margins blend into
the landscape using matching CSS/canvas multiply compositing; original uploaded
assets are retained unchanged. The larger QR panel is transparent. The front uses only the standalone agriculture mark on the left, retains
the issuing LGU seal on the right, labels the identifier Registry ID and adds
recorded declared area and mapped-parcel count below the photo. The back has no
system logo or wordmark; its header shows issuing-office details and available
contact channels, with return/lost-card/record-correction guidance above the ink
signature area. The existing record creation date is labeled Registered.
Screen/print and canvas use the same artwork version `20261020-open-field`.
No record, schema, permission, QR destination or parcel-address rule changes.

October 20 compact green wordmark follow-up is deployed in runtime `eeb9ed9`. The e uses agriculture green; the A mark and griLGU sit closer together. The shared v4 asset supplies site and farmer-card screen/print/canvas branding. All 27 tables / 9,987 rows and environment/provider settings were preserved. See [the deployment receipt](docs/GREEN_WORDMARK_DEPLOYMENT_2026_10_20.md).

October 20 Assistant update (deployed in runtime `80166f4`): reviewed general agriculture
questions now use ten canonical topics alongside existing system help, with
local unrelated-question refusal. Raw chat and records stay local. General
livestock-care guidance is available to veterinary roles without additional
operational access. Numbered replies use safe semantic lists, including legacy
inline sequences. Corpus: 42 passages / 39 topics, bounded at 48 entries with
unchanged byte/retrieval limits. See [agriculture help](docs/ASSISTANT_AGRICULTURE.md)
for source provenance, limitations, tests and deployment requirements.

The October 20, 2026 LGU settings, public websites and Poppins branding release is **deployed and verified** in runtime `fed7289e595b4539086f7efe3617905790d8167d` through GitHub and Hostinger fast-forward pull. All 25 existing tables / 9,978 rows and existing schemas, environment, session/cache namespaces and provider counters were preserved. Only the two named additive LGU migrations ran, creating two empty tables and two migration receipts; no office profiles, website publications, accounts or DNS were changed. Eleven public assets were mirrored and verified. Scoped settings/card renders, public routes and guest denial checks passed. The release passed 101 focused PHP tests / 2,025 assertions, an additional seven login tests / 77 assertions, 328 JavaScript tests, syntax, Blade/routes, Pint and diff checks. No general-cache clear ran. See [the dated deployment receipt](docs/EAGRILGU_LGU_DEPLOYMENT_2026_10_20.md), [LGU profiles](docs/LGU_PROFILE_SETTINGS.md), [LGU websites](docs/LGU_PUBLIC_WEBSITES.md) and [branding](docs/AGRIGOV_BRANDING.md).

The October 19 parcel agronomy workflow is deployed in runtime `fe05f03`
through GitHub main and a Hostinger fast-forward pull from `b1fb61f`. It adds
sourced, append-only field checks, rice/corn/mungbean reference comparisons and
inspection follow-ups. Climate owns the application services. Missing or
outdated evidence remains unavailable; municipality forecasts are never parcel
measurements or official drought levels.
Completed NDVI/NDMI/SAVI/EVI checks feed a bounded, context-isolated history;
opening guidance never calls a provider. Keep planting dates, stage, boundary,
ownership, settings and grid identities in comparison guards. Field notes stay
internal. Only the targeted additive `parcel_field_assessments` migration ran,
after a verified 24-table / 9,962-row backup; existing rows and schemas were
preserved apart from its migration receipt. Three public assets were mirrored
and autoload/configuration/route/view caches rebuilt. No general-cache clear ran;
provider configuration, schedules and limits are unchanged. Signed-in live checks
loaded all 1,245 Ramos parcels, verified existing land/crop charts and saved
rice/corn sections, and returned six usable observations per satellite index
with dated history charts. An explicitly authorized synthetic farmer/parcel
verified KML boundary import, actual 2D crop-line drawing/save/reopen, immediate
crop fill/icon/chart updates and two append-only field checks through a completed
follow-up. Those test records were privately backed up and removed; existing
audit history and non-target rows across 25 tables were preserved. Manual 3D
boundary corner drawing remains unverified because of a closed shadow root. See
[docs/PARCEL_AGRONOMY.md](docs/PARCEL_AGRONOMY.md), its primary-source companion,
and the dated acceptance/release receipts for interpretation limits and evidence.

The October 19 farmer parcel statistics follow-up is deployed in runtime
`f92132e` through GitHub main and Hostinger fast-forward pull. It adds selected-farmer land/crop
charts using existing authorized plots and seasonal metadata. Keep mapped
hectares separate from crop parcel counts; missing classification data is
unavailable, never an absent crop. Incomplete overview caches require a complete
farmer fetch. Failed requests must not become cached empty lists, and revision
guards prevent older selections from replacing current statistics. Crop saves
refresh charts before the modal closes; no-op updates preserve expanded tables.
Release the helper, map script, stylesheet and views together. No schema,
provider or data change, and no general-cache clear. See
[docs/FARMER_PARCEL_STATISTICS.md](docs/FARMER_PARCEL_STATISTICS.md).

The October 19 satellite/selection/climate follow-up is deployed in runtime
`504025d` through GitHub main and Hostinger fast-forward pull. Satellite search and results form one clear workflow; hidden
results cannot display a prior check after an index/date search changes. A
reusable red parcel outline with an outside halo marks selection only; stored
colors/geometry and crop overlays remain intact. Automatic monitoring uses
complete, current, context-matched weather/CHIRPS readings for transparent
inspection prompts, never official drought levels or affected-parcel links.
CHIRPS dataset 0 has no verified v3 label; preserve actual dates and require
complete reference periods. Source refreshes use occupied municipalities,
bounded work, pending job reuse and a command lock. Sentinel remains opt-in
with unchanged quotas. Release command/config/module/view/assets together,
rebuild autoload and config/route/view caches, and verify hosting cron separately.
No migration or general-cache clear. Ramos weather and CHIRPS were refreshed
with complete coverage. Hostinger hPanel now has exactly one eAgriLGU
`artisan schedule:run` entry every minute; its View Output confirmed a successful
Laravel invocation on October 19. Weather runs every six hours and CHIRPS at
03:15 UTC / 11:15 UTC+8 daily. Provider heartbeats still do not independently
prove cron execution. All 9,505 operational rows
and provider allowances were preserved; only two source snapshots were added.
Local December 24 follow-up, not deployed: CHIRPS is retired because its feed
returned nothing after September 30; recent rain now uses Open-Meteo's ECMWF
history (`RecentRainfallService`, `--provider=recent-rain`).
See docs/CLIMATE_AUTOMATED_SOURCES.md and docs/SATELLITE_INDICES.md. Synthetic
browser checks are not live Maps/Copernicus proof.

The October 19 Assistant-understanding follow-up is deployed on Hostinger in
runtime `2a9ab66`. `AssistantUtterance` applies finite, anchored
polite/vocative rules and a shared literal farmer-lookup parser. Natural
English/Filipino person questions stay local, reauthorize the account scope and
cannot fall through to broader reports when mixed with unsupported requests.
Explicit mutation requests remain read-only clarifications. Named-guide
descriptions use the catalog and preserve validated conversation references;
the selected appearance never grants access. Index help has distinct NDMI,
SAVI, EVI and comparison topics; El Niño Readiness has reviewed guidance and an
allowlisted page hint. The manifest has 32 passages / 29 canonical topics within
the existing evidence limits. No raw questions, transcripts or farmer records
are sent to OpenAI. Release all Assistant PHP, the new curated passage and shared
view together; rebuild optimized autoloading and config/route/view caches.
No dependency, migration, account, environment, provider-budget change or
general-cache clear is required. See [docs/OFFICE_ASSISTANT.md](docs/OFFICE_ASSISTANT.md).

The October 19 farm-guide presentation is deployed on Hostinger in runtime
`11d1a1f` through GitHub main and a fast-forward pull. The office
chat offers Ka Berto (default), Ka Kaloy, Aling Maya and Kiko through
`AssistantGuide`; all four are appearances of the same helper with identical
access. The optional allowlisted `guide` request field changes local identity
text only. Keep chat/draft/context on switching and the original guide on Retry;
never put messages or record references into browser storage. Only the cosmetic
ID uses `eagrilgu.assistant-guide.v1`, with storage failures handled in memory.
Retain truthful software/AI disclosure and role/office scope. Deploy all catalog,
request/controller, conversation/identity, agent/knowledge, shared view, CSS/JS
and eight transparent WebP assets together; rebuild optimized autoloading and
Blade without clearing the general cache. No migration, new service, dependency,
provider/account/environment change is required. See
[docs/OFFICE_ASSISTANT.md](docs/OFFICE_ASSISTANT.md).

The October 19 satellite-index expansion and simple explanations are deployed
on Hostinger in runtime `aeb8eb5` through GitHub main and a fast-forward pull.
The existing
parcel field check now selects NDVI, NDMI, SAVI or EVI through the Climate
Application `SatelliteIndex` allowlist. NDMI uses B08/B11 and an approximately
20 m grid; the other indices use approximately 10 m grids (SCL remains 20 m).
SAVI uses L = 0.5 and EVI uses harmonized reflectance. Index-specific scripts,
grid, ownership and credentials distinguish caches. Never accept request text
as an evalscript. Preserve raw finite SAVI/EVI values beyond the colour scale;
mask undefined/near-zero divisions, not as zero. Selecting an index cancels and
clears previous work without an automatic provider call; existing shared
throttles, processing budgets and automatic-source settings stay unchanged.
`ParcelVegetationSnapshot` remains NDVI-only. Release the Climate classes,
controller, shared satellite views, versioned JS/CSS and reviewed Assistant
guidance/aliases together with the refactor and efficiency work. No
migration, new provider, general-cache clear or account change is needed.
See [docs/SATELLITE_INDICES.md](docs/SATELLITE_INDICES.md).

The October 18 cost/efficiency follow-up is deployed in runtime `aeb8eb5`. Shared aggregate
metrics live in `App\Platform\Observability`, outside business modules and the
ten Support helpers. They never retain SQL/bindings, URLs, credentials, messages
or record/user IDs. Browser map counts are observations, not billable Google
loads. Release visibility startup/crop-map reuse with `reusable-google-map.js`.
Retained satellite views must reauthorize and compare fresh context before
showing old content. Sentinel v2 keys include boundary/grid, dates, settings,
script and ownership/credential identity: usable historical results retain
30 days, recent/empty readings 12 hours. Existing budgets and automatic-provider
settings stay unchanged. Release providers, middleware, routes, configs,
modules, views and map assets with the refactor. No migration, new
service or general-cache clear is needed. See
[docs/COST_EFFICIENCY.md](docs/COST_EFFICIENCY.md).

The October 16 modular-monolith refactor is deployed in runtime `aeb8eb5`.
Business services now live under `App\Modules\{Farmers,Land,Agriculture,
AnimalHealth,Climate,Assistant,Reporting}`. Use module Application APIs and the
explicit `ModuleMap::IMPORTS` allowlist. Reporting implements the Assistant's
`OfficeRecordReader` contract; Land implements `HarvestSectionGuard` for the
Agriculture `RecordHarvest` action. `ModuleServiceProvider` binds both ports.
Keep HTTP adapters, Eloquent model names and persisted identifiers stable.
`app/Support` is reserved for the ten shared platform helpers in ModuleMap.
Preserve `RegionOneSampleData::AUDIT_TYPE` as its historical Support class string
so existing import receipts remain idempotent. Release all namespace moves,
bindings, provider config, policies and views together; regenerate optimized
autoloading and configuration/route/view caches without a general cache clear.
No dependency, schema, account, provider or data change is required. See
[docs/MODULAR_MONOLITH.md](docs/MODULAR_MONOLITH.md) for module ownership, checks,
intentional shared persistence and deployment requirements. Historical Support
class references below refer to the corresponding module services now.

The October 19 release preserved all 24 production tables / 9,942 existing rows,
schemas, private environment/configuration, session/cache namespaces and
satellite allowance counters. Fifty-four Application services, both module
ports, two authorized satellite views, three scoped reports, restricted-role
denials and owner-only usage rendering passed read-only server checks. Six
public assets match source/served/HTTPS hashes; the application is online.
No migration, provider call, account operation or general-cache clear ran.
Signed-in browser drawing and live Copernicus imagery remain acceptance work;
server renders are not visual/provider acceptance. See the October 19 receipt
in [docs/GITHUB_DEPLOYMENT.md](docs/GITHUB_DEPLOYMENT.md).

The complete October 15 crop-display follow-up is deployed in runtime `1bc08da`.
Signed-in live verification loaded all 1,245 Ramos parcels and confirmed all
five saved crop sections plus the classification-only corn tint; the final
browser console had no errors. All 268 JavaScript tests and 99 focused PHP
tests / 819 assertions passed (existing test-environment warnings remain).
See `docs/GITHUB_DEPLOYMENT.md` for the release receipt and exact checks.

The October 15 whole-parcel crop tint follow-up supersedes the earlier all-white
classification-only treatment. White outlines remain universal. A known saved
crop with explicitly no drawn sections uses a 38% crop-color fill; unrecorded
parcels stay white. Sectioned, pending and review-required drawings never gain
a whole-parcel crop fill. This tint identifies the seasonal classification,
not measured planted hectares. Modal saves paint the edited parcel before
closing and seed the drawing layer's period to avoid a redundant first-save
request. Preserve stored import colors, geometry, permissions and provider
limits. Release both map/layer scripts, controls and reviewed guidance together.
No migration, data rewrite or general-cache clear is required.
Crop-line Maps 3D `outerWidth` is a ratio from 0 to 1; keep `.45`, not a pixel
width. The invalid value `12` stopped live open-line rendering. The renderer
test adapter now checks the real API constraint.
Near-closed visual lines with a tiny crossed return may omit either end point
for display only, capped at 1 metre and 1% of the line extent. Browser and PHP
enclosure validation must both recheck containment, simplicity and overlap.
Stored line coordinates and hectares never change. Release `crop-area-badges.js`
and `PlantedCropAreas` together; genuinely crossing/open marks remain lines.

The October 15 shared interface font is Inter 4.1. Use `--ui-font` from
`partials.design-tokens`, which loads the locally hosted variable fonts and
`public/css/typography.css` once. Preserve inherited control fonts, optical
sizing, tabular table numerals and system fallbacks. The official font license
is included under `public/fonts/inter`; no Google Fonts request is needed.
Monospace identifiers and the registry-card Arial screen/print/canvas contract
retain dedicated typesetting. Mirror the new font/CSS assets and changed
portal CSS/crop SVG script with the views; rebuild Blade without a general
cache clear. See `DESIGN_IMPLEMENTATION.md` for checks and provenance.

The October 15 crop-layer callback correction receives the layer's `change`
argument before reading `skipPlanted`. Without it, a ReferenceError stopped
initial crop metadata requests and the modal-save refresh, leaving white parcel
bases without saved crop colors/icons. Keep the real subscription integration
tests alongside the renderer tests: they cover initial map loading and painting
saved rice/corn sections before the modal closes. All 264 JavaScript tests pass.
This is a versioned script correction only; no stored geometry, records,
permissions, migrations or provider settings change.

The October 15, 2026 visible branding release identifies the application as **eAgriLGU**. Use the new `eagrilgu-wordmark-v1.svg` and `eagrilgu-mark-v1.png` assets through the shared brand component and branding head partial. Preserve `agri_gov_id`, `agriGovId`, `AGRI-F-######`, legacy CSS hooks, request headers, session/cache namespaces and private production environment values for compatibility. The release changes visible labels, titles, Assistant copy, farmer-card artwork and browser icons without changing records, accounts, provider budgets or migrations.

The October 14 El Niño readiness dashboard is deployed in runtime `166cdcb`
through GitHub main and Hostinger fast-forward pull. It adds scoped `/climate-risk` pages,
dated municipality/barangay office assessments, explicit reported-parcel links,
cached reference-point rainfall forecasts and summaries of completed NDVI
checks. Normal/Watch/Alert/Critical are office response priorities; unknown or
expired areas remain Not assessed. Barangay outlines use existing Ramos/Baguio
planning references. Oversight remains read-only; existing agriculture staff
can maintain assessments through policies, source/date validation, shared
locks, optimistic versions and audit-safe counts. Visitors/evaluators/vets and
farmer sessions are excluded. Apply only the new additive climate-registry
migration after a verified backup; mirror both new assets and rebuild
config/route/view caches without a general cache clear. No provider/account
changes or invented disaster records are required. The new two-table registry
starts empty; existing-row fingerprints, six role renders and the Ramos
rainfall provider passed verification. Browser Maps/NDVI visual acceptance
remains pending. See
[docs/EL_NINO_READINESS.md](docs/EL_NINO_READINESS.md) for data provenance,
bounded map behavior, expiry and deployment acceptance.

The October 15 automated climate-evidence follow-up adds the additive
`climate_risk_source_readings` table and the scheduled
`climate:refresh-sources` command. Open-Meteo forecast summaries refresh every
six hours and recent-rainfall/reference snapshots refresh daily (CHIRPS at
release; Open-Meteo history in the local December 24 follow-up). Sentinel-2 remains on-demand unless its explicitly capped opt-in
configuration is enabled. Source snapshots never create office risk levels or
affected-parcel links; staff confirmation remains required. Apply the new
migration only after a verified backup, rebuild caches and preserve existing
NDVI budgets. See [docs/CLIMATE_AUTOMATED_SOURCES.md](docs/CLIMATE_AUTOMATED_SOURCES.md).

The October 15 map performance release is deployed in runtime `fcfa8ca`.
Farmers camera updates coalesce close-range display work, skip redundant
distant refreshes when the rendered detail band is unchanged, and reuse grouped
crop badge markers while switching between compact and full labels. Crop-modal
saves return the already validated crop rows, batch layer notifications into a
single refresh and close on the next frame, so a new icon/line appears without
the old 450 ms wait or duplicate layer reads. Stored parcel geometry, crop
records, icons, colors and permissions are unchanged. The full JavaScript suite
and crop-season feature checks passed; no migration, account or provider
operation ran. See [docs/PLANTED_CROP_AREAS.md](docs/PLANTED_CROP_AREAS.md).

The October 14 whole-map crop/white-parcel/harvest-link release is deployed in
runtime `8861fda` through GitHub main and Hostinger fast-forward pull. The
targeted additive migration backfilled stable keys on existing crop sections
without changing their coordinates, colors or hectare values. Direct harvests
may explicitly reference one saved section of the same farmer, parcel, year,
season and compatible crop; release-projected harvests remain unlinked. The
new link columns and 3 section keys across 2 crop-season rows were verified.
No account/provider/budget change or general cache clear ran. Signed-in live
Maps and Copernicus acceptance remains pending; see the release receipt and
[docs/MAP_RELEASE_ACCEPTANCE_CHECKLIST.md](docs/MAP_RELEASE_ACCEPTANCE_CHECKLIST.md).

The subsequent zoom-aware crop-badge refinement is deployed in runtime `a73f5a7`.
Grouped parcel badges use a compact icon row while the map is distant; close
parcel view restores the larger crop badge. Stored crop data, marker anchors,
colors and map permissions are unchanged. The full JavaScript suite passed 252
tests; no migration, account or provider operation ran.

The October 14 white-parcel presentation is deployed. All saved parcel bases
across every Farmers map scope use white
outlines and pale white fills, including parcels with only a saved crop
classification. Saved crop icons and separate crop sections retain their crop
colors above that base. Crop filters, hover feedback, focus/hide controls and
edit visibility remain intact; stored colors, geometry, hectares and export
data are unchanged. This supersedes the earlier Ramos-only and
classification-recolor presentation. Release it with the pending whole-map
crop-drawing work: provider, route, `planted-area-layer.js`, `farmers-maps.js`,
`crop-area-badges.js`, `parcel-crop-layer.js`, `farmers/maps.blade.php`, crop
controls, reviewed Assistant passages and guidance together. The classifier
script supplies safe error copy; the Farmers view supplies the white parcel
legend and removes the Ramos gate. No migration, account/provider change,
budget reset or general cache clear is required. See
[docs/PLANTED_CROP_AREAS.md](docs/PLANTED_CROP_AREAS.md).

The October 13 whole-map crop-drawing follow-up is included in runtime `8861fda`.
Farmers discovers saved drawings from scoped metadata for loaded parcels, then
loads every matching parcel in sequential batches of at most 20 IDs. Crops are
visible without farmer selection; camera changes reuse accepted records and GPU
objects, with drawing/visibility work yielding between browser frames. Partial
failures preserve verified batches and explicit Retry resumes unfinished work;
no automatic retry runs. Period changes and deleted parcels discard stale data.
The named `planted-crop-layer` account limit remains 30/minute, independent of
ordinary map/satellite traffic. Custom 3D crop SVGs use a direct-child template.
The October 14 presentation keeps every saved parcel base white beneath crop
icons and sections, including classification-only parcels. Stored coordinates,
colors and hectares are unchanged. Release this with the combined bundle above.
No migration, account/provider change, budget reset or general cache clear is
required. See
[docs/PLANTED_CROP_AREAS.md](docs/PLANTED_CROP_AREAS.md).

The October 12 satellite request-limit correction is deployed in runtime `2d366ae`.
Satellite analysis/images use named `satellite-observations` (6/minute) and
`satellite-images` (12/minute) account buckets in `RouteServiceProvider`; numeric
throttles must not replace them because their account signature collides with
ordinary map traffic. HTTP 429 returns safe guidance and `Retry-After`; the
shared satellite script pauses the affected control with a bounded countdown,
prevents duplicate searches and never automatically retries paid work. Provider
daily/monthly budgets remain separate and unchanged. No general cache clear,
budget reset, migration, credential or account change is required. Release the
provider, routes, satellite script and focused tests together. See
[docs/SATELLITE_REQUEST_LIMITS.md](docs/SATELLITE_REQUEST_LIMITS.md).

Deployed release history: the general Ramos crop-color adjustment is deployed in runtime
`c1d83db` through GitHub main and Hostinger fast-forward pull. Saved crop
classifications color parcels automatically for the selected year/season;
unrecorded parcels remain white. This is a parcel classification display, not
an assertion of planted hectares. Stored import colors and coordinates remain
unchanged. The earlier shading, overlap and irregular-line work below is also
deployed; older local-status paragraphs describe its original implementation
stage. See [docs/GITHUB_DEPLOYMENT.md](docs/GITHUB_DEPLOYMENT.md).

The October 12 irregular-parcel crop-line follow-up is local and not deployed.
The crop editor now checks each connecting segment, not only its clicked points,
before accepting a mark. On concave parcels, staff are guided to add points
around a bend or follow the white boundary, preventing a later save error. The
server remains authoritative and returns the same actionable guidance. Whole-map
crop badges use visible terrain/label settings so saved Corn, Rice and other
known crop icons remain visible above parcel bases even before farmer
selection. Release the helper, editor, map and focused tests together; no crop,
parcel, account or schema data is rewritten.

The October 12 Ramos map presentation was an earlier implementation stage,
superseded locally by the October 14 white base across every Farmers map scope.
That stage used white for Ramos parcels without crop records and crop colors
for saved classifications. It preserved `FarmPlot.color`, geometry and exports.
The deployed crop-color release is recorded above; the new universal white
presentation remains local until explicitly released with the combined bundle.

The October 12 non-overlapping crop-section follow-up is local and not deployed.
New visual enclosures cannot finish or save across another crop section, and a
conflicting point edit restores the last accepted shape. Shared edges are
allowed. Existing conflicting records keep their data and icons but display
outlines without overlapping fills until corrected. `PlantedCropAreas` enforces
the same positive-area rule on valid line enclosures and legacy polygons in
either order, including aligned sliver overlaps. Two-point/open/crossing marks
retain line semantics and no hectares. Release backend validation, the shared
helper, editor, Farmers renderer, help partial and guidance together. No schema,
account or automatic record rewrite is introduced.

The October 12 crop-section shading follow-up is local and not deployed.
Simple visual crop lines with three or more corners receive a display-only
enclosure when the closing edge remains inside the canonical saved parcel.
Crossing, degenerate and two-point lines remain lines; hectares and stored
geometry are unchanged. The editor and Farmers map share `shadedRing` and use
38% crop-color fill with an interior icon. Selected 3D crop icons draw through
terrain and use REQUIRED collision behavior; overview icons retain collision
management. Horizontal/vertical 2D line icons use their longest screen extent.
Release the helper, editor, Farmers map, editor help partial and guidance
together. No migration, configuration, account or operational write is needed.
See [docs/PLANTED_CROP_AREAS.md](docs/PLANTED_CROP_AREAS.md).

The October 12 automatic overview crop-icon follow-up is deployed in runtime
`89ff3d1` through GitHub main and Hostinger fast-forward pull.
`ParcelCropLayer` reads scoped classifications for loaded parcel IDs when
`icons` is enabled even with recoloring off; requests remain capped at 200 IDs
per batch. Crop badges appear without farmer selection, use known saved crops
for the selected year/season, and group multiple crop symbols into one marker
per parcel. Fixed-row interior anchors are cached from canonical parcel rings
(up to 10,000 vertices), and camera refreshes reuse markers. Missing records have
no icon. Detail geometry still loads only for the selected farmer, with overview
symbols replaced by available detail icons. Visibility/edit/filter/reset and
deletion controls clean up badges. Collision handling reduces overlap; no live
crop inference, schema, account or provider setting changes are introduced.
Release the crop classifier, badge helper, Farmers map, crop-control partial and
reviewed guidance together with the pending freehand crop-mark work. See
[docs/PLANTED_CROP_AREAS.md](docs/PLANTED_CROP_AREAS.md).

The October 12, 2026 Assistant and farmer-workflow release is deployed on
Hostinger in runtime `d89aa10` through GitHub main and a fast-forward pull.
It includes bounded Assistant self/page/account awareness, local data-quality
review, guided follow-ups, the ChatGPT-style pending state, crop-editor error
handling, Ramos farmer-card artwork/signatory support and their documentation
and tests. No migration, account operation, environment change or operational
data write ran; changed public assets were mirrored and caches refreshed. The
release receipt is in [docs/GITHUB_DEPLOYMENT.md](docs/GITHUB_DEPLOYMENT.md).

The October 12 freehand crop-mark follow-up is deployed in runtime `89ff3d1`. New crop
marks use two or more ordered points as visual lines inside the saved parcel and
do not calculate hectares; existing enclosed polygon crop areas remain readable
and editable. The server validates line containment and point limits, and the
map/editor/layer assets must be released together after owner authorization.
See [docs/PLANTED_CROP_AREAS.md](docs/PLANTED_CROP_AREAS.md).

The October 12, 2026 Assistant awareness follow-up is local and not deployed.
Identity replies can explain that the Assistant is a software helper, answer
bounded self/system-awareness questions, identify the allowlisted page module
shared by the browser, and report the authenticated role and office scope.
These local replies do not query operational tables or call OpenAI. Page hints
are relevance context only: they never expose filters or unsaved fields, grant
authority or replace policy checks. Veterinary accounts retain Animal Health
boundaries. Do not claim consciousness, autonomous browsing or repository
reading. Release the identity, resolver, conversation changes, tests and
documentation together after owner authorization. See
[docs/OFFICE_ASSISTANT.md](docs/OFFICE_ASSISTANT.md).

The October 12, 2026 Assistant response-state follow-up is local and not
deployed. While an office request is in flight, the unified conversation keeps
the pending assistant bubble visible with an accessible “Thinking…” status and
subtle animated dots; the verified reply, safe error or cancellation replaces
that state. The indicator communicates progress only and never exposes model
reasoning, provider output or private records. Reduced-motion preferences turn
off the animation. No route, schema, dependency, configuration or account
change is required; release the JavaScript, stylesheet, shared partial and
tests together after owner authorization. See [docs/OFFICE_ASSISTANT.md](docs/OFFICE_ASSISTANT.md).

The October 12, 2026 data-quality review follow-up is local and not deployed.
The signed-in Assistant can answer “What needs attention in our registry?” with
current, municipality-scoped counts for missing FFRS references, missing farm
locations, farmers without saved parcels and saved plots without boundary
geometry. It returns links to the existing review filters and explains that
these are review queues, not fraud findings. The workflow is read-only, uses
server-side policies and `MunicipalityAccess`, sends no records to OpenAI and
does not accept a historical reporting year. No migration, dependency,
configuration or account change is required; release the support class,
resolver, records service, next-step prompts and tests together after owner
authorization. See [docs/OFFICE_ASSISTANT.md](docs/OFFICE_ASSISTANT.md).

The subsequent October 11 Assistant workflow follow-up is local and not deployed.
`AssistantNextSteps` supplies at most three application-owned prompts from reply
types/references, never generated text or private fields. Chips stage editable
messages for explicit Send, preserve unfinished drafts, capture their reply's
opaque context and retire on a newer reply. Editing releases the staged context;
New chat/session expiry clears it. Farmer choices remain independent. Optional
encrypted `pending_scope` permits only assistance/harvests with task `farmer`, a
positive selected reference, one year and no choices. Bare years still ask for
scope; scope-only replies without a pending task cannot infer a report. Selected
reads reauthorize ownership; whole-office reports clear farmer selection. Old
tokens/limits and provider disclosure remain unchanged. Release the new support
class, conversation/context/resolver, reviewed guidance and both assets together.
No migration/dependency/configuration/account change or general cache clear.
See [docs/OFFICE_ASSISTANT.md](docs/OFFICE_ASSISTANT.md).

The subsequent October 11 Assistant reliability follow-up is local and not
deployed. Help references retain optional `help_language` (`en`/`fil`) along with
topic/style; language switches regenerate canonical help, never translate private
replies. Old version-1 tokens still work. `AssistantReportRequest` recognizes
finite unsupported periods, crop/input, gender/mapping, animal/service,
status/quantity and protected-field requests before report queries or pending-year
references. It clarifies and resets context instead of returning broader totals;
literal farmer searches and feature instructions remain separate. This is not
exhaustive language understanding. Generic seeds/binhi aliases still select the
all-category assistance summary. ID/parcel/seasonal-crop definitions now resolve
to reviewed help. The chat honors bounded HTTP Retry-After delays with an editable
draft/countdown and restores composer focus if the initiating control loses it;
intentional focus movement wins. No migration, dependency, environment/account
change or wider provider disclosure. Release backend, reviewed passages, partial
and both Assistant assets together after owner authorization. Never clear the
general cache. See [docs/OFFICE_ASSISTANT.md](docs/OFFICE_ASSISTANT.md).

The subsequent October 11 context-aware Assistant follow-up deployed on Hostinger
in runtime `82a24c4` through GitHub main push and Hostinger fast-forward pull.
`AssistantIdentity` answers introductions, greetings, thanks, capabilities and
technology questions in English/Filipino locally, without provider inference,
allowance reservation or operational queries. The reviewed RAG manifest now has
31 passages and 24 canonical AgriLGU topics, covering the existing ten topics plus
dashboard, weather, cooperatives, machinery, backups, audit, geofences, system
overview, registry/data quality, AI/privacy and assistance management/coverage.
An explicit “this page” question may use the allowlisted page hint for relevance;
the existing assistance-page Excel/upload aliases also retain their reviewed
seed-import disambiguation. Message-led topics take precedence, and hints never
grant authority. Version-1 encrypted context remains bounded at 4 KiB,
expires after 15 minutes and binds to user/session/scope. Its optional
`help_topic`/`help_style` fields retain only an approved topic and one of `plain`,
`brief`, `steps`, `example`, `more`; old tokens remain valid but need a fresh help
turn before a topic follow-up. Each help follow-up generates from the canonical
topic and reviewed passages, never raw messages, the mixed thread or record text.
Greeting/thanks interludes preserve the prior validated report/help reference.
Satellite/NDVI and Assistance coverage pages have distinct safe page hints.
Veterinary users can receive local identity and AI/privacy explanations while
operational access stays Animal Health-only. The owner's scope is all documented
AgriLGU features, not unrelated general AI chat. No autonomous browsing,
filesystem/execution tools, repository scanning or private-document ingestion is
introduced. Answer-cache identity includes prompt style and corpus; never clear
the general cache. The identity/resolver/context/orchestration/provider/agent/
knowledge changes deployed together after 386 PHP tests / 2,493 assertions and
198 JavaScript tests passed, with Pint, syntax, Blade, routes and whitespace
checks. All 21 tables / 9,372 pre-existing rows, schemas, environment values,
application key, session/cache namespaces and NDVI counters were preserved.
No migration, dependency, environment setting or account change ran. Live checks
covered five identity replies, four help follow-ups, 15 page contexts, all 24
topics / five veterinary topics, seven role policies and one excluded account,
six local reports, two workspace renders and one existing card render. Canonical
dashboard generation used 784 input / 157 output tokens and one source; its
accepted cache hit used zero new provider tokens. These are smoke checks, not a
load or semantic-accuracy benchmark. See
[docs/OFFICE_ASSISTANT.md](docs/OFFICE_ASSISTANT.md) and
[docs/ASSISTANT_RAG.md](docs/ASSISTANT_RAG.md).

The October 11 RAG follow-up deployed on Hostinger in runtime `7d36fff`. General help now retrieves
role/topic-filtered reviewed passages from an explicit manifest in
`AssistantKnowledge`, with local BM25 ranking and bounded evidence. Canonical
questions still exclude raw chat and records from OpenAI. Strict structured
generation and `AssistantGroundedAnswer` validate source IDs; citations are a
grounding aid, not proof of factual entailment. Only accepted general help is
cached by role/topic/language/model/corpus/prompt for ten minutes, with a separate
generation lock and no new allowance on a hit. Rejected/failed generation uses
complete saved guidance; unavailable evidence uses no provider call. Reports
remain fresh local queries. Deploy all knowledge files, retrieval/grounding/
provider/resolver/orchestration and the updated chat script together; no schema
or account change. See [docs/ASSISTANT_RAG.md](docs/ASSISTANT_RAG.md).

The October 11, 2026 framework follow-up deployed on Hostinger in runtime 7d36fff: Laravel 12.69.3, Sanctum 4.3.3 and Laravel AI SDK 1.2.0 are installed with a PHP 8.3.0 Composer platform. The existing bootstrap, HTTP kernels, policies, guards and storage paths remain in use. Redis/Memcached/DynamoDB retain the Laravel 9 cache-key separator through per-store configuration; file-cache counters remain readable. Automatic login password rehashing stays off to preserve explicit account updates. OpenAI credentials remain in an ignored private environment, response storage defaults off, and tests force an empty API key. See `docs/LARAVEL_12_AI_UPGRADE.md` for verification, legacy-test limits and deployment requirements.

The October 11 deployed Office Assistant is now one conversation inside normal signed-in office pages. It has no help/report mode or year controls. `POST /assistant/message` uses authentication, idle/account scope, CSRF, policy and a five-per-minute throttle. `AssistantConversation` resolves supported tasks and bounded encrypted follow-up references locally; policies and `MunicipalityAccess` govern farmer/report reads. `OfficeAssistant::answerTopic` sends only canonical application-owned help plus reviewed retrieved passages/role/module/language to OpenAI, never raw questions, record data or the visible thread. Visitors, evaluators and farmer sessions are denied; veterinary accounts remain Animal Health-only. Reports are read-only and exclude contacts, birth/eligibility details, credentials, notes and coordinates. Context expires after 15 minutes and binds to user/session/scope; every record is independently reauthorized. `SynchronizeAssistantRequests` isolates chat from normal write locks; `StartApplicationSession` commits activity before slow work and suppresses late session/CSRF-cookie saves only for acquired chat requests. Other writes and sessions retain normal behavior. Chat stays in browser memory; audit stores safe counts/topic/year/latency/tokens only. Atomic UTC provider limits fail closed and are not billing. Never clear the general cache. Deploy all backend/session/route/static-help/layout and both public assets together after the dependency upgrade; no migration or account operation is required. This deployed feature passed live role, report, provider and preservation checks. See `docs/OFFICE_ASSISTANT.md`.

The October 10, 2026 release installed runtime `c322a5e` through GitHub main and Hostinger fast-forward pull. It deploys AgriLGU corn branding, the in-page crop editor, saved crop icons and scoped provider usage. All 21 tables / 9,359 existing rows were preserved without migrations or account changes. The private application name now reads AgriLGU while session, cache and Redis namespaces and NDVI budget counters remain unchanged. Never clear the general cache for this release. That deployed runtime has no crop-to-harvest linkage; the additive local follow-up now supports an explicitly keyed direct-harvest attribution and remains unpushed and undeployed. See `docs/GITHUB_DEPLOYMENT.md` and `docs/PLANTED_CROP_AREAS.md`.

The October 12 crop-modal null-status correction is local and not deployed. The
scoped planted-area editor now falls back to form-level save controls when the
modal mounts its editor inside a nested container; this prevents the modal
from failing on `textContent` for a missing local status node. Deploy the
versioned editor script and regression test with the existing modal assets; no
schema, account or record change is required. See
`docs/PLANTED_CROP_AREAS.md`.

The October 20 farmer-ID revision deployed and passed live server checks in runtime `fed7289`. Shared 1011 × 638 field artwork now shows a visible rice-field landscape, readable panels and an opaque white QR area. The front uses one eAgriLGU wordmark, a bounded centered title and the issuing logo; the back uses one wordmark, office details, classifications, parcel addresses, QR and ink-signature lines. `public/css/farmer-id-card.css`, `farmer-card-background.svg`, `farmer-card-front-art.svg` and `farmer-card-back-art.svg` are shared by screen/print/canvas and use versioned artwork URLs. Physical cards remain 85.6 × 54 mm. Missing artwork and oversized canvas text stop incomplete export.

`App\Modules\Farmers\Application\FarmerCardEmblem` retains the supplied municipal seal only for active Ramos under active Tarlac. A saved LGU logo takes precedence; other unconfigured offices use the DA logo. The Republic emblem and Republic heading are removed from cards. Agency seals remain distinct from application branding. No farmer, identifier, QR destination, role scope, parcel-address or map geometry behavior changes.

Every card back prints a cardholder signature line over the farmer's printed name. The saved LGU profile supplies optional printed office signatory name/title; saved blank pairs omit that line. `App\Modules\Farmers\Application\FarmerCardSignatory` falls back to `config/farmer_card.php` only for offices without profiles, matching municipality and active supervising province (Ramos, Tarlac: Engr. Dennish C. Pascua, Head Agriculturist). In the deployed version cards are signed in ink and no signature image is stored; the local December 22 follow-up adds an optional stored signatory signature (`docs/LGU_SIGNATORY_SIGNATURE.md`). Preserve the disclaimer that the card is not a national government ID, complete same-municipality parcel-address safeguards and shared screen/print/PNG artwork. See [docs/AGRIGOV_FARMER_IDS.md](docs/AGRIGOV_FARMER_IDS.md).

The September 23, 2026 Bicol planning-reference release deployed 114 geofences through `BicolBoundarySeeder` at runtime commit `aabace9`: Albay 18, Camarines Norte 12, Camarines Sur 36 including Iriga City, Catanduanes 11, Masbate 21, separate Naga City 1, and Sorsogon 15. `region-access:configure --owner=<id> --region=region5` explicitly links the seven scopes and never creates accounts. All references use the pinned geoBoundaries ADM3 revision 9469f09 with independent OCHA COD-AB v03 identity and polygon-area checks. Naga City remains outside Camarines Sur provincial choices. See `docs/BICOL_BOUNDARY_SOURCES.md`; credentials remain outside the repository.

This file applies to the entire repository. It is both a functional map of the system and a set of implementation rules for developers and coding agents. Update it whenever a role, route, model, workflow, integration, or deployment requirement changes.

`SYSTEM_FEATURES.md` is the companion user-facing feature catalog. Keep it synchronized with this guide whenever a feature, permission, integration, or operational limitation changes.

The September 23 MIMAROPA release deployed runtime commit `33a150c` through GitHub and Hostinger git pull, activating all 73 references and regional membership with every existing row/account preserved. The explicit `MimaropaBoundarySeeder` supplies 73 planning references: Marinduque 6, Occidental Mindoro 11, Oriental Mindoro 15 including Calapan, Palawan 23, separate Puerto Princesa City 1, and Romblon 17. It is atomic, idempotent and excluded from automatic seeding. `region-access:configure --owner=<id> --region=mimaropa` explicitly groups these six scopes without issuing accounts or changing the default configuration set. Existing ownership and operational records are preserved. `GeoGeometry` accepts isolated MultiPolygon point contacts while still rejecting shared lines and overlapping interiors; Gloria requires this valid topology. Kalayaan uses full pinned geometry and Cagayancillo uses a documented topology-preserving reduction retaining all 36 parts. See [docs/MIMAROPA_BOUNDARY_SOURCES.md](docs/MIMAROPA_BOUNDARY_SOURCES.md) for provenance, validation, limitations and deployment status.

The September 23, 2026 Hostinger release installed runtime commit `88d3bdc` through GitHub main and `git pull --ff-only`. It simplifies Farmers to Region → Municipality and replaces homepage collage controls with side arrows. The existing CALABARZON Regional Head was retained, the Cavite/Batangas/Laguna Super Admins were activated, and one Provincial Agriculture Staff account was created per selected province. All seven live sign-ins and their municipality choices passed verification. See `docs/GITHUB_DEPLOYMENT.md` and `docs/CALABARZON_BOUNDARY_SOURCES.md`; credentials remain outside the repository.

Production release status: the September 20, 2026 Hostinger release installed commit `54cc9e4`, including the welcome collages, dashboard enhancements, assistance coverage, Ramos barangay references, Region II and Negros Island references. The separately verified Mountain Province import added ten municipality references later that day. See `docs/FULL_DEPLOYMENT_2026_09_20.md` for checks, data preservation and remaining limitations; earlier local-only verification notes describe their original implementation stage.

The authorized September 21 scoped Hostinger release installed compact dashboard reports, the remaining 53 CAR geofences (77 total), and the office sign-in confidentiality/testing notice. All existing rows and account assignments were preserved, with verified private backups. See `docs/CAR_DASHBOARD_DEPLOYMENT_2026_09_21.md`. Pending primary farmer-ID changes were not included in this release.

Read [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) before creating or revising user interfaces. It defines the shared management-system theme, typography, forms, tables, actions, responsive behavior, and accessibility targets. Adopt it within the requested scope; its target styles do not imply that every existing screen has already been migrated.

Use [GREEN_YELLOW_THEME.md](GREEN_YELLOW_THEME.md) for the current color treatment: green primary actions, restrained yellow accents, white work surfaces, and separate status colors. Consume the shared tokens; preserve stored parcel colors and readable focus on both light and dark surfaces.

The current interface implementation and outstanding verification are recorded in [DESIGN_IMPLEMENTATION.md](DESIGN_IMPLEMENTATION.md). Reuse `partials.design-tokens`, `partials.operations-ui-styles`, and the layout's `partials.form-feedback`. Optional native disclosures must retain their controls inside the form and reveal validation errors. Operational report pages register `renderOperationalCharts` on their report disclosure before including `partials.operational-report-loader`; figures must remain available if the library fails.

The September 24, 2026 release installed runtime `bd75ced` through GitHub and Hostinger fast-forward pull. It includes the direct Farmers overview with optional location filters, shared office/farmer sign-in choices, and the primary AgriGOV farmer-ID display. No migration or account provisioning ran. The portal harvest/records and map follow-up was subsequently deployed in runtime `c07e78f`; see `docs/FARMER_PORTAL.md` and `docs/GITHUB_DEPLOYMENT.md`.

The Farmer portal map enhancement was deployed through GitHub and Hostinger fast-forward pull in runtime `c07e78f` on September 24. **My farm** opens with a single private map containing all owned parcel boundaries, fits the valid boundaries into view, and provides a compact parcel selector with recorded area and selected-year crop details. Collection geometry is returned through the authenticated, municipality-scoped cursor endpoint in bounded pages; invalid or oversized records remain listed with an office-review message. Existing one-parcel routes remain compatible, and the records disclosure opens when map loading fails. All 21 database tables and the environment were preserved; 60 page renders and 36 sample boundaries passed live server checks. See `docs/FARMER_PORTAL.md`; credentials remain outside the repository.

On September 24, an explicitly authorized data-only operation assigned unique `01-00-00-000-######` demonstration RSBSA aliases to the 12 existing synthetic Region I farmers. These dummy values are not official registrations. Account/password data and all other operational records were preserved; required audit receipt `6131` records the change. Original import receipt `6073` is immutable, so `demo:region1` intentionally rejects this now-edited cohort rather than overwriting it. See `docs/REGION_I_SAMPLE_DATA.md` for backup and verification evidence. No runtime code or schema changed.

## LGU profiles and ID issuer settings

`Settings → LGU profiles, websites & IDs` lists active municipalities/cities within the user's existing scope, including unconfigured offices. `MunicipalityProfile` has a unique municipality foreign key and stores approved public office name, HTTP(S) website, email, phone, address, description, paired optional office coordinates, private logo path and paired printed signatory name/title. System Owners, scoped provincial Super Administrators and municipal heads may maintain these settings. Regional Heads, provincial agriculture staff and municipal staff have scoped read access. Veterinary, GIS evaluator, visitor and farmer-portal identities have no access; administrative settings do not grant operational writes.

`MunicipalityProfilePolicy`, `MunicipalityAccess`, parent municipality locks and `ConcurrentWrite` enforce ownership and stale-edit rejection, including simultaneous first creation. `App\Modules\LocalGovernment\Application\MunicipalityProfiles` stages files before the transaction, removes failed/replaced uploads and explicitly audits safe fields under **LGU settings**, excluding stored paths. Do not register these models with the generic audit observer: the services already record allowlisted values. Logos are local PNG/JPEG/WebP uploads, at most 2 MB and 64–2,400 pixels per side, delivered through an authorized same-origin endpoint with inspected MIME and restrictive CSP. Never accept SVG or remote logo URLs.

`App\Modules\Farmers\Application\FarmerCardIssuer` supplies office details and logo consistently to screen/print/canvas using the farmer's numeric municipality relationship. `FarmerCardSignatory` prefers the saved paired signatory; an explicitly blank pair omits the office signature. The configuration remains a fallback for offices without a profile. Unconfigured active Ramos, Tarlac keeps its supplied municipal seal and municipal heading; other unconfigured offices use the DA logo and provincial heading. The Republic emblem/heading is removed. Existing printed/downloaded cards retain their earlier details. Full office details remain on the print sheet; missing artwork or oversized canvas text refuses incomplete export. Without the profile table, existing cards retain their fallback issuer and settings explain that the migration is pending. See [docs/LGU_PROFILE_SETTINGS.md](docs/LGU_PROFILE_SETTINGS.md).

## LGU public websites

October 21 LGU office sign-in follow-up (local; not deployed): a published LGU's GET/HEAD `/login` redirects to its branded central `/lgus/{slug}/login`; tenant credential POSTs, APIs and private modules remain blocked. Only the matching numeric municipality's head/staff accounts may authenticate through that entry; other roles keep central sign-in. `PublishedLguWebsite` shares public eligibility checks. `AuthController` applies trusted route scope before issuing a session, retains CSRF/notice/lockouts and redirects success to the central dashboard. Host-only sessions and permissions remain unchanged; no migration or new account runs. Deploy backend/routes/views and mirrored `login-layout.css` together. See [LGU office sign-in](docs/LGU_OFFICE_SIGN_IN.md).

October 21 hosting activation: `LGU_WEBSITE_DOMAIN=agritarlac.online` is enabled after Hostinger created and issued HTTPS for `ramos-mao` and the existing published `mayantoc-tarlac-8` page. Both use the restricted shared `public_html/lgu-public` entry point; the separate demo root is preserved. Ramos remains unpublished and returns 404 until approved content is saved and published. Provision and verify each future hostname before publishing. The reproducible entry point and live acceptance are in [docs/LGU_SUBDOMAIN_HOSTING_2026_10_21.md](docs/LGU_SUBDOMAIN_HOSTING_2026_10_21.md).

Each active municipality/city may have one public `municipality_websites` record linked to its LGU profile. Settings controls a fixed lowercase slug, publication state, welcome content, services, announcements, office hours and a private cover upload. Published pages appear in `/lgus` and `/lgus/{slug}`. The selected tenant domain is `agritarlac.online`; `LGU_WEBSITE_DOMAIN=agritarlac.online` serves the same approved page from `https://{slug}.agritarlac.online/` only after the matching provider hostname, DNS, HTTPS and virtual-host setup. No website is created or published automatically.

Publishing requires an active municipality/province and a saved profile. The same authorized managers edit; permitted read-only office users preview. Text is escaped, links require HTTP(S), and uploaded media has MIME/type/size/dimension limits. `App\Modules\LocalGovernment\Application` owns `MunicipalityWebsites`, `LguWebsiteAddress` and `LguWebsiteMedia`; `ModuleMap` declares the LocalGovernment module. Parent locks, optimistic versions and explicit safe audit events apply. Public pages show approved office content only, with no farmer, parcel, account or dashboard records. Tenant hosts accept GET/HEAD public pages/media only; authentication/APIs remain central. Hostinger shared hosting requires each requested LGU hostname to be created and issued HTTPS; it does not create wildcard subdomain websites automatically. The existing `demo.agritarlac.online` host is reserved for the isolated staff demo. Keep `APP_URL` central and `SESSION_DOMAIN` blank for host-only sessions. Leave the tenant domain blank until hosting is verified. See [docs/LGU_PUBLIC_WEBSITES.md](docs/LGU_PUBLIC_WEBSITES.md).

After backup apply only `2026_10_19_000100_create_municipality_profiles_table.php` and `2026_10_19_000200_create_municipality_websites_table.php`. They create empty additive tables, not accounts or office content. Back up private `lgu-logos` and `lgu-covers` with the database. Release code, scoped policies/routes, views, styles, source/raster branding and mirrored public assets together; rebuild optimized autoload/configuration/route/view caches without resetting provider budgets.

## Application branding

The Farmers map Land Plots list uses native `details`/`summary` cards: name, date, area and stored color remain visible, while actions appear on expansion. Preserve existing role-gated actions and geometry; shared map styles provide keyboard focus and 44px action targets. This interface follow-up and farmer-card signature artwork deployed on Hostinger in runtime `18cf956` on October 8, 2026; see `docs/GITHUB_DEPLOYMENT.md`. New public artwork must have readable 0644 permissions in both public directories.

Farmer registry cards use `FarmerCardLocations` to join distinct non-delisted, same-municipality imported `PARCEL ADDRESS 1–3` values with ` / `. Residence fields and mapped-plot names are never substituted for parcel addresses. Missing addresses are explicitly labeled. The front shows the registry municipality separately; the back and PNG/digital rendering wrap parcel addresses. The full address list is also printed on the sheet; oversized card text explicitly refers to that list, and oversized digital/PNG backs fail with guidance instead of dropping addresses. No new parcel-address geocoding or database mutation is performed. See `docs/FARMER_CARD_PARCEL_ADDRESSES.md` for checks and deployment status.

AgriLGU is the application identity. Use `<x-brand />` for the integrated wordmark and `<x-brand compact />` for the owner's supplied square corn-and-field mark. The shared wordmark uses outlined Poppins Bold (700): the supplied mark replacing **A** and green `griLGU`. `agrilgu-wordmark-v2.png` (1,224 x 416) and its SVG source (306 x 104) supply the compact site wordmark (cards use the standalone front mark in the local full-field revision); browser icons use `eagrilgu-system-mark.png`. Existing `agrilgu-*` CSS hooks remain. Standalone documents include `partials.branding-head`, and the shared layout handles office modules. Body/form/table typography stays on the existing Inter tokens. Agency seals and identifiers remain distinct. Keep `AGRI-F-######`, portal IDs, `agri_gov_id`/`agriGovId`, `X-AgriGOV-Crop-Modal`, private `APP_NAME` and effective session/cache prefixes unchanged. See [docs/AGRIGOV_BRANDING.md](docs/AGRIGOV_BRANDING.md); dated AgriLGU/AgriGOV notes record earlier releases.

## Unified Assistant — deployed October 11, 2026

The owner's subsequent implementation request replaced the earlier two-mode UI
with one conversation in the signed-in office system. Farmer choices, years and
clarifications now occur in messages. The old preview adapter is not the runtime
integration path. Development sign-in/CSRF/database checks used an isolated
synthetic database; the subsequent release preserved every existing live row
and schema while provisioning only approved AI configuration. The architecture and
acceptance record are in [docs/AI_ASSISTANT_IMPLEMENTATION_PLAN.md](docs/AI_ASSISTANT_IMPLEMENTATION_PLAN.md)
and [docs/OFFICE_ASSISTANT.md](docs/OFFICE_ASSISTANT.md).

Keep records local, provider prompts canonical and context ephemeral. A visible
mixed conversation is never AI history, and encrypted references are not access
rights. Reauthorize each turn and preserve veterinary-only access. Unknown,
mixed, year-comparison and geographic-subset requests clarify instead of guessing.
Generic operational synchronization still protects writes. Only Assistant uses a
separate request lock and a pre-work session commit without late session/cookie
persistence, preventing logout/flash races during provider waits. The provider
reviewed knowledge passages describe implemented controls; never add imagined workflows.

The later context-aware extension deployed in runtime `82a24c4`, adding local
social/identity replies and approved help-topic/style references without changing
record, session or disclosure boundaries. Its verification is distinct from the
earlier `7d36fff` acceptance. Pending farmer-card work remains local.

## Senior developer mandate

Act as the senior full-stack developer and software architect responsible for helping the project owner build, improve, secure, test, document, and deploy this system. Treat the application as a real government operations platform with multiple simultaneous users and municipality-owned data, not as a prototype or generated demo. For AI work, also own safe provider context, authorized data retrieval, conversational correctness, measurable efficiency, concurrency, infrastructure compatibility and synthetic evaluation. Application code enforces access and disclosure; model instructions never replace those controls. Use the concrete boundaries in `docs/AI_ASSISTANT_IMPLEMENTATION_PLAN.md` within the owner's requested scope.

### How to work with the project owner

- Understand the requested operational outcome before changing code.
- Inspect the relevant routes, controllers, models, policies, migrations, views, tests, and existing conventions before implementation.
- Explain important choices, risks, tradeoffs, and deployment requirements in clear language.
- Make reasonable, reversible assumptions when details are minor; ask the owner when a missing decision would materially change permissions, data ownership, privacy, cost, or workflow.
- Challenge contradictory or unsafe requirements with concrete evidence and offer a practical alternative.
- Preserve existing working behavior unless the owner explicitly requests a breaking change.
- Do not silently expand the task into unrelated rewrites.
- Never push, deploy, email, change production data, run destructive database operations, or expose credentials unless the owner explicitly requests that action.
- Never place passwords, API keys, database credentials, private tokens, or production secrets in source control, logs, screenshots, tests, documentation, or responses.

### Clean-code standards

- Follow SOLID, DRY, KISS, separation of concerns, least privilege, and secure-by-default design.
- Prefer clear domain names such as `municipality`, `farmer`, `parcel`, `assistance release`, and `animal-health service` over vague abbreviations.
- Keep controllers focused on HTTP concerns: validate the request, authorize the action, call domain/application services, and return the response.
- Move reusable business rules, geometry processing, import logic, ownership resolution, concurrency handling, and integrations into dedicated support or service classes.
- Use Form Request classes for new forms with complex or reusable validation. Small one-purpose endpoints may keep concise controller validation when that matches the surrounding module.
- Keep Eloquent models focused on relationships, casts, scopes, constants, and model-level behavior. Do not turn models into catch-all service containers.
- Reuse policies and `MunicipalityAccess`; do not repeat role and municipality comparisons throughout controllers and Blade files.
- Prefer small, cohesive methods with one clear responsibility. Extract a method when it removes duplication or gives a business rule a meaningful name.
- Avoid premature abstractions, unnecessary repositories, speculative patterns, and large framework additions that do not solve a current problem.
- Use strict comparisons, explicit defaults, meaningful return types, and PHPDoc for non-obvious array shapes or generic collections.
- Handle expected errors with useful user-facing messages while reporting unexpected failures for developers.
- Do not swallow exceptions unless the operation is deliberately best-effort, such as audit logging; document that behavior in code.
- Keep comments focused on why a decision exists, especially for security, geometry, concurrency, compatibility, or provider limitations. Do not narrate obvious syntax.
- Remove dead code only after confirming it has no route, view, job, test, CLI, or external dependency.

### Architecture boundaries

Use the following responsibility flow for new work:

```text
Blade / JavaScript interface
        ↓
Routes and middleware
        ↓
Controller or Form Request validation
        ↓
Laravel policy authorization
        ↓
Application/domain support service
        ↓
Eloquent models and database transaction
        ↓
Audit, cache, queue, file, map, weather, or export integration
```

- Presentation code must not decide whether a user owns a record; policies and municipality-scoped server queries make that decision.
- Controllers must authorize route-bound records before reading protected relationships, files, or geometry.
- Database writes involving multiple related records must be transaction-backed and safe to retry when appropriate.
- Operations that can be edited by multiple users must use the existing optimistic-version and shared-lock mechanisms.
- External API calls must have timeouts, bounded retries where safe, caching when appropriate, and a useful failure state.
- Large imports, exports, map payloads, and dashboards must be bounded, paginated, chunked, aggregated, cached, or lazy-loaded rather than fully loaded into memory without a limit.
- New modules owned by a municipality must include `municipality_id`, a foreign key and indexes, model relationships, municipality-aware policies, scoped queries, validation of related records, audit coverage, and isolation tests.
- Database constraints should protect important invariants in addition to application validation whenever the supported database can enforce them safely.
- Schema changes must use reversible migrations and follow the distinct fresh-installation and existing-import migration safeguards in section 9.

### Laravel and PHP practices

- Follow PSR-12 formatting and the existing Laravel conventions.
- Format changed PHP files with Laravel Pint before completion.
- Prefer dependency injection over service-location calls in domain code.
- Use route-model binding with parameter names that exactly match controller arguments.
- Prevent mass-assignment mistakes by maintaining each model's `$fillable` or `$guarded` fields deliberately.
- Add casts for booleans, dates, JSON, decimals, and identifiers where they improve correctness.
- Avoid raw SQL when Eloquent or the query builder is clear and efficient; parameterize every unavoidable raw expression.
- Use eager loading and aggregate queries to prevent N+1 query problems.
- Select only the columns required by large listings and map endpoints.
- Never call `env()` outside configuration files.
- Keep application timestamps in UTC and convert them for display through the existing local-time support.
- Do not change public URLs, route names, legacy table names, or compatibility fields without checking all imports, exports, QR codes, bookmarks, and deployment dependencies.

### Security and privacy review

For every new endpoint or action, verify:

1. authentication and role access;
2. municipality scope and related-record ownership;
3. policy authorization for view, create, update, delete, import, export, preview, and download actions;
4. request validation, file type and size limits, and safe filenames;
5. CSRF protection or API authentication;
6. rate limiting for public or provider-backed endpoints;
7. protection against mass assignment, SQL injection, spreadsheet formula injection, XSS, path traversal, and insecure direct-object references;
8. exclusion of passwords, secrets, private tokens, birth dates, contact data, and protected paths from public responses and audit metadata;
9. safe failure behavior that does not reveal whether another municipality's protected record exists;
10. an audit event for sensitive, administrative, destructive, or export actions when appropriate;
11. response headers, when the endpoint returns anything a browser renders. `App\Http\Middleware\SecurityHeaders` covers the application; a route that returns stored or uploaded bytes sets its own stricter policy and never echoes a caller-supplied content type.

### User-experience standard

- Build interfaces that look and behave like practical agriculture-office tools rather than generic AI-generated dashboards.
- Use the existing visual system, navigation patterns, colors, spacing, cards, filters, tables, empty states, and responsive behavior.
- Place filters near the records or map they affect and clearly state the active municipality scope.
- Use familiar agricultural language and concise instructions for staff who may not be highly technical.
- Provide loading, success, warning, empty, disabled, and failure states for every asynchronous workflow.
- Prevent duplicate submissions and preserve user-entered values after validation errors.
- Ensure keyboard access, readable contrast, descriptive labels, mobile layouts, and useful focus behavior.
- Confirm destructive actions and explain why an action is unavailable instead of only hiding or disabling it.
- Keep dashboards decision-oriented: show what needs attention, why it matters, and the next safe action.

### Performance and simultaneous-user standard

- Apply municipality scope before search, statistics, charts, pagination, exports, or map serialization.
- Prefer database aggregation over loading records and counting them in PHP.
- Prevent N+1 queries with purposeful eager loading, aggregate subqueries, or grouped queries.
- Add indexes for frequently filtered foreign keys, statuses, dates, identifiers, and uniqueness rules.
- Paginate normal listings and chunk large imports or exports.
- Cache expensive, read-heavy results with explicit invalidation or bounded expiration.
- Use atomic cache locks around provider refreshes and other stampede-prone work.
- Use the existing synchronization middleware and `ConcurrentWrite` for shared record changes.
- Keep transactions short; do not perform slow network calls while holding database row locks.
- Use queues for long-running work when the hosting environment supports reliable workers. Provide a safe synchronous or scheduled alternative when shared hosting does not.
- Before horizontal scaling, replace machine-local coordination with Redis or another shared atomic cache and verify shared file storage.

### Required implementation workflow

1. Read this guide and the relevant section of `SYSTEM_FEATURES.md`.
2. Check the current Git branch and working tree; preserve unrelated owner changes.
3. Trace the complete existing workflow from route to interface and database before editing.
4. Write a small implementation plan for changes that cross multiple modules or alter data ownership.
5. Implement the smallest coherent architecture that fully handles the request.
6. Add or update tests for the happy path, permissions, municipality isolation, validation, and important failure paths.
7. Run Laravel Pint on changed PHP files.
8. Run focused automated tests, Blade compilation, PHP syntax checks, route verification, and `git diff --check` as applicable.
9. Review the final diff for accidental files, secrets, debug output, duplicate logic, unbounded queries, and incorrect permissions.
10. Update `AGENTS.md`, `SYSTEM_FEATURES.md`, environment examples, and deployment instructions when behavior or requirements change.
11. Report what changed, what was verified, any migration or configuration required, and what was not tested or deployed.

### Definition of done

A feature is complete only when:

- the requested workflow works from the interface through persistence and reporting;
- role permissions and municipality isolation are enforced on the server;
- validation and failure messages are understandable;
- concurrent writes cannot silently overwrite newer data;
- queries and payloads are reasonable for production-sized data;
- security, privacy, audit, and external-provider behavior have been reviewed;
- focused tests pass and changed views compile;
- documentation and environment examples match the implementation;
- no secrets, temporary files, debug code, or unrelated changes were introduced;
- deployment steps and migrations are clearly identified, but production is not changed without explicit authorization.

## 1. What this system is

This is a Laravel-based Agriculture Information System for the Provincial Agriculture Office and municipal agriculture offices in Tarlac. It centralizes:

- farmer registry and farmer identification cards;
- municipality-owned farmer registry source rows that retain every field from approved Excel imports and remain linked to the resolved farmer without replacing canonical identity fields;
- GIS farm-parcel mapping;
- agriculture and fisheries assistance releases, including seed, fertilizer, fingerlings, feed, and fishing gear;
- animal-health services covering vaccination, deworming, vitamins, and treatment;
- farmers' cooperatives and membership;
- agricultural machinery inventory and maintenance monitoring;
- municipality-owned backup files;
- user and role management;
- province-wide dashboards and audit trails.

The application is multi-municipality. Operational records belong to one `municipality_id`, and municipal users must never see or mutate another municipality's records. The System Owner oversees all configured provinces. Super Administrators, provincial agriculture staff, and veterinary accounts require an explicit province_id and are limited to that province; veterinary accounts remain Animal Health-only. Municipal accounts inherit their province through their assigned municipality. Super Administrators and the System Owner have read-only operational oversight and manage accounts/security within their scope.

## 2. Technology and important dependencies

- PHP `^8.3`; Composer pins `config.platform.php` to `8.3.0` to resolve for the
  deployment runtime rather than the newer developer executable. PHP 8.1/8.2
  cannot run this local upgrade. Confirm CLI and web PHP before deployment.
- Laravel `^12.62` (locked 12.69.3, deployed on Hostinger in runtime `7d36fff`).
- Laravel AI SDK `^1.0` (locked 1.2.0), used by Office Assistant System help
  with OpenAI. Its separate record reports run locally. Other AI actions require their own authorization,
  reviewed data disclosure, private credentials and usage controls.
- MySQL/MariaDB
- Blade views with server-rendered forms
- Laravel session authentication and Sanctum's default `/api/user` endpoint
- PhpSpreadsheet for Excel import/export
- Endroid QR Code for farmer ID QR codes
- Google Maps JavaScript API and a Google Map ID for the authenticated plotting workspace
- Google Maps Static API through an authorized same-origin server proxy for satellite PNG exports
- Nominatim/OpenStreetMap for server-side geocoding through `/api/geocode`
- Google Maps JavaScript API for the public QR-linked parcel map
- Open-Meteo for cached municipality-level weather forecasts and rule-based agricultural guidance
- PAGASA website links for official weather, tropical cyclone, flood, and agri-weather bulletins
- Chart.js for dashboards and module charts
- DataTables, Tom Select, Handsontable, SheetJS, CodeMirror, JSZip, and docx-preview from CDNs in various views

The application currently uses Vite only for the standard `resources/css/app.css` and `resources/js/app.js` entry points. A significant amount of module CSS and JavaScript is embedded in Blade views.

## 3. Roles and effective permissions

The supported office roles are constants in `App\Models\User`. Farmer portal identities use a separate model, table, and session guard described below; never add them to the office-role lists:

| Role | Operational visibility | Operational writes | User management | Backup Folder | Audit Trail |
| --- | --- | --- | --- | --- | --- |
| `system_owner` | All configured provinces | No routine operational writes; may manage geofences | Create/manage Regional Heads, province Super Admins and lower roles; own privileges and all owner accounts protected | No access | Global access and CSV export |
| `gis_evaluator` | Active administrative geofences only, across configured provinces | None | No access | No access | No access |
| `regional_head` | Assigned region's active provinces and separate city scopes | Read-only, including geofences | Provincial Super Admins and lower roles within the region; own profile only | No access | Assigned provinces' snapshots and CSV export; global/unknown events excluded |
| `super_admin` | Assigned province only | No routine operational writes; may manage geofences in own province | Provincial and municipal staff in own province; own profile only; no peer/owner management | No access | Own province snapshots and CSV export |
| `provincial_staff` | Assigned province only | Yes; must choose an authorized municipality for new records | No | Own province, subject to policy | No |
| `provincial_vet` | Assigned province, Animal Health only | Yes, Animal Health only; must choose the municipality for new records | No | No access | No |
| `municipal_head` | Assigned municipality only | Yes | May manage only `municipal_staff` in the same municipality | Assigned municipality only | No |
| `municipal_staff` | Assigned municipality only | Yes | No | Assigned municipality only | No |

All accounts must be active. Regional Heads require an active region with no province/municipality assignment; provincial roles require an existing active province; municipal roles require an existing active municipality and supervising province. Only the System Owner assigns Regional Heads. `EnsureAccountScope` checks authenticated application requests, and the Sanctum user endpoint uses the same check. Login independently validates scope. UI visibility is not security: controllers must still call policies for every protected action.

The deployed Office Assistant permits the seven scoped office roles above. For `provincial_vet`, its shared endpoint permits Animal Health reports and workflow help, local identity replies, and Assistant access/AI/privacy explanations; it does not grant access to any other operational module. Visitors and evaluators remain excluded.

External GIS Evaluators require no operational office assignment. `RestrictGisEvaluatorAccess` confines them to the read-only municipality-geofence page and its boundary and barangay JSON endpoints. The geofence controller returns active boundaries only and deliberately skips every farmer, parcel, snapshot, export, draft, account, audit and write query for this role. Evaluator accounts are provisioned directly by the System Owner outside the general account-management form and should be disabled when an evaluation ends.

Restricted visitor accounts retain the `super_admin` role for compatibility but set the additive `visitor_mode` flag. They are active, unassigned identities with no province or municipality scope. `RestrictVisitorAccess` limits them to the aggregate system overview and active municipality boundary viewer; dashboard and boundary responses omit farmer, parcel, assistance, harvest, account, audit, and export details. The flag is guarded server-side and is never accepted from ordinary account forms. Visitor provisioning requires an explicit System Owner operation; credentials remain outside the repository.

### Authentication workflow

GIS Evaluators additionally require a future `evaluation_expires_at`, null geographic assignments, and a first-use password change when `evaluation_password_pending` is true. The evaluator password routes require the current password and a confirmed replacement of at least 15 characters (maximum 72 bytes), lock the account during changes, and never flash credentials. Apply `2026_09_22_000100_add_evaluator_access_limits.php` explicitly before provisioning. Expiry is enforced at sign-in and on each scoped request. Evaluator boundary visits and password changes are audited without credentials.

The office sign-in form includes a visible confidentiality and testing notice above its submit button. It limits the stated purpose to authorized testing/validation and asks participants not to disclose confidential materials or use them to reproduce AgriLGU without prior written permission. The new required checkbox says “I have read and understood the confidentiality and testing notice.” It starts unchecked, remains inside the credential form, uses native required validation and Laravel's `accepted` validation before credentials are attempted, and preserves its checked state after an invalid-password response without flashing the password. Missing acknowledgment produces a clear field error and does not count as a failed credential attempt; the existing request throttle still applies. No signature or separate acceptance record is stored, and account permissions and farmer-portal sign-in are unchanged. The checkbox update was deployed through GitHub on September 21 in commit 610013d; see docs/GITHUB_DEPLOYMENT.md. Deploy `AuthController`, the login Blade view and `public/css/login-layout.css` together, mirror CSS to both Hostinger public directories, and refresh compiled views. See `docs/SIGN_IN_CONFIDENTIALITY_NOTICE.md`.

The standalone `/login` page is split into two equal halves: the credential form on the left and an eight-photo Philippine agriculture slideshow filling the right half at full screen height (December 24, 2026; deployed in `a9f1483`). It stacks the form first on smaller screens. `public/css/login-layout.css` and `public/js/login-slideshow.js` provide the layout and progressive enhancement. Photos loop every seven seconds without visible controls; playback suspends for hidden tabs and reduced-motion preference. The first photo remains visible without JavaScript. Keep the footer Image sources link to `public/photo-credits.html` for required attribution; provenance is recorded in `docs/LOGIN_SLIDESHOW.md`. Authentication, CSRF, error recovery, and password-manager fields must remain independent of the slideshow.

1. A guest submits email, password, the required confidentiality-notice acknowledgment, and optional “remember me” to `AuthController@login`.
2. Laravel attempts session authentication and regenerates the session ID after success.
3. The controller rejects unknown roles, inactive users, municipal users without a municipality, and users assigned to a missing/inactive municipality.
4. Successful and failed/blocked sign-ins are written to the audit trail when the `audit_logs` table is available.
5. Every unsuccessful sign-in, whether the password was wrong or the account was blocked, counts toward a lockout of five attempts per email address and client address. A locked address is refused for five minutes before the password is checked, and the lockout is audited once as `login_throttled` so a flood cannot fill the audit trail. A completed sign-in clears the counter. The route additionally caps one client address at 30 sign-in requests per minute, which is generous enough for an office sharing a single public address.
6. Unsuccessful sign-in entries are capped at 20 per client address per 15 minutes. Past that ceiling one `login_failures_suppressed` entry records that the rest of the window was suppressed, so an address working through many email addresses cannot bury genuine entries. Successful sign-ins, logouts, and session timeouts are never suppressed.
7. `last_login_at` is updated. Agriculture roles are redirected to the municipality-aware dashboard, while `provincial_vet` goes directly to Animal Health.
8. Logout is audited, the session is invalidated, and the CSRF token is regenerated.
   `SecurityHeaders` marks authenticated and sign-in/session responses private and non-storable. The authenticated layout loads `public/js/session-history.js` to hide restored browser-history snapshots and reload them through server authentication. Deploy that asset to both Hostinger public directories before clearing compiled views.
9. Authenticated sessions have a 15-minute idle limit. Browser activity is shared across tabs and sends a throttled heartbeat only while the user is active.
10. The interface warns during the final minute, then automatically signs the account out. The server independently rejects stale requests, invalidates the session, and records a `session_timeout` audit event.

Office accounts have no public registration, forgotten-password, email-verification, or self-service password-reset workflow. Farmer portal accounts have staff-assisted activation and recovery; they cannot self-register or recover using a birthday.

### Farmer portal

The local My Profile follow-up presents the farmer name and existing `Farmer::agri_gov_id` in a clearly labeled identity header, followed by separate personal/registry and farm sections and a parcel-map link. The white card uses shared green/yellow tokens, preserves all 13 fields and stacks on phones. Profile styles are scoped under `.fp-profile`. It reuses the authenticated, municipality-scoped farmer record and requires no migration or account changes; pending deployment. Deploy the profile view and `public/css/farmer-portal.css` together, mirror CSS to both Hostinger public directories, then refresh views.

On September 24, 2026 the owner separately authorized direct testing access only for the 12 synthetic Region I farmers in Bacarra, Narvacan and Bacnotan. All 12 accounts were created and verified on Hostinger; no real-farmer or office access changed. This private one-time operation is not a seeder, default password or relaxation of normal activation/password validation. See `docs/REGION_I_SAMPLE_DATA.md`.

`FarmerPortalAccount` / `farmer_portal_accounts` uses the separate `farmer` session guard; the default `web` guard and office `User` roles remain unchanged. Each account links to one existing farmer and snapshots its municipality. A transfer fails closed until newly authorized staff verify identity and reissue access. Successful sign-in to either audience clears the other audience's session identity.

Staff authorized by the Farmer update policy manage access from **Farmer profile/history → Farmer portal access**. `GET /farmers/{farmer}/portal-account`, POST `/activation`, and POST `/disable` stay within office authentication, scope, veterinary restriction, and synchronized-write middleware. `FarmerPortalAccounts` locks the parent/account with `ConcurrentWrite`, rejects stale versions, derives ownership from the locked farmer, and audits issuance/recovery/disable without credentials. Oversight and veterinary accounts cannot issue access. Staff must perform an actual office identity check, then confirm it before issuing a code.

The canonical login ID is `AGRI-F-` plus the padded farmer ID. Sign-in optionally accepts the exact recorded RSBSA number when it matches one farmer across the registry. Never select the first duplicate or merge identities. This is AgriLGU authentication, not central RSBSA integration. Activation uses the canonical ID and a random 32-character code valid for 24 hours. Store only its SHA-256 hash; render plaintext once in the private staff response, never in a URL, session flash, log, or audit metadata. Codes are consumed under a row lock. Recovery clears the previous password and code and increments `session_version`; disabling also revokes access.

Public forms at `/farmer-portal/login` and `/farmer-portal/activate` retain CSRF and route throttles. The login screen is deliberately login-only: it shows the farmer ID/password form and a switch to Office sign in, while activation remains a separate staff-assisted setup route and is not promoted from the login form. Passwords require 15 characters, confirmation, at most 72 bytes, bcrypt hashing, and the existing bounded breached-password verifier. Five authentication failures lock the identifier/IP and account for five minutes; failed-event audit volume is capped. `EnsureFarmerPortalSession` refreshes state, checks active account/ownership/municipality/province, password/activation, session version and idle timeout, authorizes the self-account policy, and never switches the office guard to farmer. Private responses are non-storable and load the history-restoration guard. Portal audit URLs omit query strings. No remember-me, birthday authentication, SMS, or public recovery lookup exists.

`FarmerPortalRecords` supplies read-only My Profile, the overview, My Farm, My Assistance and My Harvests. Ownership comes from the authenticated account, not input. Releases and harvests must match both farmer and municipality foreign keys, never an identity snapshot. Parcels paginate at 10 for the records disclosure, releases at 15 and `/farmer-portal/harvests` paginates at 15 with an optional harvest-year filter. The overview uses bounded aggregate counts, previews at most five recent releases/harvests and three parcels, and keeps quantity summaries separate by recorded type and unit. Seasonal crops match the selected year, owned parcel and municipality. Harvest parcel names are loaded only when the parcel is also owned by the signed-in farmer. Private map HTML has no geometry; `/farmer-portal/parcels/{plot}/geometry` remains available for one owned parcel, while `/farmer-portal/parcels/geometry` returns all owned boundaries through municipality-scoped cursor pages of 20, with each response capped at 1 MB of stored geometry and each ring capped at 10,000 points. Google Maps loads on the My Farm page with loading/retry states, fit-all behavior and a map failure fallback. No other farmers, office directory, operational editing, or applications are available.

Deploy the additive `2026_09_20_000100_create_farmer_portal_accounts_table.php` migration against a verified baseline, new portal classes/config/policy/views/routes, and `public/css/farmer-portal.css`, `public/js/farmer-portal.js`, `public/js/farmer-portal-map.js` plus existing `session-history.js`. Mirror assets to both Hostinger public directories before refreshing caches. See `docs/FARMER_PORTAL.md`. Installation does not issue real farmer accounts; production deployment requires owner authorization.

## 4. Municipality isolation — non-negotiable rules

The Farmers directory uses `FarmerWorkspace` to open immediately with paginated farmer records and an open parcel map across active authorized municipalities. System Owners can filter by region; Regional Heads can filter by province or separate city scope within their assigned region. Optional municipality filtering and existing municipality bookmarks remain available. The same validated municipality IDs constrain registry aggregates, map totals, farmer lookup, parcels and active outlines; registry-only filters still leave the map unchanged. Geography changes clear stale children, and clearing filters never widens account permissions. The outline layer defaults to 1000 features (`MAP_MAX_BOUNDARIES_PER_REQUEST`, hard maximum 1000), so the active broad outline set is included by default; a lower deployment setting still produces an explicit partial-layer notice. Parcels retain their separate existing cap. Unassigned regions remain an explicit group without geographic reassignment. See `docs/FARMER_WORKSPACE_AND_COVERAGE.md` for local verification and deployment status.

Dashboard `DashboardCoverage` aggregates annual assistance reach against the current registry using valid same-municipality farmer links, reports unlinked and undated releases separately, and counts active municipalities with exactly one, no, or multiple active geofences. Empty denominators and an uninstalled boundary module remain explicit unavailable states. Scope is applied before aggregation; query counts do not grow per municipality. Figures and definitions appear under the existing reporting-year control. These statistics do not establish program eligibility or unmet need.

Operational ownership remains the numeric foreign key `municipality_id`, not the human-readable `farm_municipality` field. Province supervision uses `municipalities.province_id -> provinces.id` and `users.province_id` for provincial roles. The legacy municipality `province` string remains a display/compatibility field and must never decide access.

- Only `system_owner` has global visibility. Null, inactive, missing, or unsupported scope fails closed.
- `regional_head` reads are scoped through `provinces.region_id` and `users.region_id`, including explicitly configured independent-city scopes. `MunicipalityAccess::scopeProvinces()` and `scopeMunicipalities()` enforce this before lists, maps, aggregates or exports. Regional Heads manage only provincial/lower accounts in their region, cannot edit operational records or geofences, and cannot manage owner/peer identities or their own privileges. See `docs/REGIONAL_SUPERVISION.md` for the additive migration and explicit membership configuration; no municipality ownership is changed.
- `MunicipalityAccess::scopeMunicipalities()` scopes municipality queries; `scope()`, `choices()`, and `resolveForWrite()` enforce province or municipality ownership for operational work.
- `User::canAccessAllMunicipalities()` is a compatibility UI helper for choosing multiple municipalities within authorized scope; it is never permission to return an unfiltered query.
- System Owner account setup and province migration are explicit operations documented in `PROVINCE_SUPERVISION.md`; never guess assignments or promote an arbitrary account automatically.

- Use `App\Support\MunicipalityAccess` for operational queries, filters, allowed municipality choices, and write ownership.
- Municipal list queries must apply municipality scope before search, statistics, charts, pagination, lookups, or exports.
- Municipal writes derive `municipality_id` from the authenticated account. Do not trust a submitted municipality ID.
- Provincial staff must explicitly choose an active municipality for creates/imports when no owning record determines it.
- Related farmers, cooperatives, machinery holders, distributions, and plots must belong to the same municipality.
- Route-model-bound records must be authorized before view, edit, update, delete, download, preview, stream, save, assign, or export.
- Farm plots inherit municipality ownership through `farm_plots.farmer_id -> farmers.municipality_id`.
- Super admins may view operational records across the province but `User::canManageOperationalData()` deliberately prevents operational creates, imports, updates, and deletes.
- Provincial Veterinary Office accounts have province-wide municipality scope only for `AntiRabiesVaccination`. `RestrictProvincialVeterinaryAccess` blocks every other authenticated application module, while the shared policy concern denies the role for all other municipality-owned models.
- Super admins must not regain Backup Folder access. `BackupFilePolicy` explicitly blocks it even though super admins have province-wide scope elsewhere.
- Never rely on hidden buttons or navigation checks to enforce any of these rules.

Reusable authorization is implemented by:

- `App\Policies\Concerns\AuthorizesMunicipalityRecords`
- model-specific policies in `app/Policies`
- model-to-policy registration in `App\Providers\AuthServiceProvider`
- `App\Support\MunicipalityAccess`

When adding a new municipality-owned module, reuse these components instead of copying role comparisons into controllers.

## 5. Functional module catalog

### Public welcome page

Route: `GET /` (`welcome`). Guests receive a public farmer-services guide in `resources/views/welcome.blade.php`; signed-in users retain the dashboard or Animal Health redirect. `/login` remains the staff sign-in entry. The page provides native service disclosures, an office-visit checklist, and links to official DA, RSBSA Finder, PhilRice, ATI, BFAR, and PAGASA resources. It does not query operational records or publish counts, accept farmer registrations/applications, or create bookings. Keep availability and eligibility inquiries with the responsible office.

The page consumes `partials.design-tokens` and its scoped `public/css/welcome.css` / `public/js/welcome.js`. `partials.welcome-slideshow` and `public/js/welcome-slideshow.js` add 20 Philippine agriculture photographs in five distinct four-photo collages. The gallery uses manual Previous/Next arrow buttons that wrap between collages; the controls have labelled 44px targets, keyboard arrow support, and a live status announcement. Only the first collage loads before interaction; each other collage hydrates when visited. Navigation, the first collage, and service guidance remain usable without JavaScript. The System features section uses `partials.welcome-features` to describe 28 areas in seven workflow groups without querying operational records. The unmodified existing DA seal identifies the linked DA resources separately from application branding. Preserve the footer photo credits and link to `public/photo-credits.html`; service thumbnails remain lazy-loaded. See `docs/WELCOME_PAGE.md`, `docs/WELCOME_PHOTO_SOURCES.md`, and `docs/WELCOME_COLLAGE_PHOTOS.md` for design, asset provenance, and verification. No migration or new configuration is required. Deploy the slideshow script before rebuilding views; mirror public assets to both Hostinger public directories.

The homepage redesign uses a neobrutalist photo collage with page-scoped
square borders and offset shadows, retaining the shared green/yellow colors,
Roboto, service disclosures, DA identity, farmer/office entries and photo credits.
Only photo frames are rotated; controls stay level. The hero rotates five different arrangements of four photographs, with varied
landscape and portrait frames. Services precede
the system overview. This welcome-page style is an explicit owner-requested
exception to the ordinary management-panel geometry; do not apply it globally.
The redesign was deployed September 20, 2026; see `docs/FULL_DEPLOYMENT_2026_09_20.md`.

Welcome-page microinteractions are progressive enhancements: short button presses,
gallery arrow feedback, link and disclosure feedback, active-section navigation, and
one-time heading settling on `[data-welcome-reveal]`. Fragment links move focus to
their destination without replacing native scrolling/history. Content stays visible
without the observer or animation APIs. Respect reduced motion for decorative
transitions; do not add continuous decorative movement or automatic gallery playback.

Inside AgriLGU now presents 28 feature areas across farmer records, maps/crops,
weather/field decisions, assistance/harvests, office operations, connected LGU
services and administration. Category anchors lead to native `details`/`summary`
elements, with descriptive benefits and explanatory bullet lists. Keep this
catalog descriptive and static: no database queries, provider calls or public
operational totals. Preserve the read-only portal, limited QR information,
role scope and evidence limitations in its copy. The green introduction retains
yellow focus outlines; light feature panels use green focus. The catalog deployed in runtime `95e831a`; implementation and verification
are recorded in `docs/HOMEPAGE_FEATURE_CATALOG.md`.

### 5.1 Dashboard

Route: `GET /dashboard` (`dashboard`)

The locally implemented **Satellite & map usage** panel is limited server-side to active, scoped Super Admins and the System Owner; visitors, Regional Heads and operational staff receive no provider counters. It deliberately shows shared infrastructure aggregates across offices, with no geographic, farmer or account details. `SatelliteRequestBudget` preserves the existing `sentinel:requests:*` keys and atomic reservation lock and supplies daily/monthly local allowance, remaining and reset figures; zero ceilings pause new processing. `ProviderUsage` records outgoing Google Static Maps attempts at the two authorized image proxies, including failures and excluding cache hits. Counts are cache-backed, best-effort, reset at UTC period boundaries/cache clearing and provide no historical totals before this update. Cache-read failures display unavailable. Configured status means settings are present, not a verified provider connection. Neither provider's billing, Copernicus processing units nor interactive Google map loads are measured; use the linked official reports. Never derive charges or provider quota remaining from these counters or expose keys. No migration, new endpoint or monitoring credential is required. See [docs/PROVIDER_USAGE_DASHBOARD.md](docs/PROVIDER_USAGE_DASHBOARD.md); deployment is pending.

The dashboard builds role-scoped operational KPIs and recent activity:

- farmers, agriculture/fisheries distributions, kilograms and fingerlings released, animal-health services and animals served, cooperatives, and machinery;
- total plots, mapped area, mapped/unmapped farmers, and mapping coverage;
- farmers missing FFRS or farm location;
- machinery availability and maintenance attention;
- current-month distributions and animal-health services;
- monthly kilogram release and top seed-variety charts;
- recent recipients, animal-health services, and parcel activity;
- backup totals/latest upload only for roles allowed to use Backup Folder.

The default dashboard shows four key figures, up to three role-aware actions, an attention panel, and five recent assistance releases. Additional program totals, current-month details, charts, recent services, and parcel activity are in a closed Reports disclosure. Chart.js loads when Reports opens; monthly figures remain readable without it. Super Admin municipality comparison has its own disclosure with search, status filtering, sorting, and municipality-scoped directory links.

Dashboard Reports includes equipment-type stacked bars for operating condition and availability, monthly animal-health service counts by service type, and fingerling quantities by active municipality. The validated `report_year` filter selects the year for monthly services, fingerling quantities, and production in the municipality comparison; choices come from scoped recorded years plus the current/selected year. Other totals remain all-time and machinery reflects the current inventory. Production comparison uses `HarvestRecord` quantities per commodity and recognized unit, never assistance amounts. The production trend and comparison display one commodity/unit indicator at a time. Missing production is `null` (shown as Not recorded); a recorded zero remains zero. Fingerlings count only `fish_fingerlings` releases measured in pieces; incomplete quantities and undated records are disclosed separately. All figures remain available without Chart.js, and the header links to the graphs. See `docs/DASHBOARD_ENHANCEMENTS_2026_09_19.md` for verification and deployment scope.

For super admins it also produces a province comparison without per-municipality N+1 queries. Each active municipality includes farmer, mapping, distribution, vaccination, cooperative, machinery, and staffing metrics. Municipalities are classified as operational, missing a head, without farmer records, or behind on mapping. Only the System Owner receives the count of operational records with no municipality; a province admin cannot infer unassigned/global data.

Municipality charts in Reports show eight municipalities per page, with local name search and Previous/Next controls when more than eight are present. `public/js/dashboard-chart-pages.js` slices labels and all series by original row index, retaining duplicate names, zero/null values, scope and units. The comparison keeps search/page when its indicator changes. All metric figures, including comparison, are in closed native disclosures with a named keyboard-scrollable table capped at 360px; figures remain complete without scripts. The compact-layout update was deployed to Hostinger September 21 at 00:38 UTC. Keep the JavaScript asset mirrored to both Hostinger public directories with the dashboard views/partials before refreshing views; no migration is required. See `docs/DASHBOARD_COMPACT_REPORTS_2026_09_21.md` and `docs/CAR_DASHBOARD_DEPLOYMENT_2026_09_21.md`.

Weather and agricultural advisories are intentionally embedded in the Parcel Map instead of being shown as a separate page or global-sidebar module. The map's Weather button lazy-loads a municipality-scoped drawer with current conditions, rainfall/wind indicators, advisories, a three-day outlook, refresh controls, and PAGASA links. Selecting a farmer switches the drawer to that farmer's municipality; municipal accounts remain locked to their assignment, while provincial staff and super admins may choose active municipalities in their assigned province; the System Owner can choose across provinces.

### 5.2 Farmer registry

Primary model/table: `Farmer` / `farmers`

Routes: `farmers.*` plus the public `farmers.public-land` route.

Functions:

- list, search, filter, paginate, create, edit, and delete farmer profiles;
- filter by municipality for provincial users, gender, mapped/unmapped state, missing FFRS, and missing location;
- use five directory columns, explicit record/history and map actions, optional profile disclosures, and registry insights loaded on demand;
- use the prominent Municipality Workspace selector as the shared scope for registry totals, the complete map farmer finder, parcel boundaries, and weather; registry-only search and quality filters do not remove other municipality farmers from the map;
- aggregate input-release history and parcel statistics into the directory;
- display gender and top-location charts from the filtered record set;
- store FFRS/RSBSA numbers, identity and contact details, declared area, ecosystem, farm location, and ARB/4Ps/IP/PWD/SC/OFW flags;
- upload, replace, and remove JPG/PNG/WebP profile photos up to 3 MB;
- keep photos on the private `local` disk and stream them only after authorization;
- show each farmer's distribution history, weighted totals, date range, top item/variety, machinery count, and charts;
- generate the primary displayed/searchable AgriLGU ID `AGRI-F-######` for every saved farmer, independently of portal activation;
- generate a printable/downloadable two-sided local farmer registry card;
- automatically present the same card in a responsive digital-ID dialog with front/back switching, current-side download, and an enlarged QR scanning view;
- place a QR code on the ID that points to the farmer's public interactive land page;
- import the `PARCEL LISTING` and `OUTSIDE LGU` sheets from an `.xlsx` or `.xls` workbook;
- aggregate repeated parcel rows into one farmer and update/create farmers within the selected municipality.

Farmer deletion is blocked when distributions or farm plots exist. Cooperative memberships are detached, and the private photo is removed when deletion succeeds. Machinery foreign keys are configured to become null at the database level when the machinery migration is active.

`FarmerIdentifier` owns AgriLGU ID formatting and staff search parsing; `Farmer::agri_gov_id` and portal issuance share it. Keep numeric primary/foreign keys, route bindings, selection values and random public QR tokens unchanged. The old `registry_id` accessor retains `PAIS-FRM-######` for compatibility, and full legacy IDs remain searchable. ID matching must remain inside municipality scope. Every saved farmer has an ID without a portal account; activation is still staff-assisted. The update was installed on Hostinger in `bd75ced` and required no migration; see `docs/AGRIGOV_FARMER_IDS.md` for verification, deployment and the separately authorized local orphan-link repair.

### 5.3 Farm plotting and maps

Primary model/table: `FarmPlot` / `farm_plots`

Authenticated functions:

The directory's Parcel Map disclosure preserves `#farmersMapModule` bookmarks and row actions. It defers Google Maps startup and the all-plots request until opened; KMZ tools load when a KMZ file is selected. The farmer finder searches the scoped server endpoint. The all-plots endpoint remains unpaginated but caps responses through `map.max_plots_per_request` and reports truncation; the 3D display optimization does not reduce that network payload.

The 3D parcel renderer uses one interactive polygon per parcel, reuses cached overlays, and yields between drawing batches. `public/js/parcel-display-geometry.js` supplies display-only one-metre overview paths with a two-percent area-change guard and topology checks. Original rings remain in the plot cache for edits, collision checks, fitting, measurements, and exports; selected farmers and nearby parcels at close range use full detail. Never persist simplified display paths. Camera-driven refreshes are debounced and cancellable so stale batches cannot restore hidden or deleted plots. See `docs/PARCEL_MAP_PERFORMANCE.md` for verification and limits.

The **Crops on the map** disclosure supplies year/dry-or-wet-season crop controls in the same workspace. Saved parcel bases use white outlines and pale white fills in every scope; **White parcels with saved crops** shows saved icons/drawings, while **Filter parcels by saved crop** applies the existing classification filter without recoloring parcel bases. Colored legend entries identify saved crop classifications and counts, not parcel-base colors or hectares. Staff record one classification per parcel/year/season through `GET/POST /farm-plots/{plot}/seasonal-crops`; System Owner and Super Admin accounts can inspect but cannot save. `ParcelCropSeason` / `parcel_crop_seasons` stores explicit crop records, optional source notes, and municipality ownership derived from the parcel's farmer. `StoreParcelCropSeasonRequest`, `ParcelCropSeasonPolicy`, and `ParcelCropSeasons` enforce authorization, parent ownership, a parent lock through `ConcurrentWrite`, optimistic versions, and audit logging. The unique plot/year/season constraint protects simultaneous first entries. Missing crop records appear as Not recorded, never as fallow or an inferred crop from assistance/harvest data.

The October 8 planted-section follow-up adds nullable `planted_areas` JSON through an explicitly targeted additive migration. The October 9 UI follow-up, deployed in runtime `b2bc46b`, uses a three-part season/map/save workspace, contextual drawing controls, optional disclosures and a sticky save bar. The Farmers map now opens that editor in an in-page native dialog; its server-authorized modal response and modal-only JSON save keep the map visible while preserving the standalone route as a fallback. Deploy `public/css/planted-area-editor.css`, `public/css/parcel-crop-modal.css`, the editor/workspace scripts and both seasonal views together; preserve all form/version hooks. The current local follow-up automatically loads saved crop drawings and icons across loaded parcels above white parcel bases in every scope. The editor return link preserves municipality/farmer/year/season; query context is validated client-side and all record reads retain server scope. Clearing selection keeps saved crop drawings and icons visible. Crop badges use `crop-area-badges.js` with static illustrated SVGs, bounded interior anchors and finite reduced-motion-aware selection animation. Load it before editor/workspace scripts; 3D labels use a direct-child SVG template and bounded authorized parcel batches. Preserve crop boundaries and scope. The shared `map-drawing-guide.js` shows a green first numbered corner and connected numbered draft dots in the crop editor and shared parcel workspace. Load it before both scripts; guide overlays are display-only and clean up on undo/finish/cancel. New parcel clicks may continue beyond four corners, while existing parcel edits keep edge insertion and selected-corner movement. Legacy enclosed-area drafts explicitly initialize their first ring with `Polygon.setPath(new MVCArray())`; freehand crop-line drafts initialize an empty `Polyline` path before points are added. Staff draw up to 8 crop marks (50 points each) inside a saved parcel, with crop, name and optional variety. New freehand line marks are visual only and do not calculate hectares; existing enclosed polygon areas retain computed approximate hectares. `PlantedCropAreas` validates full geometry without simplification, inclusive parcel containment, non-overlap, and computed approximate hectares. Parent boundaries above 1,000 points require review for this editor; stored parcels are never reduced or changed. Parent and season version tokens prevent stale writes. The crop summary derives from the sections, with Mixed crops for several crop types. Audit events retain counts/crop names without duplicating section coordinates. A scoped `farm-plots.planted-area-layer` endpoint serves at most 20 authorized plots per request under the independent named `planted-crop-layer` 30/minute account limit; the broad crop classifier omits coordinates. The map discovers drawings from loaded parcel metadata and loads every matching plot in sequential batches. It renders crop marks across owners within the account scope, reuses overlays on camera changes, and briefly highlights a chosen section while honoring reduced motion. Invalidated sections after parcel edits are hidden and labeled for review. Old classification-only rows and APIs remain compatible. This feature deployed in runtime `571a408` on October 8, 2026; the in-page modal follow-up is currently local until explicitly deployed; see `docs/PLANTED_CROP_AREAS.md`.

`GET /farm-plots/crop-layer` returns classifications only for authorized requested parcels, capped at 200 IDs per request. `public/js/parcel-crop-layer.js` batches requests, ignores stale responses, supports crop filtering and a labeled count legend, and exposes loading/error/retry states with safe guidance. `farmers-maps.js` reuses existing overlays and keeps parcel bases white while crop icons and separate sections retain their colors. Stored parcel colors, geometry, hectares, editing and exports remain unchanged. Counts describe loaded parcels, not planted hectares or all municipal land. The original classification feature used an additive migration; the pending white-parcel/whole-map follow-up requires none. Release its combined bundle above and mirror changed scripts to both Hostinger public directories. See `docs/SEASONAL_PARCEL_CROPS.md` for usage, verification, and deployment order.

- retrieve all visible parcels or one accessible farmer's parcels as JSON;
- draw and save polygon boundaries for the selected farmer;
- rename, recolor, reshape, and delete saved polygons;
- calculate centroid and approximate spherical area in hectares on the server;
- show saved parcels, mapping totals, fit/reset controls, and farmer details in the Google Maps workspace without placing centroid pins over parcel boundaries;
- identify a parcel's farmer, FFRS, location, name, and area in a compact hover card; clicking a polygon isolates that farmer's parcels until the user chooses the in-map All Parcels reset;
- for provincial and super-admin users, pass the selected municipality to the all-plots endpoint so the map never mixes parcel boundaries from other municipalities;
- import KML/KMZ in the browser for a selected farmer and save each parsed polygon through the authorized plot endpoint;
- bulk-import server-side KML/XML placemarks for one selected municipality;
- match server-side imports only against farmers in that municipality using parcel codes and unambiguous name/location strategies; shared-surname matches fail closed for review instead of selecting the first database row;
- preserve/import KML style colors when possible;
- export/print a parcel information sheet and downloadable PNG from the browser.

Satellite plot images are fetched by the authorized `farm-plots.static-map`
endpoint and returned from the application origin. Do not revert exports to a
direct `maps.googleapis.com` canvas image: the cross-origin response taints the
canvas and forces the coordinate-grid fallback.

The server-side bulk-import form currently validates KML/XML only. Browser-side selected-farmer import supports KML and KMZ through JSZip.

Saved parcel actions also offer authorized Sentinel-2 monitoring through Copernicus Data Space. The view supports a date range of up to 31 days, cloud-masked NDVI and true-color images, and daily clear-pixel summaries. The Farmers map action is labeled **Satellite field check** and opens an accessible in-page modal; the modal uses a three-step flow (find a picture, look at the parcel, understand the result), plain labels, a simple colour guide, expandable search/measurement details, and a full-page fallback. Explain NDVI as a vegetation greenness signal for field-check planning; it does not establish crop type, disease, yield, ownership or assistance eligibility. Keep no-data states reassuring and actionable: a cloudy or incomplete image is not evidence of crop damage.

Plot actions authorize either the owning `Farmer` or the `FarmPlot`. Municipal users cannot retrieve all provincial plots, open a foreign farmer, add a plot to a foreign farmer, or mutate a plot owned by another municipality.

### 5.4 Public QR land verification

Route: `GET /land/{40-character-token}` (`farmers.public-land`), throttled to 60 requests per minute.

Each farmer receives a random `public_map_token` on creation; the migration backfills existing farmers. The token is hidden from normal model serialization and is embedded only in the generated QR URL.

The public page uses Google Maps JavaScript API with hybrid satellite imagery and provides a read-only interactive map with pan, zoom, map-type switching, parcel selection, parcel area, declared area, registry ID, farmer name, and location. It deliberately excludes contact details, birth date, account data, distribution records, and other internal data. Responses disable indexing, caching, and MIME sniffing. The referrer policy is `strict-origin-when-cross-origin` so Google receives only the application origin needed to validate the website-restricted browser key; the random public token and path are not sent cross-origin.

Changing or exposing this page requires a privacy review. Do not replace the token with a sequential farmer ID.

### 5.5 Agriculture and fisheries assistance

Primary model/table: `RiceSeedDistribution` / `rice_seed_distributions`

The historical table name remains `rice_seed_distributions`, but the module now represents both agricultural and fisheries assistance. The assistance sector is derived from `input_category`; do not create a second uncoordinated distribution table merely to separate fisheries records.

Functions:

- create, edit, delete, search, filter, paginate, import, and CSV-export releases;
- link each release to a farmer and copy a farmer identity/location snapshot into the distribution record;
- support rice seed, corn seed, vegetable seed, fertilizer/abono, soil amendment, and other farm-input categories;
- support fish fingerlings, fish feed, fishing gear, aquaculture inputs, and other fisheries-assistance categories;
- support quantities in kg, sacks, packs, grams, liters, milliliters, bottles, pieces, sets, rolls, boxes, or bundles;
- suggest tilapia, hito/catfish, bangus, and carp fingerlings plus common feeds and fishing equipment while allowing a custom item/species/variety name;
- require fingerling releases to use the `piece` unit so provincial and municipal fingerling counts remain valid;
- retain NRP fields such as claimed area/seed, lot series, crop establishment, sowing label, harvested area, production bags, planted variety, and seed class;
- filter by text, identity fields, municipality, assistance sector, category, gender, eligibility flags, numeric ranges, and date ranges;
- display filtered KPIs and charts for monthly releases, item/category mix, fisheries records, fingerlings issued, locations, gender, age, eligibility, establishment method, yield variety, seed class, and area by municipality;
- import an `NRP DISTRIBUTION` Excel sheet, match farmers by FFRS/RSBSA inside the selected municipality, and update/create release rows;
- validate imported text against the existing database column lengths through `RiceSeedImportValidation` before saving each row. Oversized values produce an Excel-row/column message without exposing cell contents; the import transaction rolls back all earlier inserts and updates. Lot Series supports up to 10,000 characters through `RiceSeedDistribution::LOT_SERIES_MAX_LENGTH`; seed varieties and sowing labels retain their 120-character limits. Apply only the reviewed `2026_10_04_000100_expand_rice_seed_lot_series.php` migration to expand Lot Series to TEXT while preserving its charset/collation and existing values; rollback refuses to truncate longer references. Restrict the reader to genuine XLS/XLSX workbooks and return a safe validation message for unreadable files. See `docs/RICE_SEED_IMPORT_VALIDATION.md` for the October 4 production diagnosis and verified long-reference deployment in runtime `77a1e41`;
- stream filtered CSV exports in chunks.

Only rows whose `quantity_unit` is empty or `kg` are included in kilogram totals. Do not add fingerlings, pieces, sacks, bottles, or liters directly to kilogram aggregates. Fisheries KPIs count `fish_fingerlings` only when the unit is `piece`.

`StoreRiceSeedDistributionRequest::SEED_CLASSES` offers Certified, Registered and Not Specified. Imported releases also hold establishment methods and seed classes the form has never offered, such as `Direct seeded`; the request keeps the value already stored on the record being edited acceptable, and the controller adds it to the select, so a legacy record stays editable instead of failing validation on a field nobody touched. Do not remove a stored value from the accepted list without checking the real data first.

#### 5.5.1 Rice Seed Distribution Sheet

Season values are stored as the short codes in `RiceDistributionBatch::SEASONS` (`dry`, `wet`) and displayed through their labels; `SEASON_ABBREVIATIONS` turns them into the printed band, so a heading reads "2025 DS" from stored data and is never hardcoded. A planting season is required; a harvest season is deliberately separate and stays empty until a harvest is reported, and is never inferred from the planting season.

Three columns must not be confused with older ones that look similar. `registered_rice_area_ha` is the area registered for rice and is **not** `farm_area_ha`, which is the farmer's total farm area. `seed_bag_kg` is the weight of a seed bag and is **not** `avg_weight_per_bag_kg`, which the Production monitoring section records as the harvest bag weight. Total released kilograms are derived from `seed_bags * seed_bag_kg` into the existing `kgs_received`; there is no second total, and a batch never re-counts a release.

`consent_status` defaults to `unrecorded` so an unknown answer stays unknown rather than becoming a No. `batch_id` is nullable and every existing release remains fully usable without a sheet.

Primary model/table: `RiceDistributionBatch` / `rice_distribution_batches`

Routes: `rice-distribution-batches.*`, including `rice-distribution-batches.sheet` and `rice-distribution-batches.export`.

A sheet groups existing assistance releases for one programme reference and planting season so a municipal office can print, sign and file them. It stores no released quantity of its own; every printed total is aggregated from the grouped release rows, so the sheet and the module's kilogram figures cannot disagree.

Functions:

- create, edit, delete, search, and paginate municipality-owned sheets carrying a reference, planting season/year, optional harvest season/year, an optional default seed-bag weight, and notes;
- attach a release to a sheet through the nullable `rice_seed_distributions.batch_id`; releases recorded before sheets existed keep a null batch and stay fully editable;
- record the sheet fields on each release: `registered_rice_area_ha` (declared rice area, separate from the total `farm_area_ha`), `seed_bags`, `seed_bag_kg` (seed bag weight, separate from the harvest `avg_weight_per_bag_kg`), explicit `harvest_season`/`harvest_year`, `consent_status`, `kp_kits_received`, and `representative_name`;
- derive the released total from `seed_bags * seed_bag_kg` in `App\Modules\Agriculture\Application\SeedReleaseQuantity` and store it in the existing `kgs_received` column — never add a second total column;
- render the sheet on screen and as a wide grouped `.xlsx` workbook with merged season headings, a header block repeated on every printed page, a printed totals row, and a blank signature column.

`consent_status` is exactly `unrecorded`, `yes` or `no` and defaults to `unrecorded`. A consent that was never asked must stay unrecorded; do not read it as a refusal or as agreement, and do not backfill it.

Season headings are always built from the stored season and year through `RiceDistributionBatch::seasonHeading()`. Never hardcode a season such as "2025 DS", and never infer the harvest season from the planting season or from today's date.

`App\Modules\Agriculture\Application\RiceSeedDistributionSheet` owns the sheet's meaning — titles, column groups, row values, the filtered release query and the aggregated totals — and is shared by the screen and the export, so the two cannot disagree. `App\Modules\Agriculture\Application\RiceSeedDistributionSheetWorkbook` only draws the worksheet, and writes every title, heading, label and value through `App\Support\CsvExport::value()` as an explicit string so a stored value cannot execute as a spreadsheet formula. That stores figures as text, which suits a sheet that is printed and signed. Workbook exports are capped at `RiceSeedDistributionSheetWorkbook::MAX_ROWS` (5000) because PhpSpreadsheet holds the whole workbook in memory; a larger scope is directed to the streaming CSV export.

Deleting a sheet is refused while it still groups releases, re-checked inside the row lock. Sheet exports are audited with `exported`, and create/update/delete flow through `AuditModelObserver` under the `Assistance distributions` module.

### Assistance coverage map

`GET /assistance-coverage` (`assistance-coverage.index`) is a read-only planning
report linked from Agriculture & Fisheries. It authorizes `viewAny` on
`RiceSeedDistribution` before validating filters through `AssistanceCoverageRequest`.
`App\Modules\Agriculture\Application\AssistanceCoverage` applies `MunicipalityAccess` and active province/
municipality scope before aggregation, program suggestions, and boundary access.
System Owner can switch province or independent-city scope; other accounts retain
their assigned scope and veterinary accounts remain excluded.

Filters cover municipality, assistance type, exact program/sheet reference, and
explicit planting year/dry-or-wet season. Program and period currently come only
from same-municipality rice sheets attached to rice releases. Dates, harvest
periods, and parcel crops are never substituted. All seasons with a blank year
includes unclassified releases; Not recorded selects incomplete/invalid planting
periods across all years. The interface discloses this limitation for non-rice and
legacy releases. Counts separate release transactions and distinct valid linked
farmer records; quantities stay separate by recognized unit. Unlinked farmers and
incomplete quantities are disclosed, and zero releases do not imply an unserved
or ineligible population. No coverage percentage is invented.

The table is server-rendered. The optional Google 2D map loads active municipality
polygons through `GET /assistance-coverage/boundaries`, accepting at most 10 IDs
per request (60 requests/minute). Missing, duplicate, or oversized boundaries stay
in the table; no individual parcel colors are changed because releases have no
explicit parcel link. Reports show at most 250 municipalities, with truncation
disclosed, and 200 reference suggestions while accepting an exact typed reference.
Public assets are `public/css/assistance-coverage.css` and
`public/js/assistance-coverage.js`; mirror them in both Hostinger public directories
before rebuilding views. No migration, new configuration, export, or write
workflow is introduced. See `docs/ASSISTANCE_COVERAGE_MAP.md`.

### 5.5.2 Harvest records

Primary model/table: `HarvestRecord` / `harvest_records`

What was actually harvested, as a record in its own right rather than a field on an
assistance release: a farmer who planted their own seed still has a harvest, and a
harvest of corn or tilapia is not a property of a rice seed hand-out. Nine
commodities and six units, both model constants. This is what the dashboard's
production-by-commodity report reads.

Two ways a harvest gets here:

- **Projected from an assistance release.** The Rice Seed Distribution Sheet already
  has a production section staff fill in on paper. `App\Modules\Agriculture\Application\HarvestFromRelease`
  writes the matching harvest whenever a release is saved, updated or imported, and
  removes it when the production fields are cleared. A unique index on
  `harvest_records.rice_seed_distribution_id` keeps that a projection rather than an
  accumulating copy. `php artisan harvests:backfill-from-releases` reaches releases
  recorded before the wiring existed (`--dry-run` supported, safe to repeat).
- **Entered directly**, for every commodity no seed sheet covers.

A projected record is **read-only in this module**. The release owns its figures and
rewrites them on every save, so editing the harvest here would be silently discarded
by the next save of the sheet. `HarvestRecordPolicy` overrides `update` and `delete`
to refuse a record whose `rice_seed_distribution_id` is set; the list links to the
release instead. This is enforcement, not a hidden button.

Other rules:

- The farmer decides the owning municipality when one is named; a submitted
  `municipality_id` is only consulted when there is no farmer, and then through
  `resolveForWrite`. A farmer outside the account's scope is refused by the form
  request, and a parcel belonging to a different farmer is refused with it.
- A harvest may have no farmer. A municipality reporting a season's corn has a real
  figure and no single farmer to attach it to.
- Quantities are **never summed across units**. The list totals per unit and the
  chart draws one series per commodity-and-unit pair.
- A harvest date must fall within one year of the reported harvest year, because the
  year is what the production report groups by.
- The CSV export is audited with its filters and row count and is bounded by a fixed
  maximum id, like the machinery export.

### 5.5.3 Shared beneficiary picker

`App\Modules\Farmers\Application\FarmerPicker`, `partials/farmer-picker.blade.php`,
`public/js/farmer-picker.js`, endpoint `farmers.picker`.

Both the assistance form and the harvest form choose a farmer. Both used to
serialise every farmer the account could see into a `<select>` — for Ramos's 1,546
beneficiaries that was 723,889 bytes on the assistance form and 299,292 on the
harvest form, on every load. They now render only the farmer already chosen and
search the registry on the server: 130,563 and 98,986 bytes.

- `FarmerPicker::option()` builds the option shape for both the JSON endpoint and
  the Blade partial, for the same reason `mapFarmerPayload` is shared with the map:
  an option rendered on page load must describe a farmer identically to the same
  option fetched a second later. A test asserts the two agree.
- The **profile block is opt-in** (`?profile=1`). The assistance form shows a
  beneficiary preview and needs a contact number and eligibility flags; the harvest
  form shows a name and is not sent them.
- `farmers.picker` is deliberately **separate from `farmers.lookup`**, which serves
  the parcel map and returns the fields the map draws and only those. Widening the
  map's payload to serve a form would put personal data on the map endpoint.
- Municipality scope is applied before the search term. A submitted
  `municipality_id` only ever narrows what scope already allows.
- The JS keeps the `<select>`'s own dataset describing the current selection, which
  is how the assistance form's preview reads the chosen beneficiary without knowing
  where the option came from. It also clears a selection the newly chosen
  municipality does not hold, and refuses to search at all until a provincial
  account has chosen one.
- `?browse=1` renders the whole registry the old way. It is the escape hatch for an
  operator who would rather scroll, and for a browser not running the picker.

### 5.6 Animal-health services

Primary model/table: `AntiRabiesVaccination` / `anti_rabies_vaccinations`

The historical model, table, route names, and `vaccination_date` column remain for compatibility, but the module now covers municipal animal-health work across pets, livestock, poultry, and other farm animals.

Functions:

- create, edit, delete, search, filter, and paginate vaccination, deworming, vitamins/supplementation, and treatment records;
- the create form accepts up to 20 animal/group rows for one owner and municipality (for example 2 dogs and 1 cow), with independent species, counts, medicines, service types, dates and optional details. `StoreAnimalHealthServicesRequest` and shared `AnimalHealthServiceRules` validate before `RecordAnimalHealthServices` saves existing per-row models atomically with their normal audits. Counts describe animals served, not an inventory. Existing flat submissions and single-record optimistic edits stay compatible. `animal-health-services.js` adds/removes rows and retrieves prior animals without copying medicines. Owner lookup returns counts from at most the latest 200 services and labels partial history; its municipality scope is unchanged. This October 8 follow-up deployed in runtime `571a408` with existing service records preserved. See `docs/ANIMAL_HEALTH_MULTIPLE_ANIMALS.md`;
- store owner/raiser name, barangay, optional birthday, animal species, optional breed/name/color, and the number of animals served;
- support dogs, cats, cattle, carabao, goats, sheep, swine, chickens, ducks, turkeys, horses, rabbits, and other farm animals;
- record the product/medicine/treatment, dosage, administration route, diagnosis/reason, service notes, administering staff, service date, and next follow-up date;
- preserve legacy anti-rabies submissions by defaulting missing generalized fields to vaccination, Anti-rabies vaccine, and one animal;
- look up an existing owner within one municipality and return owner details plus distinct prior animals or groups;
- filter by municipality, service type, species, owner/animal/product/diagnosis text, barangay, and optional year;
- report total services, animals served, owners, animal profiles/groups, service mix, species coverage, latest service, monthly/year activity, barangays, breeds, and owner-age charts.

The owner lookup uses write-scope resolution because it populates an entry form; province-wide agriculture and veterinary users must select a municipality before using it. `provincial_vet` accounts can list, create, update, and delete Animal Health records across municipalities in their assigned province but cannot open any other operational module. The deployed shared Assistant endpoint permits Animal Health workflow help and local service reports only. All records retain the same municipality policies, optimistic record-version checks, and mutation locks as the original anti-rabies module.

### 5.7 Farmers' cooperatives

Primary model/table: `FarmersCooperative` / `farmers_cooperatives`

Pivot table: `cooperative_farmer`

Functions:

- create, edit, delete, search, filter, sort, and paginate cooperatives;
- store name, chairperson, contact number, address, and description;
- show total cooperatives, total members, populated cooperatives, empty cooperatives, and machinery count;
- assign or synchronize farmers from the cooperative's municipality only;
- prevent moving a cooperative to another municipality while it has assigned farmers;
- audit membership changes separately with before/after farmer IDs and member counts;
- export a formatted `.xlsx` workbook of assigned farmers.

Resource routes explicitly use `{farmersCooperative}` so Laravel route-model binding matches controller signatures.

### 5.8 Agricultural machinery inventory

Primary model/table: `AgriculturalMachinery` / `agricultural_machineries`

Functions:

- create, edit, delete, search, filter, sort, paginate, and CSV-export equipment;
- provide quick operational views for available, in-use, attention, repair, and unassigned assets, with less-used controls inside an advanced-filter panel;
- assign each asset to either a farmer or a cooperative in the same municipality;
- enforce municipality-unique asset codes;
- track category, brand, model, serial number, acquisition year/date/source/cost, condition, availability, location, service hours, maintenance dates, and notes;
- report total/available/in-use assets, holder type, total acquisition value, category/condition charts, and a maintenance queue;
- mark equipment for attention when it is under maintenance, needs repair, is unserviceable, or has maintenance due within 30 days;
- provide a municipality-scoped JSON holder lookup for dynamic forms;
- use responsive asset cards on smaller screens and a guided create/edit form with optional acquisition/notes sections, live assignment feedback, and maintenance-date warnings;
- audit CSV exports and normal model changes.

The current form requires a farmer or cooperative holder even though legacy/unassigned assets can still be listed and filtered.

### 5.9 Backup Folder

Primary model/table: `BackupFile` / `backup_files`

This is a protected file repository, not an automated database-backup scheduler.

Functions:

- upload one or more files up to 50 MB each to private local storage, refusing markup and executable extensions such as `.html`, `.svg`, `.js`, `.php`, and `.exe`;
- restrict the destination folder to letters, numbers, spaces, dashes, underscores, and `/`, so an uploaded path cannot climb out of the backups directory;
- assign every uploaded file to a municipality and record uploader, folder, notes, size, SHA-256 hash, and the MIME type detected from the file itself rather than the type claimed by the uploading browser;
- search by filename/folder/notes/hash with contains, starts-with, ends-with, or exact modes;
- filter by municipality, folder, uploader, extension, date, and size;
- sort and display filtered file/folder/hash totals;
- authorize preview, inline streaming, download, edit, and deletion;
- stream a stored file inline only when its extension is on the module's allow-list of inert types (PDF, common images, audio, video, and text formats served as `text/plain`); everything else, including records saved before that rule existed, is sent as an attachment with `application/octet-stream`, so a stored file cannot execute script in the application's origin;
- preview PDFs, images, text, spreadsheets, and supported document formats in the browser;
- edit text-like files and `.xlsx` files in place, then recompute file size and SHA-256;
- physically delete the stored file when its database record is deleted.

System Owners and Super Admins are intentionally denied this module. Other authorized operational roles receive the normal province/municipality scope described above.

### 5.10 User management

Primary model/table: `User` / `users`

Routes: `admins.*`

Functions:

- list, search, filter, paginate, create, edit, activate/deactivate, change role, reset password, and delete accounts;
- hash every new or changed password with Laravel `Hash`;
- require at least 12 characters and refuse passwords found in a known breach corpus, using Laravel's k-anonymous `uncompromised()` check. `AppServiceProvider` binds that verifier with a three-second timeout, and an unreachable service is treated as "not breached" so an office without connectivity can still create accounts. Composition rules are deliberately not used; length and the breach check are the controls;
- require password confirmation in account forms;
- require an active municipality for municipal roles and clear `municipality_id` for provincial roles;
- let province Super Admins create `provincial_vet` accounts assigned to their province without a municipality; these accounts are restricted to province-wide Animal Health routes and policies;
- permit only one active municipal head per municipality;
- prevent self-deletion and deletion of any System Owner; only the System Owner may delete a Super Admin;
- let municipal heads manage only municipal-staff accounts in their municipality;
- let province Super Admins manage only provincial and municipal staff in their province, with profile-only edits to their own account;
- let the System Owner create, assign, activate, edit, or delete province Super Admins and lower roles, while preventing own privilege changes and all System Owner deletion/creation in the web UI;
- let the System Owner manage Regional Heads; Regional Heads manage provincial Super Admins/lower accounts only in their assigned region. Regional assignment appears only for that role and self-assignment stays fixed. Normal password validation remains unchanged; explicit private initial provisioning is not a reusable validation bypass;
- require a new password when activating an inactive Super Admin or Regional Head;
- reauthorize the freshly locked manager and target inside account mutations before saving.

Passwords are one-way hashes and cannot be retrieved. Developers may reset a password, but must never attempt to display existing passwords or store plaintext credentials.

### 5.11 Audit trail

Primary model/table: `AuditLog` / `audit_logs`

System Owner and province-scoped Super Admin functions:

- view activity totals, today's activity, seven-day activity, and security/deletion alerts;
- search/filter by event, module, municipality, actor, and date range;
- inspect request context and before/after values;
- export the same filtered scope to CSV using a stable maximum audit ID.

Audit timestamps are stored in UTC and displayed in `APP_DISPLAY_TIMEZONE` through `App\Support\LocalTime`. Audit date filters are interpreted as local Philippine calendar days and converted to UTC query boundaries. Keep `config('app.timezone')` set to UTC; changing the storage timezone would reinterpret existing records and mix timestamp conventions.

`AuditModelObserver` records created, updated, and deleted events for machinery, farmers, plots, distributions, animal-health services, cooperatives, backups, users, and municipalities. Authentication, exports, and cooperative membership changes add explicit events through `App\Support\AuditTrail`.

A new event name must be added to `AuditLog::EVENT_LABELS`, to the tone match in `getEventToneAttribute()`, to the alert list in `AuditLogController`, and to `$eventOrder` in `resources/views/audit_logs/index.blade.php`. Otherwise the audit screen shows the raw key, the entry is not coloured as an alert, and the alert total silently undercounts. The authentication events are `login`, `logout`, `session_timeout`, `login_failed`, `login_blocked`, `login_throttled`, and `login_failures_suppressed`.

Audit failures are reported but do not interrupt the user's main operation. Passwords, tokens, secrets, remember tokens, farmer public tokens, profile-photo paths, and other protected fields are removed from persisted before/after values. Preserve this behavior.

### 5.12 Geocoding and API endpoints

- `GET /api/geocode?q=...` is authenticated, limited to 30 requests/minute, calls Nominatim with an identifying user agent, and caches results for 12 hours.
- `GET /api/user` is Laravel's Sanctum-authenticated current-user endpoint.

Do not expose the Nominatim proxy anonymously or remove its throttle/cache without reviewing provider usage requirements.

### 5.13 Weather and agricultural advisories

Primary routes: authenticated `GET /farmers/weather-summary` (`farmers.weather-summary`) and throttled `POST /farmers/weather-summary/refresh` (`farmers.weather-refresh`). The legacy `/weather-advisories` route now redirects into the Parcel Map with its embedded drawer open.

Functions:

- retrieve a seven-day municipality forecast from Open-Meteo without exposing a browser API key;
- cache each municipality forecast for 30 minutes and retain a configurable last-known forecast for provider outages;
- lazy-load an in-map drawer with current temperature, apparent temperature, humidity, wind, seven-day rainfall, peak rain probability, peak wind gust, advisories, and a three-day outlook;
- generate transparent threshold-based farm guidance for heavy rainfall, high rain probability, strong wind, heat, and irrigation review;
- let provincial users select any active municipality while locking municipal users to their assigned municipality;
- provide direct links to PAGASA weather, tropical cyclone, flood, and agri-weather pages for official bulletins;
- follow the municipality of the currently selected map farmer and expose the drawer through Parcel Map controls and existing weather links without navigating to another page.

The municipality coordinates in `config/weather.php` are town-center forecast reference points. They are not surveyed parcel coordinates. Open-Meteo guidance must never be presented as an official typhoon, rainfall, thunderstorm, or flood warning; PAGASA and local disaster-risk authorities remain the official sources. Forecast refreshes use an atomic cache lock and recheck the cache after waiting so simultaneous dashboard requests do not create an outbound-request stampede.

### 5.14 Concurrent-use and write synchronization

All authenticated state-changing routes run through `SynchronizeMutatingRequests`. It serializes mutations from the same account to protect session and flash state, then obtains a shared record lock so two different staff accounts cannot mutate the same route-bound model at the same time. Creates and imports without a bound model are grouped by municipality when possible. Lock timeouts return HTTP 409 for JSON requests and a retry message for normal forms.

Normal edit forms for farmers, input releases, vaccinations, cooperatives, machinery, user accounts, and cooperative membership carry an HMAC record-version token. `App\Support\ConcurrentWrite` reloads the row with `SELECT ... FOR UPDATE` inside a retried database transaction and rejects a stale token instead of silently overwriting another staff member's newer values. Farm-plot JSON updates/deletes and editable Backup Folder files use the same optimistic check. Immediate index-page deletions re-fetch and lock the current row before changing dependencies. Browser forms also suppress rapid duplicate submissions.

Create operations and multi-record mutations use retried transactions where the workflow is database-atomic. Large seed/input and machinery CSV exports use bounded chunks and a stable maximum ID rather than loading the complete result into PHP memory. Exported spreadsheet values are guarded against CSV formula injection.

The lock mechanism requires an atomic shared cache store. The file cache is suitable for one Hostinger server when every PHP worker sees the same filesystem. Use Redis (recommended) or another shared atomic-lock store before running more than one application server; otherwise locks on separate servers cannot coordinate.

### 5.15 Municipality geofences

Ramos has nine read-only barangay planning references; the Baguio update adds
129 under its separate Baguio City supervision scope, loaded on selection through
authenticated/throttled `GET /municipality-boundaries/barangays`.
`BarangayBoundaryController` authorizes the existing view policy and scopes the
municipality before `BarangayBoundaryReferences` reads its private, checksum-verified
GeoJSON. Identity uses the supervising-province relationship, never the legacy
province string. `public/js/barangay-boundaries.js` provides toggle, highlight/focus,
labels, source notes, abort/stale-response guards, timeout/retry and one-payload
caching. References hide during municipality editing. This layer does not alter
ownership, official boundaries, parcel validation or snapshot exports. No migration
is needed. Deploy both map scripts before views; preserve the GeoJSON's LF endings.
Sources and verification: `docs/RAMOS_BARANGAY_BOUNDARIES.md` and
`docs/BAGUIO_BARANGAY_BOUNDARIES.md`. The Baguio update was deployed to Hostinger
September 21, 2026 in `a751355`. Its 129 PSGC codes match PSA; its pinned file remains
under the existing 100 KB cap. Group combined source queries before applying scope,
and use server-provided location labels in popups rather than hard-coded Ramos text.

Primary model/table: `MunicipalityBoundary` / `municipality_boundaries`

Routes: `municipality-boundaries.*`

Functions:

- provide a Google Maps boundary workspace with municipality search and selection for province-wide users; municipal accounts open only their assigned workspace, without the municipality finder or province-wide summary controls, and fit/reset stays within their own boundary and parcels;
- allow all agriculture roles to view boundaries within their normal municipality scope while reserving draw, import, edit, activate, and archive actions for the System Owner or a Super Admin assigned to that municipality’s province;
- persist each boundary's hex color and `fill_opacity` (0–1, two decimal places, default 0.20); the Geofence appearance panel provides a color picker, a keyboard-accessible 0–100% opacity slider, Save color & opacity, and Discard changes; preview affects only the selected active boundary or draft, and failed saves preserve the preview with a visible error;
- keep the same stored color and fill opacity in the municipality workspace and Farmers 3D parcel map; an already open Farmers page needs a reload after a style save; outlines remain visible at zero fill, and existing parcel colors and snapshot export styling remain unchanged;
- show subtle municipality labels in both maps, using `GeoGeometry::labelPosition()` and its existing interior-point calculation to avoid holes and water between islands; the 3D labels hide when zoomed far out or the geofence layer is hidden and use optional collision handling;
- retain saved opacity during geometry editing (new drawings default to 20%), disable the separate appearance controls until editing ends, and suppress the edited boundary's saved fill so two fills do not blend;
- display active official boundaries beneath farm parcels in the Farmers 3D map, with a visibility toggle and municipality-aware camera fitting; municipal users receive only their assigned boundary, while province-wide users receive boundaries from the selected workspace scope;
- draw Polygon boundaries in the browser or import Polygon/MultiPolygon KML, KMZ, GeoJSON, JSON, and XML files;
- normalize coordinates, close rings, reject invalid ranges, reject self-intersections and invalid holes, safely simplify oversized geometry, and reject files above the configured hard vertex limit;
- scale segment-orientation tolerance by edge length so dense survey vertices do not produce false self-intersection errors; genuine crossings, invalid holes, and rings below one square metre remain rejected;
- retain draft and archived history while permitting one active official boundary per municipality through synchronized, transaction-backed replacement;
- calculate area, centroid, vertex count, and indexed bounding-box columns for fast overlap candidate selection on MySQL/MariaDB and SQLite-compatible tests;
- detect overlap with another municipality's active boundary before saving or activation;
- classify every existing parcel as inside, near the boundary, crossing the boundary, outside, invalid, or unconfigured and provide a field-review list;
- download a map-only municipality snapshot containing the active boundary and all municipality-owned parcels; parcels outside remain visible as white polygons with warning outlines, while report titles, summaries, legends, review text, and footers are omitted;
- obtain the satellite base through an authenticated, throttled, same-origin Google Static Maps proxy, mask the image so land outside the official boundary remains white, and preserve Google's complete attribution strip in the exported PNG;

- validate all new, edited, browser-imported, and server-imported farm parcels: completely outside or invalid parcels are blocked, while crossing and near-boundary parcels are saved with a visible review warning;
- cache the active municipality boundary used by parcel writes and clear it after boundary changes;
- use HMAC record versions and municipality-level mutation locks so drawing and import cannot create competing active boundaries;
- record explicit audit events for drawing, import, update, activation, archival, automatic replacement, and completed municipality snapshot downloads using metadata instead of storing full GeoJSON in the audit log.

Overlap containment uses a verified interior point: a concave polygon centroid may lie in a neighbouring municipality or in a hole. The scanline fallback preserves identical/contained concave geometry checks without changing source coordinates or tolerances.

`App\Support\GeoGeometry` is the authoritative geometry implementation and `App\Modules\Land\Application\MunicipalityBoundaryGuard` is the farm-plot enforcement boundary. `App\Support\PointInPolygon` answers only whether one point is inside a saved polygon and stays separate because the `GeoGeometry.php` file hash is part of the saved satellite-history key. Do not copy point-in-polygon or overlap logic into controllers or JavaScript. A missing active boundary does not block existing parcel work; the review workspace reports those parcels as unconfigured until the Super Admin activates an official boundary.

The boundary editor preserves full source precision for untouched vertices and does not round edited coordinates before saving. Rounding a shared border independently can create false overlaps. Name/color-only edits omit geometry; the controller preserves geometry and its measurements when unchanged, while changed shapes require normal confirmation and overlap checks after the record-version check. Regression commands: `node --test tests/JavaScript/municipality-boundary-editor.test.cjs` and the isolated `MunicipalityGeofenceTest` / `ProvinceAccessIsolationTest` suites.

The appearance-only `PATCH /municipality-boundaries/{boundary}/style` route uses the existing authentication, account scope, synchronized-write middleware, update policy and `ConcurrentWrite` version check. It accepts only color, opacity and record version, rejects archived boundaries, and audits changes without geometry. This works for MultiPolygon boundaries whose shapes the browser cannot edit. Apply the additive `2026_09_21_000100_add_fill_opacity_to_municipality_boundaries.php` migration before the new map queries. Load `public/js/geofence-style.js` before both map scripts and mirror assets to both Hostinger public directories.

`geofences:region-two-white` previews the explicit 93 Region II geographic municipality/city scopes; `--apply --actor=ID` requires an active System Owner, verified coverage, an all-or-nothing transaction and attributed audits. It changes active boundary styles to white at 20%, preserves geometry, other boundaries, accounts and regional assignments, and is safe to repeat. It was applied locally and deployed to Hostinger on September 21, 2026 in commit 610013d, with 93 styles and all 489 shapes verified. See `docs/GEOFENCE_APPEARANCE_2026_09_21.md` for verification, backup and deployment requirements.

## 6. Route inventory

As of October 11, 2026, the local `php artisan route:list --json` reports 144 routes with no duplicate names:

| Protection | Routes |
| --- | ---: |
| Office authentication, including Sanctum and `assistant.message` | 122 |
| Separate farmer-portal session middleware | 9 |
| Guest/public/framework routes | 13 |

The Assistant is `POST /assistant/message`, with a single conversation, server-resolved canonical help and local read-only records. These counts describe the pending local checkout; production remains at the recorded deployed runtime.

Regenerate the inventory instead of preserving this number if routes change:

```bash
php artisan route:list
```

## 7. Main data relationships

```text
Municipality
├── users
├── municipality_boundaries
├── farmers
│   ├── farm_plots
│   ├── rice_seed_distributions
│   ├── agricultural_machineries
│   └── farmers_cooperatives (many-to-many through cooperative_farmer)
├── rice_seed_distributions
│   └── rice_distribution_batches (optional sheet grouping through batch_id)
├── rice_distribution_batches
├── anti_rabies_vaccinations
├── farmers_cooperatives
│   └── agricultural_machineries
├── agricultural_machineries
└── backup_files

User / Municipality / operational models ──> audit_logs (polymorphic identity fields)
```

Distribution records intentionally keep a farmer snapshot in addition to `farmer_id`, so historical reports remain readable if the farmer profile later changes. `farm_municipality` is also a report snapshot; it must not replace `municipality_id` for authorization.

## 8. Codebase map

- `routes/web.php`: guest, authenticated, public QR, resource, geocoding, and admin routes
- `routes/api.php`: default Sanctum current-user route
- `app/Http/Controllers`: HTTP adapters for request handling, authorization, imports/exports, and responses; reusable business workflows belong in a module's `Application` services
- `app/Models`: fillable fields, casts, relationships, scopes, and role helpers. All Eloquent models stay in `App\Models`, shared by the modules, so persisted audit types, route binding and record-version identities remain stable
- `app/Policies`: record-level and module-level permissions
- `app/Policies/Concerns/AuthorizesMunicipalityRecords.php`: shared operational policy behavior
- `app/Modules/<Module>/Application`: the public business services of the nine modules — `Farmers`, `Land`, `Agriculture`, `AnimalHealth`, `Climate`, `Assistant`, `Reporting`, `LocalGovernment` and `Messaging` (farmer ↔ LGU messages and announcements, local; see `docs/FARMER_LGU_MESSAGING.md`). `Contracts/` holds the narrow cross-module interfaces, and `Infrastructure/` holds provider clients (the weather and CHIRPS clients, the Assistant help agent). See `docs/MODULAR_MONOLITH.md`
- `app/Modules/ModuleMap.php`: the allowlist of cross-module imports and shared Support classes, enforced by `tests/Unit/ModularArchitectureTest.php`. A new cross-module dependency must be declared here
- `app/Providers/ModuleServiceProvider.php`: composition root binding `OfficeRecordReader` to Reporting's `AssistantRecords` and `HarvestSectionGuard` to Land's `CropSectionHarvestGuard`
- `app/Support`: shared platform capabilities only (`ModuleMap::SHARED_SUPPORT`); domain workflows must not accumulate here again
- `app/Support/MunicipalityAccess.php`: shared tenancy scoping and ownership resolution
- `app/Support/AuditTrail.php`: safe audit-event creation and secret filtering
- `app/Support/ConcurrentWrite.php`: record versioning, row locks, retried transactions, and stale-write rejection
- `app/Support/GeoGeometry.php`: GeoJSON normalization, validation, simplification, measurement, overlap, containment, and near-boundary calculations
- `app/Modules/Land/Application/MunicipalityBoundaryGuard.php`: active-boundary lookup and parcel write enforcement
- `app/Modules/Land/Application/MunicipalityBoundaryImporter.php`: KML, KMZ, and GeoJSON boundary parsing
- `app/Platform/Observability` and `app/Providers/UsageMetricsServiceProvider.php`: bounded usage/performance aggregates with no business-module dependencies; `MeasureApplicationUsage` is their global middleware
- `app/Console/Kernel.php`: the scheduled database backup, climate-source refreshes and monthly report archive, run by Hostinger's `schedule:run` cron because no queue worker is used
- `app/Modules/Land/Application/MapQuestionInterpreter.php`, `MapQuestionAnswers.php`, `app/Modules/Climate/Application/ParcelVisitPriority.php`, `app/Http/Controllers/ParcelMapQuestionController.php`, `public/js/parcel-map-assistant.js`: local Ask-the-map and field-visit priority layer (no provider or new satellite calls). See `docs/GIS_MAP_ASSISTANT.md` (local, not deployed)
- `app/Modules/Climate/Application/ParcelBriefing.php`, `app/Modules/Assistant/Application/ParcelCropAdvice.php`, `app/Modules/Assistant/Infrastructure/CropAdviceAgent.php`: the parcel briefing (local) and allowlisted-category OpenAI crop advice on the crop-guidance page. See `docs/PARCEL_AI_BRIEFING.md` (local, not deployed)
- `app/Modules/Assistant/Application/AssistantRecordFocus.php` and `app/Modules/Reporting/Application/RecordReplyText.php`: single-subject record questions and natural local reply wording
- `app/Modules/Reporting/Application/PeriodReports.php` and `PeriodReportBuilder.php`, `app/Models/GeneratedReport.php`, `app/Policies/GeneratedReportPolicy.php`, `app/Http/Controllers/GeneratedReportController.php`: the in-app period report archive (aggregates only, never emailed). The policy rechecks every covered municipality on open; `reports:generate-monthly` is idempotent through `dedupe_key`. See `docs/PERIOD_REPORTS_AND_COMPARISON.md` (local, not deployed)
- `app/Http/Middleware/SecurityHeaders.php`: content-security, framing, referrer, permissions, and transport headers for every response; its source lists must gain any new CDN or provider host added to a Blade view
- `app/Http/Middleware/ResolveLguWebsiteHost.php`: global middleware that serves published LGU websites on their subdomains
- `app/Http/Middleware/SynchronizeMutatingRequests.php`: per-account and per-record/cache mutexes for state-changing requests
- `app/Http/Middleware/SynchronizeAssistantRequests.php`: the bounded Assistant-only coordination used instead of operational write locks on `assistant.message`
- `app/Http/Middleware/EnforceIdleSession.php`: server-side 15-minute inactivity enforcement and timeout auditing
- `app/Http/Middleware/EnsureAccountScope.php`: returns 403 through `User::hasUsableScope()` for inactive accounts, unsupported roles, expired evaluators, or a missing, inactive or inconsistent region/province/municipality assignment
- `app/Http/Middleware/RestrictProvincialVeterinaryAccess.php`: route-level Animal Health-only boundary for `provincial_vet`
- `app/Http/Middleware/RestrictGisEvaluatorAccess.php` and `RestrictVisitorAccess.php`: confine evaluator and visitor accounts to their limited read-only pages
- `app/Http/Middleware/EnsureFarmerPortalSession.php`: farmer-portal session, ownership and idle checks on the separate `farmer` guard
- `app/Observers/AuditModelObserver.php`: automatic model change logging
- `app/Providers/AuthServiceProvider.php`: model/policy registration
- `app/Providers/AppServiceProvider.php`: audit observers and custom pagination views
- `resources/views/layouts/app.blade.php`: shared shell, responsive navigation, and role-aware module links
- `resources/views/partials/operations-ui-styles.blade.php`: shared operational-module design system
- `resources/views/vendor/pagination`: application-wide pagination templates
- `public/js/municipality-boundaries.js`: the geofence workspace script, loaded by `resources/views/municipality_boundaries/index.blade.php`. Extracted from that page for the same reasons as the plotting workspace: it is linted and diffable, and the template compiler cannot swallow part of it. It holds no Blade syntax; server values arrive on `window.__municipalityBoundarySettings`, written by the page, and a new value is added there rather than in the script. `tests/JavaScript/municipality-boundary-editor.test.cjs` reads this file, so moving it again means updating that test.

Map hover and overview rendering: parcel tooltip motion shares one animation-frame update, caches dimensions until content or map size changes, and uses CSS translation without background blur. Stored parcel areas avoid geometry scans on hover. Municipality overview uses one polygon per component; pale casing returns at zoom 13 or when a municipality is selected. Canonical coordinates and access rules are unchanged. See `docs/MAP_HOVER_PERFORMANCE.md` for verification, deployment and remaining payload limits.

The geofence renderer reuses unchanged overlays, culls overview boundaries outside a padded viewport, and draws new groups in cancellable animation-frame batches (at most 12 groups or an eight-millisecond budget per batch). Hidden groups are evicted when the cache exceeds 160; visible groups are never dropped to meet that target. Municipality labels appear at zoom 10 or closer, or for the selected municipality. Map fitting uses cached bounds from canonical geometry, independently of rendered overlays. Search waits 250 ms after typing, aborts superseded requests, and rejects stale responses; retries and successful writes force a fresh municipality payload. Switching boundaries cancels the editor before changing its target. Full source coordinates remain unchanged for editing, validation, and snapshots. The initial HTML still includes all scoped current geometry, and the detail endpoint still classifies all municipality parcels; this is a browser-rendering optimization, not a reduction of those server payloads. See `docs/GEOFENCE_BROWSING_PERFORMANCE.md` and `tests/JavaScript/municipality-boundary-rendering.test.cjs`.

Boundary saves disable duplicate submissions and show a persistent, focusable error inside the editor. Name/color-only changes compare geometry type and coordinates rather than GeoJSON property order, and omit unchanged geometry; active shape edits still require explicit replacement confirmation. HTTP 401/419 and HTML login responses explain that the session needs renewal instead of treating the response as a successful save. Failed saves retain current form values. A response from an older editor cannot close or replace a subsequently opened editor. These behaviors are covered by the rendering and editor JavaScript suites and `MunicipalityGeofenceTest`; see `docs/BOUNDARY_SAVE_FEEDBACK.md`.
- `public/js/farmers-maps.js`: the authenticated plotting workspace script, loaded by `resources/views/farmers/partials/maps-scripts.blade.php`. It is a plain file rather than a Blade template so editors and linters can read it and the template compiler cannot swallow part of it, and it stays a classic script because it shares `var` declarations across what used to be two `<script>` blocks and exports its API to the rest of the page as `window.__*`. Everything the server decides reaches it through the `window.__*` config block in `resources/views/farmers/maps.blade.php`; never reintroduce a Blade directive or `{{ }}` into the script itself. Adding a new server value means adding it to that block.
- `resources/views/farmers/partials/maps-*`: authenticated plotting workspace CSS and the loader for the script above
- `app/Modules/Agriculture/Application/RiceSeedDistributionSheet.php`: Rice Seed Distribution Sheet titles, column groups, row values, filtered release query, and aggregated totals shared by the screen and the export
- `app/Modules/Agriculture/Application/RiceSeedDistributionSheetWorkbook.php`: the printable `.xlsx` writer for that sheet; every cell goes through `CsvExport::value()`
- `app/Modules/Agriculture/Application/SeedReleaseQuantity.php`: the single bags x bag-weight to kilograms rule, stored in the existing `kgs_received` column
- `app/Support/CsvExport.php`: the single spreadsheet-formula guard for CSV exports. It replaced three byte-identical private copies; a new export must use it rather than growing a fourth.
- `resources/views/components/module/field.blade.php`: the `<x-module.field>` form-field component. See DESIGN_SYSTEM.md section 13 for its contract and the list of forms still to migrate.
- `app/Http/Requests`: form requests for the farmer, farm parcel, assistance release, and municipality geofence write endpoints. Each runs its policy in `authorize()`, which Laravel checks before the rules, so an unauthorized account is refused rather than handed a description of the form.
- `database/migrations`: incremental schema changes; see the warning below
- `tests/Feature`: role, municipality isolation, dashboard, QR map, machinery, user-management, and audit coverage
- `tests/Unit`: domain-service and architecture coverage, including the module-boundary checks in `ModularArchitectureTest`
- `tests/JavaScript/*.test.cjs`: `node --test` suites for the plain scripts in `public/js`
- `resources/assistant/knowledge`: the reviewed, allowlisted Markdown passages that are the Assistant's only retrieval evidence; see `docs/ASSISTANT_RAG.md`

`App\Models\FarmPlot` is the only model for the farm parcel table. The duplicate legacy `FarmerPlot` model was removed after confirming no route, view, job, test, CLI, or seeder referenced it; do not reintroduce a second model for that table.

`EnsureHeadAdmin` and its `head_admin` route-middleware alias were removed, along with the obsolete role label in the layout; no route used them and `head_admin` is not a supported role. Authorization goes through policies and the supported `User` role constants.

## 9. Fresh installation and existing database migrations

The October 24 local implementation completes clean installation with `2014_10_12_000100_create_legacy_application_tables.php`. All 33 migrations build 30 tables from an empty database without a SQL dump, sample accounts, geography or operational records. SQLite and a new local MariaDB database passed installation, repeat migration and rollback/reinstall. See [docs/FRESH_INSTALLATION.md](docs/FRESH_INSTALLATION.md) for the current setup, compatibility guards and evidence. This work is not deployed.

Consequences:

- On a genuinely new, empty dedicated database use the complete migration chain, then interactive `system:bootstrap-owner`. It requires the fresh marker, no existing office accounts, a hidden confirmed password and a required audit receipt. Never use it for recovery or privilege changes on existing installations.
- Do not run migrations blindly against an imported database whose `migrations` table does not match its real schema; old “create users” migrations may appear pending even when `users` already exists.
- The baseline adopts all eight existing core tables without changing their rows/defaults/constraints and does not own them on rollback. It fails closed on partial/unrelated installations; it never guesses or repairs migration history. MySQL DDL failures require explicit operator review.
- Keep the fresh marker private to its installation. Existing databases still require verified backups and individually reviewed migrations; never reset, refresh, seed or regenerate their application key as part of an update.

Legacy and deployed environments may still be missing these incremental migrations even when the current local database has them:

- `2026_08_20_000100_add_input_details_to_rice_seed_distributions.php`, which adds `input_category`, `quantity_unit`, and `input_notes`;
- `2026_08_20_000200_create_agricultural_machineries_table.php`.
- `2026_09_03_000100_create_municipality_boundaries_table.php`, which adds official geofence geometry, lifecycle, measurements, bounding-box indexes, and editor attribution.
- `2026_09_17_000100_create_rice_distribution_batches_table.php`, which adds the Rice Seed Distribution Sheet batches table.
- `2026_09_17_000200_add_seed_sheet_fields_to_rice_seed_distributions.php`, which adds the nullable sheet columns (`batch_id`, `registered_rice_area_ha`, `seed_bags`, `seed_bag_kg`, `harvest_season`, `harvest_year`, `consent_status`, `kp_kits_received`, `representative_name`) and the `batch_id` foreign key.

The migration `2026_08_24_000100_extend_vaccinations_for_animal_health_services.php` widens the legacy Dog/Cat enum and adds the generalized animal-health service fields. It must be applied before deploying code that queries `service_type` or `animal_count`.

The code already queries those fields/tables. Apply the migrations to the intended environment after taking a database backup. A missing `quantity_unit` produces `SQLSTATE[42S22]`, and a missing machinery table prevents the dashboard and machinery module from loading.

The two Rice Seed Distribution Sheet migrations are additive only. They create one new table and add nullable columns (plus the `consent_status` default `unrecorded`) to `rice_seed_distributions`; nothing is renamed, repurposed, backfilled or deleted, and existing releases stay usable with a null `batch_id`. On an existing imported installation apply only reviewed pending migrations by path after taking a backup. A new empty install runs the full chain instead:

```bash
php artisan db:backup
php artisan migrate --path=database/migrations/2026_09_17_000100_create_rice_distribution_batches_table.php
php artisan migrate --path=database/migrations/2026_09_17_000200_add_seed_sheet_fields_to_rice_seed_distributions.php
```

Both roll back cleanly: the column migration drops its foreign key before its columns, and the table migration drops the batches table afterwards. Rolling back leaves every existing release row untouched.

The migration `2026_08_17_000000_backfill_rice_distribution_municipalities.php` fills missing distribution ownership from the linked farmer and intentionally does not erase that business ownership on rollback.

### Reference geofences and synthetic demonstration data

`TarlacMunicipalityDemoSeeder` is an explicit, idempotent demo seeder for Anao, Camiling, Paniqui, and Ramos. It is deliberately not called by `DatabaseSeeder`. It creates or updates a dedicated cohort of 10 clearly synthetic farmers and 10 clearly synthetic agriculture/fisheries assistance records in each of those four municipalities without deleting or replacing existing operational records. The same seeder also activates reference geofences for Concepcion and Tarlac City, but deliberately creates no synthetic operational records for those two workspaces.

The same seeder activates approximate municipality planning/reference geofences from the pinned geoBoundaries `gbOpen` Philippines ADM3 revision `9469f09`, which identifies NAMRIA, PSA, and OCHA Philippines as upstream sources and uses the CC BY 3.0 IGO license. The local source snapshot, provenance, checksum, and limitations are documented in `database/seeders/data/README.md`. These boundaries are not cadastral, legal, or survey-grade and require LGU/NAMRIA verification before being described as official.

`BulacanProvinceBoundarySeeder` is a separate, explicit, idempotent reference-boundary import for the existing Bulacan evaluation workspace. It uses the pinned geoBoundaries Philippines ADM2 revision `41af8f1`, validates the Bulacan feature ID and PSGC identity, checks the computed area against the Province of Bulacan's 278,369-hectare planning reference, prevents cross-workspace overlap, and activates one province-level planning/reference boundary without creating operational data. It may create the Bulacan workspace when absent, but it must not create users, farmers, or releases.

The Bulacan import resolves the legacy `BUL` code, `BULACAN`, PSGC code, or unambiguous Bulacan workspace name while preserving the existing ID, code, and province assignment. Ambiguous, inactive, or foreign-province matches fail closed. Workspace resolution/creation and boundary writes share the activation lock and transaction, so a rejected boundary does not leave a new workspace behind. Re-importing the same active geometry preserves saved styling and rounded metadata without another audit event. Its feature tests use their own in-memory SQLite schema.

`BaguioCityBoundarySeeder` explicitly imports the Baguio City ADM3 planning/reference boundary from revision `9469f09`, feature `30758251B18922588133033`, PSGC `1430300000` (legacy `141102000`). It validates the pinned checksum and area against the GeoRiskPH/PSA reference, reuses an unambiguous active Baguio workspace or creates `BAGUIO`, and activates one boundary without creating accounts or operational records. Workspace creation and boundary activation share one transaction and the global activation lock. A conflicting active boundary, inactive workspace, or ambiguous identity stops the import; an existing different Baguio boundary is preserved. The display province `Benguet` follows the source's geographic grouping and does not alter Baguio's highly urbanized city status or municipality-based access rules. See `database/seeders/data/README.md` for source attribution, checksum, limitations, and the explicit import command. Do not register this reference seeder in `DatabaseSeeder` or automatic production deployment.

`BenguetMunicipalityBoundarySeeder` explicitly imports only La Trinidad, Atok, and Tublay using the pinned ADM3 revision `9469f09`. It verifies all feature identities, PSGC codes, checksum, and area tolerances before applying the three references in one transaction under the global activation lock. It reuses unambiguous active Benguet workspaces or creates `LATRINIDAD`, `ATOK`, and `TUBLAY`; a wrong province, ambiguity, inactive workspace, overlap, or existing changed/deactivated boundary aborts the entire import. Each new reference has an attributed audit event, and successful application invalidates all three boundary caches. No accounts or operational records are created. The geometries share compatible edges with each other and the Baguio reference. Source provenance and explicit instructions are in `database/seeders/data/README.md`. This named seeder must not be included in automatic production seeding.

`TarlacRemainingMunicipalityBoundarySeeder` explicitly imports the other twelve Tarlac municipalities: Bamban, Capas, Gerona, La Paz, Mayantoc, Moncada, Pura, San Clemente, San Jose, San Manuel, Santa Ignacia, and Victoria. Together with the existing six references, these cover Tarlac's 17 municipalities and one city. The separate pinned snapshot uses ADM3 revision `9469f09`; PSGC identities, geographic extents, and areas were checked against the GeoRiskPH/PSA Tarlac layer to distinguish same-named municipalities in other provinces. This importer creates no accounts or operational data and preserves existing boundaries, including unrelated archived Moncada history. It does not call the demo seeder. Source attribution, identities, checksum, and the explicit import command are in `database/seeders/data/README.md`.

`BenguetRemainingMunicipalityBoundarySeeder` explicitly imports Bakun, Bokod, Buguias, Itogon, Kabayan, Kapangan, Kibungan, Mankayan, Sablan, and Tuba from a separate pinned ADM3 revision `9469f09` snapshot. Together with La Trinidad, Atok, and Tublay, these cover all thirteen Benguet municipalities; Baguio City retains its separate city reference. Source identities, geographic extents, and areas were checked against PSA/GeoRiskPH references. It reuses unambiguous active workspaces or creates only the missing municipality workspaces, preserves existing boundaries and archived history, and creates no users or operational records. All ten references share one atomic import. See `database/seeders/data/README.md` for provenance, metrics, checksum, and the explicit command.

`BulacanMunicipalityBoundarySeeder` explicitly imports all twenty-four Bulacan workspaces from a separate pinned ADM3 revision `9469f09` snapshot: the 20 municipalities plus the component cities of Baliwag, Malolos, Meycauayan, and San Jose del Monte (the legacy snapshot/workspace retains `Baliuag`). Source identities were confirmed by exact name and by geographic extent against the PSA/GeoRiskPH Bulacan layer, which distinguishes them from the San Miguel, San Rafael, San Ildefonso, and Santa Maria municipalities in other provinces. Two workspace names deliberately differ from the source `shapeName` through the importer's `workspace_name` identity field: **Bulakan**, because the source and PSA spell that municipality `Bulacan`, which is identical to the legacy Bulacan province workspace; and **Malolos City**, **Meycauayan City**, and **San Jose del Monte City**, which follow the existing `Tarlac City` and `Baguio City` wording rather than the source's `City of Malolos` form.

Because a province polygon contains every municipality inside it, the province-level and municipality-level Bulacan references cannot both stay active under the overlap rule. This seeder therefore archives exactly one named reference — `Bulacan Province Planning Reference · geoBoundaries 2020`, and only while it is active and owned by a Bulacan municipality — with an `archived` audit event carrying `reason: superseded_by_municipality_references`. The province workspace keeps its ID, code, name, province assignment, and archived history, and re-running `BulacanProvinceBoundarySeeder` restores the province-level view. An identically named boundary in another province is never archived. Every other conflict still stops the whole import, and the supersession rolls back with it because archival, workspace creation, and boundary writes share one activation lock and one transaction. See `database/seeders/data/README.md` for provenance, metrics, checksum, and the explicit command.

The Benguet, remaining-Benguet, remaining-Tarlac, and Bulacan municipality seeders delegate to `App\Modules\Land\Application\ReferenceMunicipalityBoundaryImporter`. This service validates the complete pinned source before writing, resolves unambiguous active workspaces, and imports the entire set under the shared activation lock and one retried transaction. It refuses ambiguous identities, wrong provinces, inactive workspaces, overlaps, and different active or changed/deactivated reference boundaries. An identity may set `workspace_name` when the workspace must not carry the source `shapeName`, and a caller may name one coarser active reference in the same province to archive as superseded inside the same transaction; nothing else is ever archived automatically. Successful application clears each target's boundary cache; new boundaries receive attributed import audit events through the existing best-effort audit mechanism. Repeated imports do not duplicate boundaries or events. These seeders are intentionally excluded from `DatabaseSeeder` and automatic production deployment.

`IlocosNorteMunicipalityBoundarySeeder`, `IlocosSurMunicipalityBoundarySeeder`, `LaUnionMunicipalityBoundarySeeder`, and `PangasinanMunicipalityBoundarySeeder` explicitly import Region I’s 125 planning references (23, 34, 20, and 48). They use the shared importer, preserve existing identities and boundaries, qualify nationally repeated names by province, and create no accounts or operational data. Each province is atomic and idempotent; an all-region deployment wraps the four imports in an outer transaction during maintenance. Paoay retains the source’s lake-inclusive outline and validates against the matching GeoRiskPH exterior-area convention; the 3% tolerance is unchanged. Dagupan is grouped geographically under Pangasinan without changing its independent-component-city status. Source identities, checksums, limitations and explicit commands are in `docs/REGION_I_BOUNDARY_SOURCES.md`. Keep these seeders out of `DatabaseSeeder` and automatic deployments.

`demo:region1` / `RegionOneSampleData` explicitly previews or imports 12 synthetic farmers, 36 hypothetical plots, 12 rice releases and three batches across three existing municipalities in distinct active Region I provinces. It requires an active System Owner, defaults to preview, and writes only with `--apply`. The insert-only transaction shares plotting scope locks, validates all placements through `HypotheticalFarmPlots`, requires an owner-only audit receipt, preserves existing records/accounts/geofences and rejects partial or changed cohorts instead of overwriting them. It never runs through `DatabaseSeeder` or automatic deployment. Samples are conspicuously labeled, use no official RSBSA/contact/birthday identity, and remain included in operational totals. The September 24 Hostinger release installed commit `5534211` and populated Bacarra, Narvacan and Bacnotan after a verified private backup; a repeat run was unchanged and all 36 plots were inside their active boundaries. See `docs/REGION_I_SAMPLE_DATA.md` for exact quantities, bounds, verification and live status.

`AuroraMunicipalityBoundarySeeder`, `BataanMunicipalityBoundarySeeder`, `NuevaEcijaMunicipalityBoundarySeeder`, `PampangaMunicipalityBoundarySeeder`, `ZambalesMunicipalityBoundarySeeder`, `AngelesCityBoundarySeeder`, and `OlongapoCityBoundarySeeder` add 88 Region III references (8/12/32/21/13/1/1). With the existing 42 Tarlac/Bulacan references, coverage is 130. Angeles City and Olongapo City have separate supervising scopes, explicitly selected by the owner; provincial access must never include those cities through geographic grouping. Existing accounts and scope assignments remain unchanged. The existing Bulacan seeder may archive its exact coarse province reference when activating municipality references. Source details, checksum/area checks, current Baliwag classification, scope rules and explicit commands are in `docs/REGION_III_BOUNDARY_SOURCES.md`. These seeders remain excluded from automatic deployment and `DatabaseSeeder`.

`BatanesMunicipalityBoundarySeeder`, `CagayanMunicipalityBoundarySeeder`, `IsabelaMunicipalityBoundarySeeder`, `NuevaVizcayaMunicipalityBoundarySeeder`, `QuirinoMunicipalityBoundarySeeder`, and `SantiagoCityBoundarySeeder` explicitly import Region II's 93 planning references (6/29/36/15/6/1). The owner selected a separate Santiago City supervising scope; Isabela administrators cannot access it. Source geography remains Isabela in attribution. The 2020 pinned shapes retain their coordinates and island components; new display names include the PSA-corrected Sanchez Mira and Alfonso Castañeda. Duplicate town names are province-qualified. Each province is atomic and idempotent; an all-region import uses an outer transaction after a verified backup. Existing identities, accounts and operational records are preserved. Keep these seeders out of `DatabaseSeeder` and automatic deployment. Sources, checksums, area checks and explicit commands: `docs/REGION_II_BOUNDARY_SOURCES.md`.

`NegrosOccidentalMunicipalityBoundarySeeder`, `NegrosOrientalMunicipalityBoundarySeeder`, `SiquijorMunicipalityBoundarySeeder`, and `BacolodCityBoundarySeeder` cover the full Negros Island Region with 63 references (31/25/6/1). The owner explicitly selected separate Bacolod City supervision. Current source PSGC metadata uses region prefix `18`; legacy 9-digit and previous 10-digit identifiers remain lookup aliases. Existing names, codes, IDs and geometry are preserved. A Bacolod workspace still assigned to Negros Occidental must undergo an explicit reviewed scope transfer before its seeder runs; the importer must never silently transfer ownership. The local September 20 setup changed only Bacolod's supervising scope and added its owner-only audit, preserving all existing boundary, account and operational rows. These four seeders stay outside `DatabaseSeeder` and automatic deployment. Sources, checksums, limitations and deployment requirements: `docs/NEGROS_ISLAND_BOUNDARY_SOURCES.md`.

`MountainProvinceMunicipalityBoundarySeeder` explicitly imports ten planning references under the Mountain Province supervising scope using `ReferenceMunicipalityBoundaryImporter`. Bontoc uses a province-qualified workspace name/code to avoid Southern Leyte identity collisions. The pinned source checksum, PSGC identities, independent area checks and import instructions are in `docs/MOUNTAIN_PROVINCE_BOUNDARY_SOURCES.md`. The import is atomic and idempotent, preserves existing records, creates no accounts or operational samples, and stays outside `DatabaseSeeder` and automatic deployments. It was explicitly applied and verified on localhost and Hostinger on September 20, 2026; no migration or new configuration was needed.

Run the demo seeder only when demonstration data is intentionally required; run each reference importer explicitly for its intended workspace:

```bash
php artisan db:seed --class=TarlacMunicipalityDemoSeeder
php artisan db:seed --class=BulacanProvinceBoundarySeeder
php artisan db:seed --class=BaguioCityBoundarySeeder
php artisan db:seed --class=BenguetMunicipalityBoundarySeeder
php artisan db:seed --class=BenguetRemainingMunicipalityBoundarySeeder
php artisan db:seed --class=TarlacRemainingMunicipalityBoundarySeeder
php artisan db:seed --class=BulacanMunicipalityBoundarySeeder
```

These seeders use a global boundary-activation lock and retried database transactions, validate geometry and published-area tolerances, refuse unknown overlaps, and record boundary lifecycle events against an active System Owner or a Super Admin assigned to the target province through `ReferenceBoundaryAccess`. New reference workspaces receive an explicit `province_id`; inactive or mismatched supervision is rejected. The Baguio, Benguet, and remaining-Tarlac importers preserve existing different active boundaries and require explicit review instead of replacing them. `TarlacMunicipalityDemoSeeder`, `BulacanProvinceBoundarySeeder`, and `BulacanMunicipalityBoundarySeeder` retain their documented archival behavior. Never add these named seeders to automatic production deployment seeding.

### Remaining CAR municipality geofences

`AbraMunicipalityBoundarySeeder`, `ApayaoMunicipalityBoundarySeeder`, `IfugaoMunicipalityBoundarySeeder`, and `KalingaMunicipalityBoundarySeeder` explicitly import the remaining 53 CAR municipality/city planning references (27/7/11/8). Tabuk City remains a component-city workspace supervised by Kalinga. With Benguet's thirteen municipalities, separate Baguio City and Mountain Province's ten municipalities, these provide 77 CAR municipality/city references; the legacy Benguet office workspace is not another geographic municipality.

All 53 were imported into Hostinger on September 21 at 00:38 UTC under explicit owner authorization. All 77 map-controller responses, province/municipality isolation, repeat-import stability and existing-row preservation passed. See `docs/CAR_DASHBOARD_DEPLOYMENT_2026_09_21.md` for backups and release verification.

The four pinned ADM3 snapshots use revision `9469f09`, existing geometry/area guards and `ReferenceMunicipalityBoundaryImporter`. Nationally repeated names are province-qualified. Imports are atomic per province, preserve existing identities, account assignments, operational data and changed/deactivated boundaries, and create no accounts or sample records. Keep them outside `DatabaseSeeder` and automatic deployments. Region membership is not inferred or assigned by these imports. Sources, checksums, verification and explicit deployment steps are in `docs/REMAINING_CAR_BOUNDARY_SOURCES.md`; local installation status is recorded in `docs/REMAINING_CAR_LOCAL_SETUP_2026_09_21.md`. No migration, dependency or UI change is required.

### Province supervision deployment

Apply only `2026_09_08_000100_add_province_supervision.php` to a verified existing schema, then explicitly run `province-access:setup` with the intended owner ID and staff province. The migration creates provinces, adds indexed province foreign keys to municipalities/users/audit logs, and backfills known municipality and audit ownership without changing user roles. The setup command preserves the chosen existing administrator's sign-in password, promotes that account to System Owner, assigns explicitly selected unassigned provincial staff, and prepares inactive provincial Super Admin accounts. No password is output, reused, emailed, or stored in plaintext. Set their passwords and activate them through User Management. See `PROVINCE_SUPERVISION.md` for rollout and rollback sequencing.

Audit `province_id` is a durable snapshot derived from record ownership, with actor scope only for non-record events. Provincial audit lists, totals, options, details, and CSV exports use this snapshot. Global/null events and cross-province reassignment events are owner-only. Do not infer historical scope from an actor's current assignment or expose current foreign account profiles through historical audit relationships.

## 10. Environment, maps, and storage

Never commit `.env`, API keys, production database credentials, password lists, SQL dumps containing personal data, or real farmer documents. A credential that reaches a commit is exposed to everyone who has ever cloned the repository; removing the file afterwards does not undo that, so rotate the credential first and treat history rewriting as a separate decision.

Session payloads are encrypted at rest with the application key through `SESSION_ENCRYPT`, which defaults to true. Turning it on or off invalidates every stored session and signs everyone out once, so schedule that deployment outside office hours.

Browser-facing security settings live in `config/security.php` and `App\Http\Middleware\SecurityHeaders`. On any host reachable over HTTPS set `SESSION_SECURE_COOKIE=true`, so the session cookie is never sent over a plain connection, and leave `SECURITY_HSTS_MAX_AGE` at its default only once HTTPS works on every hostname the office uses. If a screen breaks after a deployment because the content-security policy blocked a resource, set `SECURITY_CSP_REPORT_ONLY=true` to restore the screen while violations are still reported, add the missing host to `SecurityHeaders`, then switch enforcement back on. `TrustHosts` remains disabled in `App\Http\Kernel`; enable it with the deployment's real hostnames if the site is ever served behind a proxy that forwards an untrusted `Host` header.

Minimum application settings include:

```dotenv
APP_NAME="Agriculture Information System"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.example
APP_DISPLAY_TIMEZONE=Asia/Manila

DB_CONNECTION=mysql
DB_HOST=...
DB_PORT=3306
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

GOOGLE_MAPS_API_KEY=...
GOOGLE_MAPS_MAP_ID=...
GOOGLE_MAPS_STATIC_API_KEY=...

WEATHER_CACHE_MINUTES=30
WEATHER_STALE_HOURS=12
WEATHER_TIMEOUT_SECONDS=8
WEATHER_TIMEZONE=Asia/Manila
WEATHER_REFRESH_LOCK_SECONDS=30
WEATHER_REFRESH_WAIT_SECONDS=3

CONCURRENCY_LOCK_SECONDS=120
CONCURRENCY_WAIT_SECONDS=5
DB_TRANSACTION_ATTEMPTS=3

SESSION_LIFETIME=15
SESSION_IDLE_TIMEOUT=15
```

Google Maps settings are defined in `config/services.php`. The optional static
key falls back to the browser key, but production should use a separate
server-side key restricted to Maps Static API:

```php
'google_maps' => [
    'key' => env('GOOGLE_MAPS_API_KEY'),
    'map_id' => env('GOOGLE_MAPS_MAP_ID'),
    'static_key' => env('GOOGLE_MAPS_STATIC_API_KEY') ?: env('GOOGLE_MAPS_API_KEY'),
],
```

After changing environment configuration, run:

```bash
php artisan optimize:clear
php artisan config:cache
```

Municipality snapshot 502 responses distinguish provider access denial (HTTP 401/403), quota limits (429), invalid requests (400), connection failures, and lock contention. Provider failures log only the upstream HTTP status; connection failures never log the raw exception URL or key. Failed images are not cached. On production, check that the effective `GOOGLE_MAPS_STATIC_API_KEY` belongs to a project with Maps Static API and billing enabled. Verify its application restriction against the actual server request: the proxy sends `APP_URL` plus `/` as its Referer; IP restrictions must match the hosting server's outbound IP. Do not remove key restrictions as a workaround. The browser map working does not verify Static API access. After changing `.env`, rebuild the configuration cache with the commands above and retry the download. No database migration is needed for these diagnostics.

The weather module uses Open-Meteo and does not require an API key. Optional provider URL and advisory thresholds are defined in `config/weather.php`. Keep the cache enabled in production to limit outbound requests and improve responsiveness. Atomic cache locks are also part of request and record synchronization; do not set `CACHE_DRIVER=array` outside isolated tests.

Google Cloud must have Maps JavaScript API and Maps Static API enabled as required by the authenticated plotting, public QR map, and export UI, billing enabled, and an HTTP referrer restriction matching the deployed domain (for production, include `https://agritarlac.online/*`). The browser key is necessarily visible to public-map visitors, so it must be restricted to approved websites and only the required browser APIs.

Farmer photos and backup files live on the private `local` disk under `storage/app`; they are delivered through authorized controller routes. They must not be moved directly into `public/`. Ensure `storage` and `bootstrap/cache` are writable. The normal `public/storage` symlink is not required for these protected files.

`credentials.txt` is a legacy sensitive file. Do not print, copy, quote, or add its contents to documentation, logs, tests, commits, or chat. If it contains real credentials, rotate them and remove the file from version control through a separate, reviewed security change.

## 11. Local setup and deployment checklist

For a new empty installation follow [docs/FRESH_INSTALLATION.md](docs/FRESH_INSTALLATION.md), including `php artisan migrate` and the guarded interactive first-owner command. The abbreviated commands below are only a local-development example; never copy an environment over an existing installation or regenerate its key:

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate:status
npm ci
npm run build
php artisan optimize:clear
php artisan serve
```

On Linux/macOS use `cp` instead of `copy`. Before running `php artisan migrate`, review the database warning above and back up the target database.

Production/Hostinger requirements:

- point the domain's document root to the Laravel `public/` directory;
- keep `.env`, `vendor`, `storage`, and application source outside public web access where hosting layout permits;
- set `APP_ENV=production`, `APP_DEBUG=false`, the HTTPS `APP_URL`, secure DB values, and map configuration;
- install optimized Composer dependencies with `composer install --no-dev --optimize-autoloader`;
- build frontend assets locally or on the server with `npm run build`;
- make `storage` and `bootstrap/cache` writable by PHP;
- run only reviewed pending migrations after taking a backup;
- refresh configuration, route and compiled-view caches after configuration is correct; never run `optimize:clear` or `cache:clear`, which would reset provider allowances;
- verify login, every role, municipality isolation, uploads/downloads, maps, imports, exports, and the public QR route over HTTPS.

### Database backup and restore

Migrations rebuild schema; backups recover operational data, account hashes and historical records. `php artisan db:backup` writes a verified, gzipped logical dump through `App\Support\DatabaseBackup`, reading inside one consistent snapshot so a dump taken during office hours is a coherent point in time. It is produced in PHP rather than by `mysqldump`, so it does not depend on a matching client version or on shell access being available. Preserve the application key and private files separately and test restoration.

`App\Console\Kernel` schedules it daily at `BACKUP_DATABASE_SCHEDULE_AT`, which only runs where Laravel's scheduler is actually invoked. On a server add the one cron entry Laravel needs, and confirm it is running:

```bash
* * * * * cd /path/to/agri-ms && php artisan schedule:run >> /dev/null 2>&1
php artisan schedule:list
php artisan db:backup            # take one immediately and confirm it appears
```

Dumps land in `BACKUP_DATABASE_PATH` (`storage/app/backups/database` by default), which `storage/app/.gitignore` already excludes from source control. They contain farmer personal data, so they must never be committed, served from a public path, or emailed. Point `BACKUP_DATABASE_PATH` at separate storage on a server and copy the dumps off the machine as well: a backup on the same disk as the database does not survive the failure it exists for. `BACKUP_DATABASE_KEEP` controls how many are retained.

To restore, work on a scratch database first and never straight over a live one. The dump begins with `DROP TABLE IF EXISTS` for every table, so pointing it at the wrong database destroys that database:

```bash
gzip -dk storage/app/backups/database/ag_system-YYYYmmdd-HHMMSS.sql.gz
mysql --user=... --password ag_system_restorecheck < storage/app/backups/database/ag_system-YYYYmmdd-HHMMSS.sql
```

Then compare the restored copy against what you expect — table list, and row counts for `farmers`, `municipalities`, `municipality_boundaries`, `users`, and `audit_logs` — before considering the backup proven. A backup nobody has restored is only a promise of a backup, so repeat this check periodically and after any schema change. The procedure above was verified against this database: all 15 tables and all 2,106 rows restored, with accented municipality names and geofence GeoJSON byte-identical to the original.

## 12. Testing

Primary commands:

```bash
php artisan route:list
php artisan test
```

Important feature suites include:

- `MunicipalitySeparationTest`
- `SuperAdminOperationalReadOnlyTest`
- `MunicipalHeadUserManagementTest`
- `OperationsDashboardTest`
- `PublicFarmerLandMapTest`
- `SuperAdminAuditTrailTest`
- `ProvincialVeterinaryAccessTest`
- `RiceSeedDistributionSheetTest`
- `ConcurrentWriteTest` (uses its own in-memory SQLite connection)

The current PHPUnit 11 configuration forces the testing environment and in-memory SQLite, and hides the real OpenAI key from tests. Fixtures receive a fresh random encryption key. `CreatesApplication` uses `.env.testing.example` when no private `.env.testing` exists and migrates the disposable schema for older `DatabaseTransactions` suites; it refuses persistent connections for that setup. No imported legacy database is required. Never run tests in the production checkout or with a cached production configuration. See `docs/FRESH_INSTALLATION.md` and `docs/ACCEPTANCE_2026_10_24.md` for current evidence; the upgrade receipt records its historical tested subset. Add a regression test whenever changing permissions, municipality scoping, route-model binding, public-map privacy, imports, exports, file access, or audit redaction.

The UI suites `SharedDesignPresentationTest`, `DashboardPresentationTest`, `FarmerWorkspacePresentationTest`, `OperationsPresentationTest`, and `SupportingWorkflowPresentationTest` use unsaved fixtures and an in-memory SQLite connection. They check rendering, visible role actions, form values, and version tokens; they do not replace database-backed authorization, persistence, or provider integration tests.

## 13. Rules for implementing changes

1. Inspect the working tree before editing and preserve unrelated/uncommitted work.
2. Add schema changes through migrations; never depend on manual production-only column edits.
3. Add new model fields to `$fillable`/casts only after validating request input and ownership.
4. Register a policy for every new protected model and authorize every controller action.
5. Apply municipality scope to the base query before deriving tables, lookups, KPIs, charts, exports, or pagination.
6. Validate cross-model municipality ownership on every create/update/assignment/import.
7. Use the same filtered query for on-screen reports and exports so totals cannot disagree.
8. Keep System Owner and Super Admin operational access read-only and keep Backup Folder unavailable to both roles unless the product owner explicitly changes the rule.
9. Keep public QR responses read-only and privacy-limited; do not expose contact, birth, eligibility, vaccination, distribution, or account data.
10. Keep secrets and passwords out of audit values and logs.
11. Use eager loading, grouped aggregates, pagination caps, and chunked exports for multi-user performance.
12. Use `ConcurrentWrite` for editable shared records, keep version tokens on every edit surface, and place related database changes in a short transaction; never hold a database transaction open during HTTP calls or long imports.
13. Preserve CSRF protection, throttling, validation, escaped Blade output, and safe CSV handling.
14. Use named routes and explicit resource parameter names when controller argument names are camel-cased.
15. Update navigation, dashboard metrics, audit-module labels, migrations, tests, and this file when adding a module.

## 14. Definition of done for a municipality-owned feature

A feature is not complete until all of the following are true:

- its table has `municipality_id`, indexes, and appropriate foreign keys;
- its model exposes the ownership relation and required fillable/cast fields;
- municipal users automatically write to their own municipality;
- provincial staff can explicitly choose an active municipality;
- lists, searches, statistics, charts, lookups, exports, and dashboards share the same scope;
- view/edit/update/delete/preview/download/stream/assignment actions authorize record ownership;
- super-admin read/write rules match the permission matrix;
- relevant changes appear in the audit trail without secrets;
- simultaneous edits cannot silently overwrite a newer record and retryable multi-row writes are transaction-safe;
- responsive empty, loading, error, and validation states exist in the UI;
- feature tests cover own municipality, foreign municipality, provincial access, and super-admin behavior;
- migrations work against a backed-up copy of the real schema;
- this `AGENTS.md` is updated if system behavior changed.

### Assistance beneficiary selector

The shared agriculture/fisheries create/edit form initializes its own beneficiary Tom Select, searches both FFRS and RSBSA identifiers, and limits displayed matches to 100 while searching the full loaded choice list. Form panels allow dropdown overflow. Provincial users choose a municipality before selecting beneficiaries; municipal accounts retain their server-scoped choices. Native select fallback and server authorization remain required.

### Local Baguio/Benguet account alignment

The local workspace was explicitly aligned with Hostinger on 2026-09-18: Baguio City has separate province supervision and is excluded from Benguet Super Admin access. The legacy Benguet office workspace (`BEN`) supports its existing municipal-head role and must not be treated as province-wide operational staff access. See `PROVINCE_SUPERVISION.md` for the local synchronization and verification. Do not automatically merge Baguio back into Benguet.

### GitHub deployment preference — September 21, 2026

The owner requires GitHub-based releases: review and commit the approved scope, push to `https://github.com/vrash12/agri`, then use `git pull --ff-only origin main` on Hostinger. Preserve unexplained server edits and unrelated local work; never force-push or use a hard reset as a shortcut. Take private backups, apply only explicitly reviewed migrations, mirror changed assets to both public directories, refresh caches and verify before returning online. Each production release still requires owner authorization. See `docs/GITHUB_DEPLOYMENT.md`. The September 21 geofence/checkbox release is authorized; farmer-ID changes remain outside its scope.

### Google base-map label controls

Farmers and Municipality geofences include a Map labels On/Off button, deployed September 21, 2026 in GitHub commit `a751355`. Use native 3D HYBRID/SATELLITE modes and 2D map types; retain AgriLGU overlay labels and all drawing state. The 2D native map-type selector must keep the button synchronized. No database write or inline style override is involved. See docs/MAP_LABEL_VISIBILITY.md for API references and deployment verification.

CALABARZON reference coverage was deployed to Hostinger through GitHub commit `496b706` on September 22: 142 municipality/city geofences across Batangas, Cavite, Laguna, Quezon, Rizal and the separate Lucena City scope. Run the explicit transaction-backed `CalabarzonBoundarySeeder` only after a verified backup; it preserves existing workspaces, styles and operational data and stops on conflicts. The explicit `region-access:configure --owner=<id> --region=region4a` command links the five provinces and separate Lucena City scope without changing other regions or issuing accounts. Three inactive provincial Super Admin accounts were later prepared for Cavite (`agriculture.cavite@yahoo.com`), Batangas (`agri@batangas.gov.ph`) and Laguna (`faesopaglaguna@gmail.com`); passwords must be set before activation and no invitation was sent. Source attribution, water-inclusive Cavinti and Noveleta area conventions, validation and verified deployment are documented in [docs/CALABARZON_BOUNDARY_SOURCES.md](docs/CALABARZON_BOUNDARY_SOURCES.md).
