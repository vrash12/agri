# GitHub-to-Hostinger deployment

## Prepared December feature release — December 24, 2026 (not deployed)

Messaging, soil maps, water sources, the methods page, card signatures and the design
refresh are committed and tested, with four additive migrations. Follow
[the release steps](FEATURE_RELEASE_2026_12_24.md); installation needs owner approval.

## Verified sign-in page release — December 24, 2026

Runtime `a9f1483`: view, stylesheet and one new image only; no migration or configuration
change. See [the receipt](SIGN_IN_RELEASE_2026_12_24.md).

## Production fixes — December 7, 2026

Production stayed on `3ea2ade`. On the owner's instruction, two live problems were
fixed in place, each after a private backup:
- The Ramos barangay reference file was re-checked-out with LF line endings, fixing
  the El Niño risk map 500.
- The missing `2026_09_27_000100_add_visitor_mode_to_users` migration was applied by
  explicit path, ending 492 failed climate refreshes.

The matching code hardening (CRLF-tolerant checksum, map overlay fallback) is local
and still needs a normal GitHub release. See the
[receipt](PRODUCTION_FIX_2026_12_07.md).

## Primary production domain — October 27, 2026

The primary URL is now `https://agri-lgu.online`, a Hostinger parked alias of the
existing installation. Keep deploying into
`/home/u330835917/domains/agritarlac.online`; its document root, scheduled command,
database and Git checkout have not moved. `APP_URL` changed to the new HTTPS
address, with exact-host GET/HEAD redirects from the old root/www. Current LGU
subdomains and the isolated demo remain on the original domain. Do not duplicate
the operational database or replace host-only session settings. See the
[verified domain receipt and rollback instructions](DOMAIN_CUTOVER_2026_10_27.md).

## Verified Assistant and Registry insights release — October 26, 2026

Runtime `6cdf65a8aee3c5e0be451b3a218aae4fec6d7e09` was pushed to main and
installed by Hostinger fast-forward pull from `1010d53`. Agriculture routing,
topic choices, delivery labels and colorful filtered registry charts are live.
All 27 tables / 10,030 rows, schemas, migration receipts, environment and provider
counters were preserved. No migration, dependency installation or provider call
ran. Three public assets were mirrored and autoload/configuration/route/view
caches rebuilt; scoped server reads and public HTTPS/asset checks passed.
See [the complete receipt and acceptance limits](ASSISTANT_REGISTRY_RELEASE_2026_10_26.md).

## Verified operational release — October 25, 2026

Runtime `cdbc85c1851c94491bfa0d495eabf31efa15fb19` was pushed to main and
installed by Hostinger fast-forward pull from `69cb9f5`. The scoped Assistant,
dashboard/parcel/satellite UX, finder, workbook sections and pending LGU sign-in,
footer and sharp ID mark are live. All 27 tables / 10,028 rows, schemas, environment,
migration receipts and provider counters were preserved. No migrations or account
operations ran; the fresh-installation source was included without execution.
Nine public assets were mirrored and autoload/configuration/route/view caches
rebuilt. Live read-only renders, HTTPS routes and served assets passed. The demo
remains a separate pinned installation. See [the receipt](OPERATIONAL_RELEASE_2026_10_25.md).
Local-only headings below retain their original checkpoint context.

## Local operational UX follow-up — October 25, 2026 (not deployed)

[The dashboard, parcel and satellite UX receipt](OPERATIONAL_UX_2026_10_25.md)
lists coupled views/assets and acceptance limits. This change needs no migration,
dependency, environment change or provider refresh. Ship each complete view/asset
group and rebuild compiled views; preserve general cache and provider counters.
The final finder refinement adds `FarmerIdentitySearch` with both lookup callers;
the satellite date refinement couples `ParcelSatelliteController` with the shared
view and JavaScript. Rebuild optimized autoloading and ship those groups together.

## Local LGU Assistant follow-up — October 24–25, 2026 (not deployed)

[LGU record retrieval and UX](ASSISTANT_LGU_RECORDS.md) expands fixed local reports,
adds source/scope/period evidence and improves help grounding and chat controls.
Release the Assistant/Reporting PHP, curated guides, shared view and public assets
together, including the pending farmer workbook-section routes used by source links.
This follow-up needs no migration, provider setting or data write. Rebuild optimized
autoload and configuration/route/view caches; preserve general cache and provider
counters. Do not combine the unrelated fresh baseline with a live migration run.

## Local fresh-installation follow-up — October 24, 2026 (not deployed)

Current runtime requirements are PHP 8.3+ and the committed Laravel 12 lockfile. Use [FRESH_INSTALLATION.md](FRESH_INSTALLATION.md) for a new empty environment. Older PHP 8.1/Laravel 9 and missing-baseline statements in dated receipts describe those releases, not current installation instructions.

The new historical baseline, owner bootstrap and rollback compatibility fixes are local only. They do not authorize a production migration, account creation, application-key change, cache clear or seed operation. Existing Hostinger updates still use reviewed GitHub commits, a fast-forward pull, private verified backups and only reviewed migration paths. In particular, do not run the complete fresh chain against imported migration receipts or reset the live database. On an existing complete legacy core, the new baseline can only be registered as a reviewed no-op after verifying its eight-table guard and existing receipts; its fresh marker and owner bootstrap are not for that installation. Preserve unrelated pending registry, AI, login and branding work when selecting a release scope.

## LGU subdomain hosting activated — October 21, 2026

Runtime `f98afb2` was pushed to GitHub main and installed through Hostinger fast-forward pull from `007adc4`. The later authorized hosting operation created `ramos-mao` and `mayantoc-tarlac-8` with active Lifetime SSL, added the restricted shared `lgu-public` entry point and enabled `LGU_WEBSITE_DOMAIN=agritarlac.online`. The existing Mayantoc publication returns HTTP 200; Ramos remains unpublished/404. All 27 tables / 10,017 rows and all other environment values were preserved. Central login and the isolated demo remain available; tenant office/API routes fail closed. No migration, account or operational data change ran. See [the receipt and reproducible entry point](LGU_SUBDOMAIN_HOSTING_2026_10_21.md).

## Verified homepage feature catalog release - October 20, 2026

Runtime `95e831a661370f223d17c059d2f5d025370a5030` was pushed to GitHub main
and installed by Hostinger fast-forward pull from `4623873`. The public homepage
now describes 28 feature areas across seven workflow groups. The new partial,
homepage view and stylesheet deployed together; welcome.css was mirrored with
0644 permissions and compiled views rebuilt. All 27 tables / 10,013 rows,
schemas, environment, session/cache namespaces and provider counters matched
the verified private backup. No migrations, dependencies, environment changes
or general-cache clear ran. The public catalog renders without database queries;
four in-memory role redirects and live HTTPS pages passed. See
[the implementation and release receipt](HOMEPAGE_FEATURE_CATALOG.md).

## Verified AgriLGU name and LGU interface release - October 20, 2026

Runtime `e804e575fa9cf07e227b494fb95893298736d569` was pushed to GitHub main
and installed by Hostinger fast-forward pull from `248cb43`. It includes the
AgriLGU wordmark/name and the newer LGU Settings/public website design from
`8d5b497`. Seven public assets were mirrored; optimized autoloading and compiled
views were rebuilt. All 27 tables / 10,008 rows, schemas, environment,
session/cache namespaces and provider counters were preserved. No migration,
dependency installation or general-cache clear ran. Live HTTPS pages and scoped
read-only renders passed. See [the deployment receipt](AGRILGU_NAME_DEPLOYMENT_2026_10_20.md).

## Verified full-field farmer-card release - October 20, 2026

Runtime `ddcc8d829e709a54d56569bf66024ce3a9683c4d` deployed through GitHub main
and Hostinger fast-forward pull from `eec15e4`. Both card sides have continuous
field artwork, dark text without white information boxes, blended logo margins,
and a compact cream QR scan area. Front farm summary and back office/help
information are live. Four public assets match Git over HTTPS; scoped renders
passed. All 27 tables / 10,004 rows, schemas, environment and provider/session
settings were preserved. No migrations ran. See the
[deployment receipt](OPEN_FIELD_CARD_DEPLOYMENT_2026_10_20.md).

## Verified Hostinger release ? October 20, 2026 ? compact green wordmark

Runtime `eeb9ed97ed8afc68f024da904bc1a58a8d04f058` was pushed to main and
installed by fast-forward pull from `3915849`. The e is green and spacing around
the A mark is tighter across the shared site/card wordmark. Both new v4 assets
were mirrored and compiled views rebuilt. All 27 tables / 9,987 rows, schemas,
environment, namespaces and provider counters were preserved. Scoped renders,
public HTTPS pages and served logo pixels passed. No migrations or general-cache
clear ran. See [the receipt](GREEN_WORDMARK_DEPLOYMENT_2026_10_20.md).

## Verified Hostinger release — October 20, 2026 — Assistant agriculture help

Runtime `80166f41804b58ca3823878ebbb6841804801f45` was pushed to main and
installed by fast-forward pull from `b3c16a9`. Ten reviewed agriculture topics,
local unrelated-question refusals and safe numbered-list display are live.
All 27 tables / 9,987 rows, schemas, environment, namespaces and provider counters
were preserved against a verified private backup. No migrations or general-cache
clear ran. Both public assets match Git over HTTPS; public pages, scoped
read-only Assistant checks and the new chat render passed. See the
[deployment receipt](ASSISTANT_AGRICULTURE_DEPLOYMENT_2026_10_20.md).

## Verified Hostinger release — October 20, 2026 — eAgriLGU and LGU setup

Runtime `fed7289e595b4539086f7efe3617905790d8167d` was pushed to GitHub main and
installed by fast-forward pull from `db6935b`. It releases the selected Poppins
Bold wordmark (logo as A, blue/red e), revised green-field farmer IDs, scoped LGU
profile/issuer settings and optional public LGU websites. Current Laravel 12 and
modular application features were retained.

The verified private backup covers **25 existing tables / 9,978 rows**. All original
rows/schemas, environment bytes, session/cache namespaces and provider counters
were preserved. Only the two reviewed LGU migrations ran, creating empty profile
and website tables. Eleven public assets were mirrored; caches/autoloading were
rebuilt. Scoped live Settings/card renders and public HTTP/asset checks passed;
the site is online. No LGU content, accounts, DNS or private environment settings
were changed. Full receipts, checks, checksum and acceptance limitations are in
[EAGRILGU_LGU_DEPLOYMENT_2026_10_20.md](EAGRILGU_LGU_DEPLOYMENT_2026_10_20.md).

## Verified Hostinger release — October 19, 2026 — parcel agronomy and live acceptance

Runtime `fe05f036a546415ceb47b4c20aa2361a39174b69` was pushed to GitHub main
and deployed by fast-forward pull from
`b1fb61f159b15d1f14c657b7d04a48052d8ea3dd`. It adds sourced, append-only parcel
field checks, rice/corn/mungbean suitability reference comparisons, crop-stress
inspection prompts and follow-ups, and dated histories of completed satellite
checks. Missing evidence remains unavailable; reference comparisons are not
planting recommendations or official drought classifications.

The verified private backup contains **24 tables / 9,962 rows**, **3,410,793
compressed bytes**, SHA-256
`9ae6dc13cda7a9cb91dbfe012d75598567ac84ccc0c04043e7efebd4446a4e02`.
Recovery files are outside the document root at
`/home/u330835917/.private/parcel-agronomy-20261019`. Only
`2026_10_19_000400_create_parcel_field_assessments_table.php` was migrated.
All pre-existing row and schema fingerprints matched, apart from the exact new
migration receipt; the additive assessment table started empty. Six office-role
renders passed (three editable, three read-only), with two excluded-role denials.
The agronomy stylesheet, Farmers map script and farmer finder script were
mirrored to `public_html`; optimized autoloading and configuration/route/view
caches were rebuilt. Provider limits, configuration and schedules are unchanged;
no general-cache clear ran.

Verification passed **318 JavaScript tests**, **117 focused PHP tests / 738
assertions**, and the broader **152 PHP tests / 991 assertions**. The PHP suites
overlap and must not be added together. Existing missing `.env.testing` warnings
remain. Signed-in live Maps checks loaded all **1,245 Ramos parcels**, confirmed
an existing farmer's **three plots / 8.57 mapped hectares** in the charts, and
reopened saved rice/corn sections. NDVI, NDMI, SAVI and EVI each returned six usable
observations, latest **2026-10-18**, with latest means **0.764, 0.264, 0.524 and
0.584**, respectively, and dated history charts. These are observed index values,
not diagnoses of farm conditions.

With explicit owner authorization, synthetic farmer `4245` and plot `4020` were
created through the UI. KML boundary import and actual 2D crop-line drawing,
saving and reopening passed; the corn fill, icon and 100% recorded-crop chart
coverage appeared immediately. Two clearly sourced synthetic field checks
exercised limited-water/wilting inspection guidance, then a completed follow-up,
while preserving both history entries. No current field observations were
invented for an operational farm. Manual 3D boundary corner drawing remains
**unverified** because its closed shadow root prevented the browser interaction.

After verification, a separate private cleanup backup preserved the exact test
rows: `synthetic-cleanup-4245-4020-20261019-061253.json`, **6,051 bytes**, SHA-256
`25cbe3613737fee196d6afbd77f5e5414e71383d976f9fb75a7ddb2d41d3330b`.
Cleanup removed exactly **one synthetic farmer, one plot, one crop season and
two field assessments**. Fingerprints protected non-target rows across 25 tables;
existing audit history remained intact and three cleanup audit rows were added. See the
[dated live acceptance record](MAP_RELEASE_ACCEPTANCE_CHECKLIST.md) and
[parcel agronomy guide](PARCEL_AGRONOMY.md).

## Verified Hostinger release — October 19, 2026 — farmer land and crop charts

Runtime `f92132e7276c0b7f639d2fd6d8f58ebe8ee169c0` was pushed to GitHub main
and installed by fast-forward pull from clean tracked baseline `d3c7221`.
Selected-farmer statistics now show parcel-area bars, saved crop counts and
seasonal crop-record coverage. Incomplete overview caches cannot masquerade as
complete farmer land; failed requests remain errors rather than zero parcels.
Crop saves update charts before closing the modal. Crop-only updates preserve
expanded parcel tables and keyboard focus.

The private verified backup contains **24 tables / 9,954 rows**, **3,410,094
compressed bytes**, SHA-256
`c46929b7b1f405c2891ec1be74d6948e7886eaa2abae23a8c85bba7771a3fc13`.
Recovery files are outside the document root at
`/home/u330835917/.private/parcel-statistics-20261019`.
All pre-existing row/schema fingerprints, environment values, namespaces and
provider counters matched before and after verification. No migration,
dependency installation, provider call, account operation or general-cache clear
ran. The existing scheduler and provider settings remain unchanged.

Both scripts and the stylesheet were mirrored to `public_html` with 0644
permissions. Optimized autoloading and configuration/route/view caches were
rebuilt. The existing untracked `app/Models/FarmerPlot.php` PSR-4 warning remains;
its file was preserved. The private CLI render check initially needed its
synthetic route bound to the request; that verifier-only correction completed
all six office-role renders before maintenance mode was lifted.

Verification: 317 JavaScript tests, six Farmers presentation tests / 52 assertions
(existing missing `.env.testing` warnings), Pint, syntax and Blade compilation.
Synthetic browser checks exercised the actual partial/helper/styles at compact,
wide and narrow widths, including long names, expanded tables and error states;
there was no horizontal overflow or console error. Production view renders
confirmed the new panel for six office roles and existing access restrictions.
Public HTTP checks returned 200 for login and all three changed assets, whose
content matched the release. Signed-in live map interaction was not repeated
for this release; synthetic Maps regression checks cover save, period and
selection lifecycle behavior. See [farmer parcel statistics](FARMER_PARCEL_STATISTICS.md).

## Hostinger scheduler activated — October 19, 2026

The owner opened hPanel access to complete the remaining automation setup.
The agritarlac.online Cron Jobs page initially contained three jobs for other
applications and no eAgriLGU scheduler. Those entries were preserved. Exactly
one PHP job was added with every-minute cadence (`* * * * *`):

```text
/usr/bin/php /home/u330835917/domains/agritarlac.online/artisan schedule:run
```

After saving, the list showed the exact command once. Its **View Output**
returned Laravel's `INFO No scheduled commands are ready to run.` without a
manual schedule invocation. This confirms Hostinger actually invoked Laravel;
it is separate from merely listing the schedule or reading provider heartbeats.
The verification was observed around 12:30 UTC+8 on October 19. Local proof is
`output/hostinger-scheduler-verified-20261019.png` (ignored, not a public asset).

A read-only `artisan schedule:list` confirmed the existing jobs. With the
application scheduler in UTC, Open-Meteo runs at **02:00, 08:00, 14:00 and 20:00
UTC+8**; CHIRPS runs daily at **11:15 UTC+8**. Existing scheduled backups are also
handled by this scheduler. Sentinel remains opt-in and was not enabled.
No forced provider refresh, extra background service, credential change,
migration, application cache clear or duplicate cron job was introduced.
The next due provider refresh will use its existing freshness checks and limits.
This follow-up changes deployment documentation only.


## Verified Hostinger release — October 19, 2026 — satellite clarity and climate monitoring

Runtime `504025d3d958632d4c65ab12c52f582e8d529b14` was pushed to GitHub
main and installed by fast-forward pull from clean tracked baseline `9efbcd6`.
Satellite checks now use a single search/results flow with simple explanations,
optional details and stale-result suppression. A reusable red parcel outline
and outside halo mark click/Focus selection while retaining crop fills/icons.
The selected-area climate dashboard leads with dated automatic monitoring and
transparent heat/rainfall field-check prompts; verified office levels and
reported-parcel links remain independent.

A private verified backup contains **24 tables / 9,946 rows**, **3,409,288
compressed bytes**, SHA-256
`fb806e0c8b81e89d165b9c7506c2689ba9c21d4be5dc2f2a6c6523b2daf4d0b8`.
Recovery artifacts are outside the document root in
`/home/u330835917/.private/satellite-climate-20261019`. Deployment verification
matched all pre-existing rows and schemas, the environment, namespaces,
credentials and provider allowances. Approved configuration deltas are bounded
runtime/monitoring defaults and the default ClimateSERV API path; explicit
private settings stay intact. No migration, account operation, dependency
update or general-cache clear ran. Existing untracked files were preserved.

After the preservation check, two explicit scoped commands refreshed only
Ramos (municipality 12). **Open-Meteo: 14.5 mm for October 19–25**, complete
seven-day coverage, fetched `2026-10-19T02:52:37Z`. **CHIRPS: 528.07 mm for
September 1–30**, complete 30-day coverage and all three reference years,
fetched `2026-10-19T02:53:16Z`. The returned dataset identifier is
`climateserv-chirps-0`; no unsupported v3 claim is made. Monitoring reported
**2 of 2 sources ready**, no inspection trigger. This is a dated observation,
not a promise of later availability or an official drought finding.
The source table grew from 441 to 443 rows. All **9,505 other rows and their
schemas**, the private environment and satellite counters remained unchanged.
No satellite or OpenAI request ran; Sentinel automation remains false.

The Laravel schedule lists weather every six hours and CHIRPS daily at 03:15.
**At this initial release, hosting cron invocation was unverified** because
SSH exposed no crontab command and hPanel was unavailable. The later scheduler
activation receipt above closes that setup step. The two provider heartbeats
here record manual runs only. The installed every-minute cron command is:

```text
/usr/bin/php /home/u330835917/domains/agritarlac.online/artisan schedule:run
```

Local verification passed **240 focused PHP tests / 1,620 assertions** and
**294 JavaScript tests**, Pint, syntax, Blade compilation and whitespace checks.
An attempted broader legacy weather-access suite has four pre-existing fixture
errors because its SQLite database lacks the `provinces` table; the scoped
weather service, climate authorization and satellite checks above pass.
Synthetic browser checks covered satellite initial/search/result/index-switch
states, desktop and 388-CSS-pixel layout, plus the climate monitor desktop/mobile
layout and its daily-forecast disclosure (no horizontal overflow or console
errors in the sample page). They used no real records or provider images.
Actual signed-in Google Maps halo and Copernicus imagery acceptance is pending.

Hostinger regenerated optimized production autoloading and config/route/view
caches. All **five** changed public CSS/JS assets match source, served files and
HTTPS SHA-256 hashes. Homepage, office sign-in and farmer sign-in returned 200.
Production read-only checks rendered the climate panel, checked agriculture and
veterinary access, and retained seven guide-role renders and canonical-help
routing. Provider calls were blocked during these checks. Existing pages need
one reload for new assets. This receipt is a separate documentation commit.


## Verified Hostinger release — October 19, 2026 — farm guide understanding

Runtime `2a9ab6619d12b460fa568297aa7df902a4faff37` was pushed to GitHub main
and installed by fast-forward pull from clean tracked baseline `cc86967`.
The guides accept finite polite English/Filipino farmer questions, introduce
named characters independently of the selected appearance, preserve approved
context through guide interludes and handle natural simpler/more-detail
follow-ups. Selected-farmer plot/pananim requests use parcel/crop reads. Mixed
lookups, unsupported affected/climate reports, mutations and invalid years
clarify without returning broader totals or broken references. Existing record
policies and reauthorization remain authoritative.

Focused NDMI, SAVI, EVI and index-comparison help joins reviewed El Niño
Readiness help and its allowlisted page hint. The manifest now contains
**32 passages / 29 canonical topics** within existing size limits. Raw questions,
transcripts, names and record content remain excluded from provider inputs.
This is bounded application help, not autonomous climate reporting or tools.

A verified private backup contains **24 tables / 9,946 rows**, **3,409,288
compressed bytes**, SHA-256
`ac583a4d158755d0820c42383dac422f0a633de70798220979cff19ce5dc9bd9`.
Recovery files, prior tracked runtime, generated autoloader/caches/environment
and preservation receipts remain outside the document root under
`/home/u330835917/.private/assistant-understanding-20261019`.
Existing row/schema fingerprints, environment/configuration, session/cache
namespaces, Assistant day/month counters and satellite allowances matched
before and after read-only checks. Existing untracked server files were retained.
No migration, dependency update, account/record edit, provider call, budget reset
or general-cache clear ran. This release changes no public assets.

Hostinger PHP 8.3.35 regenerated optimized production autoloading and
configuration/route/Blade caches. The pre-existing untracked, misnamed
`FarmerPlot.php` produced its existing PSR-4 skip warning and was preserved.
Local verification passed **769 focused PHP tests / 6,293 assertions** and
**285 JavaScript tests**, plus scoped Pint, PHP syntax, Blade and whitespace
checks. Feature tests use synthetic scoped records and SDK-faked generation,
forbid outbound HTTP and cover foreign/moved farmer denial, opaque choices,
veterinary limits, canonical-only prompts and named-guide follow-up continuity.

Read-only production checks passed seven shared-chat role renders, 56 local
English/Filipino introductions, four conversation introductions, 19 natural
routing cases, all five new help-topic retrievals, veterinary restrictions,
named-guide reference continuity and the climate page hint. Provider calls were
blocked throughout verification. Homepage, office sign-in and farmer sign-in
returned HTTP 200; anonymous chat without CSRF returned HTTP 419. No signed-in
live browser conversation or fresh paid model/satellite request is claimed.
Existing office pages need a reload to receive the climate page hint. This
receipt is committed separately without further runtime changes.

## Verified Hostinger release — October 19, 2026 — four farm guide mascots

Runtime `11d1a1fbec3d8073da29d53a6bcedaa7e87de8c2` was pushed to GitHub main
and installed with a fast-forward pull from clean tracked baseline `4dcb6fb`.
The shared office chat now offers the owner's selected **Ka Berto**, **Ka Kaloy**,
**Aling Maya** and **Kiko**, with Ka Berto as default. Select the header portrait
to switch. The launcher, welcome portrait, composer, local introduction and new
reply labels follow the selection. Existing conversation/drafts/references and
the original guide on Retry are retained. The four appearances share the same
permissions and workflow; they are not separate agents or real officers.

A verified private backup contains **24 tables / 9,946 rows**, **3,409,288
compressed bytes**, SHA-256
`263fc8757a207f5f566c246323edd12fb43415c8901b0709bd03fa9fd75f42c7`.
Recovery files, the prior tracked runtime, generated autoloader/caches/private
environment, prior served assets and preservation receipts remain outside the
document root in `/home/u330835917/.private/farm-guides-20261019`.
Existing row/schema fingerprints, environment/configuration, session/cache
namespaces, Assistant day/month counters and satellite allowance counters
matched before and after verification. Existing untracked server files were
preserved. No migration, dependency update, seeding, account/record edit,
provider request, budget reset or general-cache clear ran.

Hostinger regenerated optimized production autoloading and configuration,
route and Blade caches. Both Assistant assets and all eight transparent WebP
images were mirrored with 0644 permissions; source, served and HTTPS copies
match SHA-256 for all **10 public assets**. The eight images total 201,848 bytes.
The previous unrelated untracked `FarmerPlot.php` still produces its existing
PSR-4 skip warning; it was preserved and the actual `FarmPlot` class remains
unchanged.

Local verification passed **285 JavaScript tests** and **648 focused PHP tests /
5,247 assertions**, including guide switching/storage/retry, unknown guide
rejection, identity/privacy/RAG, scoped records, architecture and shared page
presentation. Focused Pint, syntax, whitespace and Blade checks passed. The
first expanded knowledge draft exceeded the existing 2,400-character passage
limit; it was shortened to preserve the bound and all retrieval tests pass.
No retrieval limit was relaxed. Interactive synthetic browser checks confirmed
all four guide images/names and switching. Narrow wrapper checks exercised the
launchers; the browser viewport override did not change the actual viewport,
so a phone conversation is not claimed as visually verified.

Read-only production checks passed **seven authorized shared-chat renders**,
**56 local English/Filipino introductions**, four conversation introductions,
guide validation, reviewed knowledge retrieval and the veterinary Animal Health
boundary. No provider request was made. Homepage, office sign-in and farmer
sign-in returned HTTP 200; an anonymous chat POST without CSRF was rejected with
HTTP 419. A signed-in live browser conversation was not performed; server renders
and synthetic browser checks are recorded separately. Existing office tabs
need one reload to receive the versioned CSS/JavaScript. Documentation status
is recorded in the subsequent receipt commit without further runtime changes.

## Verified Hostinger release — October 19, 2026 — simple satellite checks and modular runtime

Runtime `aeb8eb5076435c583184fdf03dc78258855f9525` was pushed to GitHub main
and installed on Hostinger with a fast-forward pull from clean tracked baseline
`47c25c2`. The release includes the module refactor `8f1eef4`, aggregate efficiency
metrics, reusable map workspaces and NDVI/NDMI/SAVI/EVI parcel checks. The satellite
screen has short explanations, **Help me choose**, guidance for higher/lower
numbers and field checks, with formulas under **Technical details**.

The verified private database backup contains **24 tables / 9,942 rows**,
**3,409,201 compressed bytes**, SHA-256
`e78901ad3e623bc8499c944b33b369bf5756c475c24b2859e4065a51aef0b741`.
Recovery files are outside the document root under
`/home/u330835917/.private/satellite-indices-20261019`: the verified dump,
prior tracked runtime, generated autoloader/caches/environment, prior served
assets and private preservation receipts. Existing untracked server files were
retained. All existing row/schema fingerprints matched before and after the
read-only checks. Effective private settings, environment checksum, session/cache
namespaces and satellite daily/monthly counters matched. No migration, seeding,
account/record edit, provider processing, dependency update or general-cache clear
ran.

Hostinger PHP **8.3.35** regenerated the optimized production autoloader and
configuration/route/Blade caches. Composer retained and skipped the pre-existing
untracked, misnamed `app/Models/FarmerPlot.php`; the tracked `FarmPlot` model
resolved successfully. Six public assets were mirrored with 0644 permissions;
source, served copies and versioned HTTPS responses have matching hashes.

| Public asset | SHA-256 |
| --- | --- |
| `css/parcel-satellite.css` | `9edf3b4b5555a6680d638f7f9fee0ccc9ed877009884406bdd9213bcc5d0a82f` |
| `js/farmers-maps.js` | `4e656dee1ae916b9d12f18b4b6ff3afb91373ed29baa78dc26f49bd586625858` |
| `js/parcel-satellite-modal.js` | `991a2e2154b9ecdb6bea2d3a9a6913fd4e4a9977146eebb1b441adbfd1ebcab6` |
| `js/parcel-satellite.js` | `5b76f7325dd1ee354140c90b33b36adf90ebf50ae92041be3bad36480b6443ce` |
| `js/planted-area-editor.js` | `c3ece61b03872467d070b10ea1fd018c17266fefe6a0125f57a1fd7ff062f8e5` |
| `js/reusable-google-map.js` | `968c7a0377c2600abdfc8bf3debc9be4a092196eab4010719fde5e84d46c20ed` |

Local verification completed **282 JavaScript tests**, **529 Unit checks /
5,530 assertions**, and **637 selected Feature checks / 7,418 assertions**,
without failures. Existing missing `.env.testing` warning marks remain (186
Unit and 637 Feature cases). The Feature selection excludes legacy suites
requiring an imported disposable schema and named reference/sample population
suites, as documented in `MODULAR_MONOLITH.md`. Focused Pint, whitespace,
secret-pattern review, PHP syntax and Blade checks passed.

Read-only production checks resolved **54 public Application services**, both
module contracts, authorized satellite modal/full-page renders for an existing
Ramos parcel, three municipal-scope farmer/harvest/assistance reports, veterinary
and evaluator parcel denials, and the owner-only usage panel. Named satellite
throttles remain present. The private verifier needed a fresh database connection
after the legacy backup snapshot, JSON-normalized percentage comparisons and a
production-safe HTTP recording check; these checker corrections changed no
runtime or live data.

The application left maintenance successfully. Homepage, office sign-in and
`/farmer-portal/login` returned **HTTP 200**. Anonymous NDMI image access returned
**HTTP 401**. Signed-in browser drawing/fullscreen acceptance and live Copernicus
imagery remain pending; server renders and synthetic provider tests are not
visual or live-imagery acceptance. Existing tabs need one reload to receive the
versioned assets. Documentation status updates follow in a separate receipt
commit without further runtime or data changes.

## Verified Hostinger release — October 15, 2026 — complete crop shading

Runtime `1bc08da` includes whole-parcel crop tints and immediate saved-parcel
painting (`f2c810e`), the valid Maps 3D crop-line outer-width ratio (`6fd4189`),
and bounded display closure for tiny crossed endpoints. All commits reached
GitHub main and Hostinger through fast-forward pulls from clean tracked states.
The first baseline was `e89e119`. Prior runtime/served files were backed up and
compared in private `crop-tint-20261015-f2c810e`,
`crop-line-width-20261015` and `crop-near-closure-20261015` directories.
The three changed scripts were mirrored with 0644 permissions, source/served
copies matched, and Blade was rebuilt without clearing the general cache.

The final JavaScript suite passed 268 tests. Focused PHP geometry/crop-season,
workspace presentation and reviewed-knowledge suites completed 99 warning-marked
tests / 819 assertions with no failures; existing missing `.env.testing`
warnings remain. Targeted Pint, PHP/JavaScript syntax and diff checks passed.
The signed-in live Maps check loaded all 1,245 Ramos parcels, confirmed five
colored crop sections plus the classification-only corn parcel, and retained
white unrecorded parcels. It covered opening, owner focus and returning to all
parcels. The final browser console contained no errors. Read-only production
validation accepted all five seasonal records and their five sections. No live
crop save was performed; save-before-close behavior is covered by integration
tests using real layer subscriptions and the Maps DOM adapter.

HTTP 200 source-matching SHA-256 values:

- `farmers-maps.js`: `0ead2176a2726820475f413907eeac80479dbfe8da94d1a3b2f9fffa5ae7a049`
- `planted-area-layer.js`: `6a51e77dff4b8ab2c5ccab6a0aa16c895910d44b2303d6ceac0869b062cea8b1`
- `crop-area-badges.js`: `b099da77e83b63ad2c27dbe889528edaf4c2ec87599471c0c99f2749cae37ec9`

No migrations, crop/farmer edits, account provisioning, environment changes,
OpenAI/NDVI requests or budget resets ran. The visual endpoint correction never
rewrites saved coordinates or calculates hectares. Existing open tabs need one
reload to obtain the versioned scripts; staff do not need to redraw their marks.

## Verified Hostinger release — October 15, 2026 — Inter typography

Runtime `3212acf` was pushed to GitHub main and installed with a fast-forward
pull from clean tracked baseline `252561f`. The shared interface now uses
locally hosted Inter 4.1 variable normal/italic WOFF2 files, with the bundled
SIL OFL license. Six public assets were mirrored with readable permissions and
compared against their source copies; font directories are 0755. Blade views
were rebuilt. Previous tracked views and source/served CSS/JS were saved in the
private recovery directory `inter-typography-20261015-3212acf`.

The three focused presentation suites completed 18 warning-marked tests and
164 assertions without failures; 16 crop-badge tests passed. Syntax, Blade and
diff checks passed. Synthetic registry/form browser checks covered desktop and
390px form/login views without horizontal overflow. The live homepage selected
Inter and reported the font loaded, with no horizontal overflow; the office
login returned HTTP 200 with the local font preload. Both font files, typography
CSS, portal CSS and crop-label JavaScript returned HTTP 200 with source-matching
hashes. No migration, account/record change, environment edit, provider call or
general-cache clear ran. Signed-in live operational pages were not visually
retested; local checks used synthetic fixtures.

## Verified Hostinger release — October 15, 2026 — crop colors and icons

Runtime `1598e5e` fixes the undeclared `change` parameter in the map's crop-layer
callback. Initial loading now reaches the classification and drawing reads;
successful modal saves can notify both layers and show saved sections before
closing. No saved crop/parcel data is rewritten.

The full JavaScript suite passed 264 tests, including two regressions that
reproduced the original error using the real map subscription and layer modules.
Syntax and diff checks passed. GitHub main was fast-forwarded on Hostinger from
`756db36` after backing up and comparing the previous source/served script under
the private recovery directory `crop-map-callback-20261015-1598e5e`.
The public asset was mirrored with 0644 permissions and Blade views rebuilt.
The served HTTP 200 script matches both server copies at SHA-256
`565d951ddd7d659bd516e18f5078da9f03fcc124aa28d5994b3ee88ed3baf90d`.
No migration, record/account update, environment edit, provider call or general
cache clear ran. An authenticated browser visual check remains pending because
the available browser session is signed out. Existing open maps need a reload
to execute the corrected versioned script.

## Verified Hostinger release — October 15, 2026 — eAgriLGU branding

Runtime `532b9a6` includes the visible rebrand in `1c84a47` and a self-contained
SVG wordmark with embedded corn artwork. Both commits were pushed to GitHub main
and installed by Hostinger fast-forward pull. Seven changed public assets were
mirrored to `public_html`, set to 0644 and compared against their source copies.
Configuration, route and Blade caches rebuilt successfully; the general cache
was not cleared. No migration, account operation, provider request or private
environment edit ran.

Focused verification completed with 63 JavaScript tests passing and the PHP
runner reporting 194 passed plus 266 warning-marked tests (3,609 assertions,
no failures); existing file-read warnings remain. PHP syntax and Blade
compilation passed. Both live sign-in pages returned HTTP 200 with eAgriLGU
text, and both new brand assets returned HTTP 200. A browser check of the live
homepage confirmed the full corn emblem and unclipped eAgriLGU wordmark.
Authenticated live card export and physical printing were not repeated.

## Verified Hostinger release — October 14, 2026 — El Niño readiness

Runtime `166cdcb` was pushed to GitHub main and installed with Hostinger
`git pull --ff-only origin main` from clean tracked baseline `d72b6d6`. It adds
the scoped climate-readiness dashboard, dated office/PAGASA-reviewed area
assessments, explicit reported-parcel links, cached rainfall and completed-NDVI
summaries. Missing or expired information remains Not assessed. The independent
uncommitted map interaction refinement was preserved locally and excluded.

A verified private database backup contained **21 tables / 9,475 rows**,
**3,378,067 compressed bytes**, SHA-256
`3a9094c50c0b2b8e3c7a668b65520803e799c273d388a84da4eda8e3885d066a`.
Recovery files are outside the document root at
`/home/u330835917/.private/climate-risk-20261014-166cdcb`; they include the prior
tracked runtime, environment and safe fingerprint receipt. The single targeted
`2026_10_14_000200_create_climate_risk_assessments` migration created two empty
tables and its migration receipt. Existing operational/account/boundary rows,
schemas, environment, session/cache namespaces and satellite allowances matched.
No synthetic assessment, account, credential, provider setting or budget reset
ran. The general cache was not cleared.

Both climate assets were mirrored to `public_html` with 0644 permissions. Source
and served copies matched: JavaScript SHA-256
`839fa14732e514986845b710c957b907bff671d0f0156f87e7fe44cd5ba0a1ad`,
CSS SHA-256 `852d727101e3385724b13bb5be7d1890a34ce537e47452fe0fca043156a92950`.
Configuration, route and Blade caches rebuilt. The application left maintenance;
login returned 200, anonymous readiness redirected to sign-in (302), and the map
JSON route rejected anonymous access (401). Tracked server files remained clean.

Live server checks rendered the dashboard for System Owner, Regional Head,
Super Admin, provincial agriculture staff, municipal head and municipal staff.
Oversight write policies denied creation; the three staff roles allowed it.
Staff form renders passed; veterinary/evaluator policies denied access. A real
Ramos rainfall request succeeded. The private verifier was corrected for JSON
float normalization, optional legacy account columns and its CLI error bag;
these corrections changed no runtime or live records. Restricted visitor cases
are covered by synthetic tests; the live baseline has no `visitor_mode` column,
and no unrelated visitor migration was run.

Local validation passed **68 PHP tests / 467 assertions** and **6 focused
JavaScript tests**, plus Pint, syntax, Blade, routes, whitespace and secret-pattern
checks. Signed-in map/NDVI visual acceptance remains pending; no automated or
official municipality drought-feed integration is claimed. See
[readiness guide](EL_NINO_READINESS.md).

## Verified Hostinger follow-up — zoom-aware crop badge density — October 15, 2026

Runtime `a73f5a7d99903b764457419da6076737a59672b3` was pushed to GitHub `main`
and installed on Hostinger with `git pull --ff-only origin main`. Grouped crop
badges now use a compact 16px icon row when the map range is above 6,000; close
parcel view restores the existing 24px crop icons. Detail crop labels retain
their close-range behavior. Stored crop records, anchors, colors, permissions,
and database rows are unchanged.

The changed `crop-area-badges.js` and `farmers-maps.js` files were mirrored to
`public_html/js` with `0644` permissions. Source and versioned served hashes
matched; login returned HTTP 200 and tracked server files remained clean. A
private runtime/public backup was created before the pull. Local JavaScript
verification passed **252 tests**; no migration, account, provider or budget
operation ran.

## Verified Hostinger release — October 14, 2026 — whole-map crops and harvest section links

Runtime `8861fdaceb1933c695b6c9d58370c1b754137c8a` was pushed to GitHub `main`
and installed with Hostinger `git pull --ff-only origin main` from `64c3c03`.
It releases the universal white parcel presentation, whole-map saved crop
drawings/icons with progressive 20-parcel batches, the direct harvest-to-planted
section attribution workflow, and the reviewed guidance/checklist.

Before the pull, the verified private database backup contained **21 tables / 9,465
rows**, 3.2 MB compressed, SHA-256
`19b40975385d422a13ee03e378e713a5ddb03f9c72ea8ffe8581bff09ab077b4` at
`/home/u330835917/.private/crop-harvest-20261014-2222`. The affected runtime and
public files plus the environment were archived outside the document root; the
existing untracked server files were retained. The targeted migration ran once,
created `parcel_crop_season_id` and `planted_area_key`, and backfilled 3 stable
section keys across 2 existing crop-season rows. No harvest rows were rewritten,
and no account, provider budget, credential or general cache operation ran.

Configuration, route and Blade caches rebuilt successfully. Five changed public
scripts were mirrored to `public_html/js` with `0644` permissions; source and
served versioned files matched, including `planted-area-editor.js` hash
`1558d006a48b1181e760fd71fc3eaad7b3db2e7c93fcddef6060fb804658a201`. Login
returned HTTP 200, unauthenticated Farmers access redirected to sign-in, the
schema columns were present, and tracked server files remained clean.

Local checks passed 251 JavaScript tests, 24 seasonal-crop tests / 282 assertions,
64 Assistant knowledge tests / 483 assertions, Pint, PHP/JavaScript syntax,
Blade, route and whitespace checks. The harvest module behavior suite remains
blocked by its pre-existing disposable SQLite bootstrap missing the `provinces`
table; it was not pointed at production. Signed-in Google Maps drawing/save/
reopen/icon and real Copernicus/NDVI browser acceptance remains pending until an
approved live account and working provider access are available.

## Verified Hostinger release — October 12, 2026 — satellite request-limit isolation

Runtime `2d366aec6799b83e84397dabdc35e6438e7398bb` was pushed to GitHub main
and installed with Hostinger `git pull --ff-only origin main` from clean tracked
baseline `92ba1c4`. Satellite searches (6/minute) and images (12/minute) now use
separate named per-account limits. Other numeric map requests no longer consume
their counters. Temporary limit responses include safe retry guidance and
`Retry-After`; the shared satellite page/modal script pauses the affected button
with a countdown and sends no automatic retry.

A private verified backup contains **21 tables / 9,446 rows**, **3.2 MB
compressed**, SHA-256
`dff8a38eaf37f41ef0ab58734394a3669daac6bf6ded345f29d62f9e2ccffcdf`.
Affected runtime/public files, bootstrap caches and environment were preserved
outside the document root. The environment file matched after installation.
No migration, dependency, account or environment change ran, and neither the
general cache nor satellite provider counters were cleared.

`parcel-satellite.js` was mirrored to `public_html` with 0644 permissions.
Source, served public copy and versioned live HTTPS hash matched
`7d12238a6b0b58a78ba6ee0aeb5de339056ef9c216e97578ba4039364e71c89b`.
Config, route and Blade caches rebuilt successfully. Login returned 200 and
unauthenticated image access returned 401. Tracked server files remained clean;
existing untracked files were retained.

Local checks passed 240 JavaScript tests and 35 satellite/provider-usage PHP
tests / 255 assertions, with existing missing `.env.testing` warnings. Pint,
syntax, route middleware, Blade and whitespace checks passed. A private
synthetic middleware probe on Hostinger confirmed independent map/search/image
and account buckets, retry seconds and an unchanged provider budget snapshot.
It made no provider call or account operation. Real Copernicus image generation
and signed-in visual acceptance were not repeated.

## Verified Hostinger release — October 12, 2026 — saved crop colors on the general Ramos map

Runtime `c1d83db0cabe75c9f0d4ca3e89099085a51aff29` was pushed to GitHub main
and installed through `git pull --ff-only origin main` from `d258fec`.
Ramos parcels with a saved crop classification for the selected year/season
now use its crop color automatically; parcels without a classification stay
white. This is a whole-parcel classification display, not a claim that every
hectare has been planted. Detailed crop marks remain selected-farmer only.
Stored imported colors, coordinates and exports remain unchanged.

The private verified pre-release backup covers 21 tables / 9,430 rows, 3.2 MB
compressed, SHA-256
`6127f67508f01d9d082b92fd3fd3d8016a7c472194528576295d7dd2e219d7c4`.
SSH reset after that backup, before the first pull took effect; reconnection
confirmed `d258fec`, and the fast-forward then completed. No migration,
dependency, account or environment changes ran; the general cache was not
cleared. Configuration, route and Blade caches rebuilt successfully.

The changed `farmers-maps.js` was mirrored with 0644 permissions. Source,
`public_html` and the versioned live HTTPS script match SHA-256
`64fc61c4d88b348cc8aad393db98be756f38ab4e8208bc120fc900e6a624f99e`.
Tracked server files are clean; existing untracked files were retained. Office
and farmer login returned HTTP 200. Local acceptance passed 236 JavaScript
tests and 26 crop/geometry PHP tests / 192 assertions with existing test-file
warnings. Live signed-in Maps visual acceptance remains outstanding.

## Verified Hostinger release — October 12, 2026 — irregular crop lines and visible whole-map icons

Runtime `579e48d18f462fb3d52d3c6edd078e9c0cb4fa97` was pushed to GitHub main
and installed with Hostinger `git pull --ff-only origin main` from `f4b4b10`, on
PHP 8.3.35. Crop-line drawing now checks every connecting segment against the
saved parcel before accepting it, so concave/notched parcels guide staff around
their bends instead of producing a later save error. The server keeps the same
authoritative containment rule and gives the same actionable guidance. Whole-map
crop badges are visible over terrain and map labels, including in white Ramos
parcels before farmer selection.

A private verified backup was created before the pull: **21 tables / 9,394
rows**, **3.2 MB compressed**, SHA-256
`04d5bb3657f7f3ba29bded99409cd194068b58b70d92729ecc86ada09546c3f6` in
`/home/u330835917/.private/crop-irregular-202610120244`. Existing untracked
server files were retained. No migration, dependency, account, environment or
operational data change ran, and the general cache was not cleared. The three
changed public JavaScript assets were mirrored to `public_html` with 0644
permissions; source, public copies and versioned live HTTPS responses match.
Configuration, route and Blade caches were rebuilt.

Local verification passed **236 JavaScript tests** and **26 crop/geometry PHP
tests / 192 assertions** with existing `.env.testing` warnings. Pint,
JavaScript/PHP syntax, Blade compilation and whitespace checks passed. Login and
farmer-login returned HTTP 200 after deployment. The unversioned editor URL may
remain cached; the file-mtime-versioned URL serves the new asset. Live drawing
acceptance on Google Maps was not repeated.

## Verified Hostinger release — October 12, 2026 — Ramos white parcel base and whole-map crop icons

Runtime `5bd80d5c545664f9e50720ef0b42e7465d8431d` was pushed to GitHub main and
installed with Hostinger `git pull --ff-only origin main` from `fa9ee17`, on PHP
8.3.35. The Ramos Farmers workspace now presents imported parcel polygons with
a neutral white display base while preserving stored plot colors, geometry and
exports. Saved crop classifications still load across the whole plotted map in
scoped batches, and crop icons/selected crop sections remain above the white
base. Crop enclosures reject positive overlap while allowing shared edges; no
record rewrite or hectare inference was introduced.

A private verified backup was created before the pull: **21 tables / 9,391
rows**, **3.2 MB compressed**, SHA-256
`509e8974ef13e25575b3de246114e7b827341b2b95805d6d80269acec2288117` in
`/home/u330835917/.private/crop-white-202610120145`. Existing untracked server
files were retained. No migration, dependency, account, environment or
operational data change ran, and the general cache was not cleared. The three
changed public JavaScript assets were mirrored to `public_html` with 0644
permissions; source, public copies and live HTTPS responses have matching
hashes. Configuration, route and Blade caches were rebuilt.

Local verification passed **235 JavaScript tests** and **22 crop-season PHP
tests / 185 assertions** with the existing `.env.testing` file warning. Pint,
JavaScript/PHP syntax, Blade compilation and whitespace checks passed. Login and
farmer-login returned HTTP 200 after deployment; the protected crop endpoint
redirected an unauthenticated request to sign-in. Live Google Maps visual
acceptance remains outstanding.

## Verified Hostinger release — October 12, 2026 — crop lines and automatic overview icons

Runtime `89ff3d1af921d588f91840c20ebec2c5235e328c` was pushed to GitHub main
and installed with Hostinger `git pull --ff-only origin main` from clean tracked
baseline `9e0fe80`, on PHP 8.3.35. Staff can save visual crop lines with two or
more points without hectare calculations. Existing polygon crop records remain
compatible. The Farmers map automatically loads scoped crop metadata in 200-ID
batches and shows cached crop badges without a farmer/parcel click. Recorded
crops follow the selected year/season; missing records produce no icon.

A private verified backup contains **21 tables / 9,384 rows**, **3,375,241
compressed bytes**, SHA-256
`34facfc32c2103f80178866032aa26bf351e176be8de6e89e87505c04775d03a`.
Prior tracked runtime, bootstrap caches, served assets and private environment
were archived outside the document root. All table-row/schema fingerprints,
environment bytes, application key and effective session/cache/Redis namespaces
passed preservation checks before and after the smoke checks. No migration,
dependency change, account operation, operational write or general cache clear
ran. Existing untracked server files were retained.

All five changed scripts were mirrored with 0644 permissions and match both
public directories and live versioned HTTPS responses. Configuration, route and
Blade caches rebuilt successfully. Homepage, office/farmer sign-in return 200;
guest classification and crop-detail endpoints return 401. Read-only server
checks covered synthetic line preparation without hectares, an authorized
office crop-modal render and scoped MySQL classification without coordinates.
Maintenance ended and tracked server files are clean.

Local acceptance passed 228 JavaScript tests, 25 crop/geometry tests / 177
assertions and 35 RAG tests / 246 assertions with existing file-cache warnings.
Pint, syntax, Blade and whitespace checks passed. Live Google Maps icon visuals,
real drawing/saving and every role's interactive workflow were not repeated.

The private verifier initially reused the backup's native read snapshot, then
selected an office without plotted parcels and lacked HTTP view context. It was
corrected to use a fresh connection, an authorized plotted scope and the usual
request/view context; preservation and smoke checks then passed. These were
verification-helper issues and required no runtime patch or data change.

## Verified Hostinger release — October 12, 2026 — context-aware Assistant and farmer workflow updates

Runtime `d89aa107e7f5c27d4603a0c598c5cde514a8d636` was pushed to GitHub main
and installed with Hostinger `git pull --ff-only origin main` from `2531ae1`.
The release includes the bounded Assistant identity/page/account awareness,
guided follow-ups, local data-quality review, pending-state UX, crop-editor
correction, Ramos farmer-card seal/signature artwork and their tests/docs.

A private verified backup was created before the pull: 21 tables / 9,382 rows,
3.2 MB compressed, SHA-256
`0a9dd0be95af3248e44b3f79be1d2854fdbc0cf524955d77e317f2130b5aba72`.
Existing untracked server recovery files were preserved. No migration,
dependency version change, environment change, account operation or operational
data write ran. Optimized Composer autoloading and configuration, route and
Blade caches were refreshed; the general cache was not cleared.

Changed public assets were mirrored to `public_html` with readable permissions;
source and served hashes match. Login and all changed CSS, JavaScript, SVG and
Ramos seal URLs returned HTTP 200. Composer reported the pre-existing untracked
`app/Models/FarmerPlot.php` PSR-4 filename mismatch; that server file was left
untouched and is outside this release.

Focused verification passed the Assistant conversation/identity/resolver suite
(194 tests / 2,727 assertions), records/context/report suite (99 tests / 481
assertions), and 45 JavaScript tests. Pint and whitespace checks passed. The
file-cache notices in the PHP suites are existing test warnings, not failures.

## Pending Assistant workflow follow-up — October 11, 2026

Local and uncommitted. Include `AssistantNextSteps`, conversation/context/resolver,
reviewed help/guide, tests and both public Assistant assets with the reliability
scope below. After release authorization, push to GitHub and fast-forward pull on
Hostinger; mirror assets to both public directories with 0644 permissions. Verify
editable follow-ups, scope/year choices, expired references and veterinary limits.
No migration, dependency, environment/account operation or general cache clear.
Preserve unrelated farmer-card work. Production remains at runtime `82a24c4`.

## Pending Assistant reliability follow-up — October 11, 2026

This change is local and uncommitted; production remains at the receipt below.
After owner release authorization, push the reviewed scope to GitHub, then pull
with `git pull --ff-only origin main` on Hostinger. Include `AssistantReportRequest`,
the resolver/context/orchestration changes, reviewed Assistant-help passages and
index, Assistant partial, CSS and JavaScript. Mirror assets to both public
directories with 0644 permissions, refresh autoloading and compiled views, and
verify help-language continuity, filtered-report clarification, 429 waits and
permissions. No migration, dependency, environment or account operation is needed.
Keep namespaces and budgets intact; never clear the general cache. Preserve
unrelated pending farmer-card work. See [Office Assistant](OFFICE_ASSISTANT.md).

## Verified context-aware Assistant release — October 11, 2026

Runtime `82a24c44cc873e7c71959229d699ad98b5aa2832` was pushed to GitHub main
and installed on Hostinger by `git pull --ff-only origin main` from clean tracked
baseline `535dd4d`. The application is live. This follow-up adds provider-free introductions/greetings/capabilities and
AI-technology answers, 31 reviewed passages / 24 canonical workflow topics,
page-aware help and encrypted topic/style follow-ups. It remains focused on
AgriLGU features; raw chat, record replies and server files never become provider
history. Veterinary accounts retain Animal Health operational limits and can
ask about the Assistant's identity, technology and privacy.

The identity/resolver/context/conversation/knowledge/provider classes, approved
knowledge, curation index, shared dialog and chat script deployed together.
Existing dependencies and private configuration remain unchanged. Optimized
production autoloading was refreshed; Assistant assets were mirrored to both
public directories with 0644 permissions. Config, route and view caches were
rebuilt; the general cache was never cleared. No migration, seeder, environment,
account or operational-data change ran. Pending farmer-card artwork/seal changes
remain local and excluded.

Local acceptance passed 386 PHP tests / 2,493 assertions and 198 JavaScript
tests, Pint, syntax, Blade compilation, route and whitespace checks. Actual
synthetic Laravel/MySQL browser sign-in/CSRF verified introduction, dashboard
guidance and a shorter same-topic follow-up using the real configured provider.

- Verified private backup: **21 tables / 9,372 rows**, **3,375,096 compressed
  bytes**, SHA-256
  `06682f34d0b9e418896735cdc8e0c4318089865c2fe6b036a019c693698eca98`.
  Previous tracked runtime, bootstrap caches, served assets and environment were
  preserved outside the document root. Schema and every existing row passed
  fingerprints after the release, with zero new audit rows during preservation
  checks. Application key, all environment bytes, session/cache/Redis namespaces
  and NDVI budgets were preserved. AI limits were not reset.
- Read-only live checks passed seven office roles, one excluded account, all
  24 topics, five veterinary topics, five local identity replies, four help
  follow-up styles, 15 page contexts, six local reports, two workspace renders
  and an existing farmer-card render. Greeting/thanks preserve prior validated
  references; coverage and satellite pages use distinct hints.
- Actual OpenAI dashboard guidance passed with **784 input / 157 output tokens**
  and one verified source. A repeat returned the same cached answer with zero
  new provider tokens. No raw chat or farmer records entered that request.
- Public HTTPS home, office/farmer sign-in, CSS and JavaScript return 200; a guest
  dashboard request redirects to sign-in. Source/served assets match, and live
  JavaScript matches the committed Git blob. Maintenance ended; tracked server
  files are clean. Local browser checks used synthetic data; interactive
  production sign-in and every office workflow were not repeated.

## Verified Hostinger release — October 11, 2026 — Laravel 12 and RAG Assistant

Runtime `7d36fff421040cccbc667f71c61fac887f4721e6` was committed and pushed to
GitHub main, then installed with Hostinger `git pull --ff-only origin main` from
clean tracked baseline `5b43b35`. The locked production dependencies were
prepared privately and installed with `composer install --no-dev --prefer-dist
--optimize-autoloader --no-interaction`. CLI and web PHP are **8.3.35**; Laravel is
**12.69.3**, Sanctum **4.3.3** and Laravel AI SDK **1.2.0**. The application is live.

- Verified private database backup: **21 tables / 9,366 rows**, **3,374,906
  compressed bytes**, SHA-256
  `e9f74c39a33f49c383b2a22a92dc09dbcbb1b73eee606c0e5746ba52a79327cf`.
  Prior tracked runtime, vendor, bootstrap caches, served assets and environment
  were preserved outside the document root with private permissions.
- Every existing row and schema fingerprint passed verification. No migration,
  seeder, account change or operational-data write ran. The only environment
  changes were nine approved AI settings, including enabling the Assistant and
  private provider configuration. All other environment content, application key,
  session/cache/Redis namespaces and NDVI budget counters were preserved. The
  general cache was never cleared.
- The single conversation, reviewed local workflow RAG, structured source
  checks, safe guide fallback and versioned general-help cache are enabled for
  permitted office users. Records remain fresh local queries. Visitors,
  evaluators and farmer sessions stay excluded; veterinary access is Animal
  Health-only. No raw chat, farmer records or visible thread goes to OpenAI.
- Read-only live CLI checks passed seven office-role policies, one existing
  excluded account, ten knowledge topics, three veterinary topics, six local
  reports, dashboard/Farmers renders and an existing farmer-card render. Actual
  canonical OpenAI crop help succeeded: **834 input / 173 output tokens**, two
  sources; a repeated reply hit the cache with **zero new provider tokens**.
  These checks do not claim interactive sign-in or every browser workflow was
  repeated on production.
- Both Assistant public assets match between source, served directories and
  live HTTPS responses, with 0644 permissions. Homepage, office sign-in, farmer
  sign-in, CSS and JavaScript return HTTP 200. Guest dashboard access redirects
  to sign-in. Configuration, routes and compiled views were refreshed; maintenance
  ended and tracked server files are clean.
- Local release verification passed **289 PHP regression tests / 2,072
  assertions**, **11 framework/security tests / 42 assertions**, **146 legacy
  integration tests / 974 assertions** on disposable MariaDB 10.4.32, and all
  **197 JavaScript tests**. Synthetic backup/restore passed for 20 tables / three
  rows. Pint, syntax, Composer/platform/audit checks passed with zero advisories.
  Counts overlap with earlier focused receipts and should not be added to them.
- Pending farmer-card landscape/seal/controller/artwork changes remain local and
  excluded. Existing slash-separated addresses, ink signatures and identifiers
  are preserved. No local sample database or private helper was uploaded to the
  application/public tree.

The earlier pending/local sections below record preparation and are superseded
by this release. See [OFFICE_ASSISTANT.md](OFFICE_ASSISTANT.md),
[ASSISTANT_RAG.md](ASSISTANT_RAG.md) and
[LARAVEL_12_AI_UPGRADE.md](LARAVEL_12_AI_UPGRADE.md) for the architecture and limits.

## Pending local Assistant RAG follow-up — October 11, 2026

The unified help path now uses manifest-approved Markdown retrieval, structured
source validation and a ten-minute versioned help cache. Include
`AssistantKnowledge`, `AssistantGroundedAnswer`, the changed provider/agent/
conversation/resolver, the complete `resources/assistant/knowledge` directory,
curation index and chat JavaScript in the same dependency/Assistant release.
Verify a generated reply, eligible sources and a cache hit, with unchanged fresh
local reports. No migration, embeddings, vector service or new account is needed.
Cache namespaces/budgets stay intact; do not clear the general cache. This is
local only. See [ASSISTANT_RAG.md](ASSISTANT_RAG.md) for boundaries and evidence.

## Pending unified Assistant — implemented locally, October 11, 2026

The single conversation is implemented in normal signed-in office pages: no
mode/year forms, local authorized reports, encrypted follow-ups and canonical
provider help without record/transcript disclosure. Normal auth/CSRF/MySQL browser
checks used an isolated synthetic schema; production remains unchanged. See
[OFFICE_ASSISTANT.md](OFFICE_ASSISTANT.md) and
[AI_ASSISTANT_IMPLEMENTATION_PLAN.md](AI_ASSISTANT_IMPLEMENTATION_PLAN.md).

A future authorized release must install the reviewed PHP 8.3+/Laravel 12 lockfile
and deploy the conversation/context/resolver, request/controller, provider/agent,
policy/config/audit/veterinary changes, session/CSRF middleware and kernel,
exact-route `SynchronizeAssistantRequests`, static help, layout/dialog and both
versioned public assets together. The exact chat route excludes general mutation
locks; other writes remain synchronized. Early chat session commit and no late
save/session-or-CSRF-cookie refresh protect concurrent logout/flash updates. Verify normal office
sessions and stale-client reload responses on the intended host. Mirror both
assets to both public directories with 0644 permissions. No schema/account/data
change is needed. Preserve session/cache namespaces and NDVI/Assistant counters;
refresh config/route/view caches only. Keep disabled until acceptance and retain
compatible runtime/dependency/assets rollback. No push or deploy was performed.

## Pending local dependency upgrade — October 11, 2026

Laravel 12.69.3, Sanctum 4.3.3 and Laravel AI SDK 1.2.0 are installed locally,
requiring PHP 8.3+. This is not included in the live `c322a5e` release. Deployment
must install the reviewed `composer.lock` with production dependencies and
verify against a private staging copy of the legacy MySQL/MariaDB schema first.
No new migration or AI conversation table is required. Never use a blanket
`migrate`, rollback, general cache clear or Composer update on Hostinger for this
upgrade. Preserve session/cache namespaces, budget counters, private files and
all existing rows. The pending digital-card changes remain preserved locally.
See [LARAVEL_12_AI_UPGRADE.md](LARAVEL_12_AI_UPGRADE.md) for checks and rollback.

The unified Office Assistant is also pending deployment. The preceding section
defines its complete release scope; local reports need no provider key, while
AI help needs private OpenAI configuration and approved allowances. No migration
or account operation is required. Do not deploy only the CSS/JavaScript or only
the backend because the retired client contract and privacy boundary changed.

## Verified Hostinger release — October 10, 2026 — AgriLGU branding, crop modal and usage

Runtime `c322a5e009480bcb64853d6e494932c109f46f77` was pushed to GitHub main and installed with Hostinger `git pull --ff-only origin main` from clean tracked baseline `79e2adb`, on PHP 8.3.35. This includes the preceding crop-modal and saved-icon commits `7fc3c6f` and `340c350`.

- Verified private database backup: 21 tables / 9,359 rows, 3,374,822 compressed bytes, SHA-256 `cfd38e1d63ff3d953fd104871c01715d6a24f9250de8cf64a858d29332df90d7`. Prior tracked runtime, affected served assets and the environment were preserved outside the document root. All existing row fingerprints matched. No migration, dependency installation, account operation or operational data change ran.
- The private `APP_NAME` was changed to AgriLGU, preserving the effective session cookie, cache and Redis prefixes explicitly. The expected environment checksum, effective namespaces and existing UTC NDVI budget values passed verification. Configuration, route and Blade caches rebuilt; the general application cache was not cleared.
- All 13 changed public assets were mirrored with 0644 permissions and matched between both public directories. All 13 returned HTTP 200; welcome, office sign-in and farmer sign-in returned HTTP 200 with AgriLGU branding. Guest dashboard access redirects to sign-in. The site is online.
- Read-only live checks passed owner/staff usage visibility, usage panel rendering, the existing planted-area schema, crop modal rendering and owner read-only/staff edit permissions, and corn branding. Local verification includes 86 focused branding/portal/provider tests, 74 further crop/satellite/geofence tests, 26 branding JavaScript checks, 16 crop JavaScript checks and seven badge checks; Pint, syntax, Blade and whitespace checks passed. Test groups overlap and are not a unique combined total.
- Local synthetic browser checks covered desktop/mobile branding, card canvas exports and crop interactions. Real production map drawing/saving, physical printing and provider-wide billing integration were not repeated. Existing farmer identifiers and QR destinations remain compatible. Crop-to-harvest linkage remains a proposal and is excluded.

## Verified Hostinger release — October 9, 2026 — crop workspace, icons and drawing guides

Runtime `b2bc46b` was pushed to GitHub main and installed through Hostinger `git pull --ff-only origin main` from `926a24b`, on PHP 8.3.35. The crop page now groups season selection, map drawing and saving; illustrated crop stickers and numbered draft dots make saved crops and unfinished boundaries clearer. Saved crop icons load for the selected farmer independently of optional parcel recoloring, and the editor return link restores the same farmer/year/season. New parcel drawing accepts consecutive map clicks beyond four corners.

- Verified private backup: 21 tables / 9,347 rows, 3,374,598 compressed bytes; SHA-256 `0111d967a87ae77c6b61f972b000db8bd3d5adb8aad2f133a997790285dd45be`. Prior tracked runtime, served public directory and environment were archived outside the document root. All pre-existing row fingerprints, including saved crop areas/accounts/parcel coordinates, and environment matched after installation. No migration, dependency install, account operation or operational data write ran; local preview data was not uploaded.
- Mirrored `planted-area-editor.css`, `crop-area-badges.js`, `map-drawing-guide.js`, `planted-area-editor.js` and `farmers-maps.js` with 0644 permissions in both public directories. All five filemtime-versioned live HTTPS hashes match. Configuration, route and Blade caches rebuilt. Sign-in returns HTTP 200 and maintenance ended.
- Local verification passed 32 PHP tests / 219 assertions, 37 JavaScript tests, Pint, syntax, Blade, whitespace and secret-pattern checks. Synthetic desktop/390px browser checks covered crop drawing/icons, first/second draft dots and line, finish cleanup, cancellation/removal and no editor overflow. Production read-only and municipal staff renders confirmed new assets/controls and saved map context; scoped layer calls confirmed municipality isolation and existing-row preservation. The private verifier initially selected an office with no parcel, so its sample selection was narrowed to an authorized office with plotted land and then passed; no runtime change was required.
- Real Google Maps 2D/3D interaction, badge graphics and live saves were not repeated during deployment. The badges describe stored crop areas for the chosen season, not live growth. Zoom/collision limits and selected-farmer loading remain bounded. See `PLANTED_CROP_AREAS.md` for workflow and limitations.

## Verified Hostinger correction — October 9, 2026 — empty crop drawing ring

Runtime `437b645` was pushed to GitHub main and installed through Hostinger fast-forward pull from `163cac2`. New polygon drafts now explicitly create their first MVCArray ring before any path access. The earlier synthetic provider adapter always supplied a ring, so it missed this provider behavior; three new regressions reproduce it and cover draft start/corners/finish/serialization, undo/cancel/restart, outside points, unfinished submission and the 50-corner bound. All 25 JavaScript tests, syntax and whitespace checks pass.

A private verified backup covers 21 tables / 9,345 rows, 3,374,571 compressed bytes, SHA-256 `c553472732df2896e634220bcbafb7e61ce1845f3d279465ad95f87b23141122`; prior runtime, affected served script and environment were preserved outside the document root. All existing table row fingerprints, including recorded crop sections, and environment matched after installation. No migration, account or operational-record change ran. Both public script copies match with 0644 permissions; the live filemtime-versioned HTTPS script hash matches, and sign-in returns HTTP 200. Compiled views refreshed, server renders/layer checks passed and maintenance ended. Real-user satellite drawing/save has not been repeated; reload the open crop editor to receive its new versioned script.

## Verified Hostinger release — October 8, 2026 — crop areas and multiple animals

Runtime `571a408` was pushed to GitHub main and installed through Hostinger `git pull --ff-only origin main` from `f2e9cac`, on PHP 8.3.33. Staff can draw separate crop sections inside a parcel and record multiple animals/groups under one owner.

- Private verified backup: 21 tables / 9,331 rows, 3,373,968 compressed bytes; SHA-256 `e11a9ebadc2eacd57d74960a01ca73ccc4dca1c9344f4300e665312d43b47d06`. Prior tracked runtime, served public directory and environment were separately archived outside the document root.
- Only `2026_10_08_000100_add_planted_areas_to_parcel_crop_seasons.php` ran by explicit path. All original columns/rows in all 21 tables and the environment passed fingerprint verification; only its migration receipt was added. Existing account, animal service, seasonal classification and parcel-boundary data were preserved. No seeder, account operation, dependency installation or operational data write ran.
- Mirrored all five scripts: `animal-health-services.js`, `planted-area-editor.js`, `planted-area-layer.js`, `parcel-crop-layer.js` and `farmers-maps.js`, with matching source/served files and 0644 permissions. Configuration, route and Blade caches rebuilt. Sign-in and all five live asset URLs returned HTTP 200 after maintenance ended.
- Local verification: 55 focused PHP tests / 457 assertions, 22 JavaScript tests, Pint on all 17 changed PHP files, syntax, Blade, route and whitespace checks. Hostinger checks passed existing-row/environment preservation, targeted migration, MySQL JSON extraction, actual authorized classification/section service calls, crop-editor and animal-create form renders, and PHP syntax checks.
- Live crop drawing/saving through Google Maps and real-user animal submissions were not repeated during deployment. Existing saved coordinates remain untouched; the local disposable preview database was not uploaded. See `PLANTED_CROP_AREAS.md` and `ANIMAL_HEALTH_MULTIPLE_ANIMALS.md` for workflow and limits.

## Verified Hostinger release — October 8, 2026 — ID signatures and Land Plots cards

Runtime `18cf956` was installed through `git pull --ff-only origin main` from `0ccf369`, including ID artwork/signature commit `52a5e23` and expandable Land Plots cards. No migration, account operation, dependency installation or operational data write ran.

- Verified private backup: 21 tables / 9,305 rows, 3,372,922 compressed bytes; SHA-256 `f1e24a5a30026827db0861bb21160f0552fe5f6914a4ef9afafa6cdd6bb9cde8`. Prior tracked runtime, served public directory and environment were archived outside public directories. All table fingerprints and the environment remained unchanged, including Ramos account assignments.
- Mirrored `farmer-id-card.css`, both card-art SVGs and `farmers-maps.js`. All four source/served hashes match. New SVGs require 0644 permissions in both public directories: their initial restrictive creation permissions caused HTTP 403 and were corrected before completion. All four public URLs and sign-in now return HTTP 200.
- Configuration, route and Blade caches rebuilt. PHP 8.3.33 passed changed PHP syntax and a private, authorized Ramos ID render confirming cardholder and office signature lines, correct name/title and shared artwork. Another office's signatory is excluded. No protected page HTML or farmer data was emitted.
- Local verification passed 8 signature tests / 35 assertions, 5 workspace tests / 29 assertions, 9 JavaScript tests, syntax, Blade compilation and whitespace checks. Live browser print/PNG export and interactive Land Plots expansion were not repeated. Signature lines are unsigned until signed by hand after printing; no digital signature image is stored.

## Verified Hostinger follow-up — October 4, 2026 — longer Lot Series references

Runtime `77a1e41` was pushed to GitHub main and installed through `git pull --ff-only origin main` from `3f79957`. Only `2026_10_04_000100_expand_rice_seed_lot_series.php` ran by explicit path with `--force`. The nullable Lot Series column is now TEXT, retaining its original charset/collation. Import and manual entry support 10,000 characters; rollback refuses to truncate longer stored references.

- Fresh private backup: 21 tables / 8,310 rows, 3,277,633 compressed bytes; SHA-256 `a268810a247023386e6a83fd23b5c5183fd5080ee53e9a9caeda6a84f65dae69`. Runtime and environment were separately preserved.
- All existing table rows and the environment matched their fingerprints; only the targeted migration receipt was added. No operational workbook, baseline migration, visitor migration or account operation ran. No public assets changed. Unfinished Land Plots work remains local.
- Local checks passed 14 import tests / 46 assertions and 18 operations view tests / 66 assertions, Pint and syntax checks. Hostinger PHP 8.3.33 passed the new import-page render and storage of 10,000 four-byte Unicode characters in a separate temporary MySQL table. Configuration, route and view caches rebuilt. See `docs/RICE_SEED_IMPORT_VALIDATION.md`.

## Verified Hostinger release — October 4, 2026 — rice seed import validation

Runtime `3e81caf` was pushed to GitHub main and installed by Hostinger `git pull --ff-only origin main` from `4033cc2`. The importer now rejects oversized database text with an Excel-row/column correction message and rolls back the entire rejected import. Genuine XLS/XLSX reader failures receive recovery guidance.

- Private database backup: 21 tables, 8,304 rows, 3,277,550 compressed bytes; SHA-256 `b48e4e4464375af993880ce1e14a788cd6813fa796605dba596f999047182223`. Prior runtime, served public files and environment were separately preserved.
- All table fingerprints and the environment remained unchanged. No migration, account provisioning, password change, dependency update or operational import ran. The previously pushed visitor/satellite follow-up code was included, with visitor provisioning and migration left unapplied; unfinished Land Plots UI edits remain local.
- Five changed public assets were mirrored and verified. Configuration, routes and Blade caches rebuilt. PHP 8.3.33 passed syntax, an authorized import-page render and 120/121-character boundary checks. Homepage/sign-in returned HTTP 200 and guest import returned HTTP 302. The tracked server checkout was clean.
- Local checks passed 12 import tests / 41 assertions, 18 operations presentation tests / 66 assertions and 5 workspace presentation tests / 29 assertions, Pint, syntax, Blade compilation, route and whitespace checks. No actual confidential workbook was imported during verification. See `docs/RICE_SEED_IMPORT_VALIDATION.md`.

## Local follow-up — September 26, 2026 — satellite field-check modal

The Sentinel-2 parcel action now reads **Satellite field check** and the modal uses a farmer-friendly three-step flow, plain controls, a colour guide, expandable details and actionable no-data guidance. This follow-up is local and has not been pushed or deployed. A future release must deploy the changed `_satellite_content.blade.php`, `_satellite_dialog.blade.php`, `satellite_modal.blade.php`, `parcel-satellite.css`, `parcel-satellite-modal.css`, `parcel-satellite.js`, `parcel-satellite-modal.js`, `farmers-maps.js` and focused tests together, then rebuild views/caches. No migration or account/data operation is required.

## Verified Hostinger release — September 25, 2026 — Sentinel-2 modal UX

Runtime `a7421fc9b644f549ff7d754b8473f4db64a3afad` was pushed to GitHub main and installed through `git pull --ff-only origin main`. The release keeps Sentinel-2 parcel analysis on the Farmers map in an accessible in-page modal, adds a full-page fallback, and rewrites NDVI results with plain-language guidance for field-check planning.

- A verified private database backup contains all 21 tables and 11,874 rows, 5.1 MB compressed, SHA-256 `f0cca1bd6d4c6bb1bac1c2f9237b946fc7fd3f2e6c1dafb425dd7fb6abdab406`.
- The tracked application and separate `public_html` directory were archived before release. Five changed public assets were mirrored and their source/served copies match: `parcel-satellite.css`, `parcel-satellite-modal.css`, `parcel-satellite.js`, `parcel-satellite-modal.js`, and `farmers-maps.js`.
- No migration, account change, import, operational data write, Composer install or npm build ran. Existing untracked recovery files were preserved, and the tracked server tree is clean after the pull.
- Configuration, route and Blade caches rebuilt successfully. All three Sentinel parcel routes are present; login and the five affected asset URLs returned HTTP 200 after release.
- Local focused verification passed 27 satellite PHP tests / 150 assertions, 5 farmer-workspace presentation tests / 29 assertions, 18 JavaScript tests, Pint, PHP/JavaScript syntax, Blade compilation and whitespace checks.

## Verified Hostinger release — September 25, 2026 — Sentinel-2 and farmer card

Runtime `d796071f6afff34bd609c92bae85a3fdbd793e29` was installed through `git pull --ff-only origin main` after the approved GitHub push. The release includes the Sentinel-2 parcel analysis module, farmer-portal refinements, and the DA green/gold farmer registry card with the AgriGOV wordmark on the back. PHP 8.3.33 was verified.

- A verified private database backup contains all 21 tables and 11,852 rows, 5,385,184 bytes, SHA-256 `53731625bd41f7001ba36adec92eac614e94baa7e1bbb7d7317826e0df49c8ff`.
- All database table fingerprints and the environment checksum were unchanged. No migration, account change, import, or operational data write ran.
- Eight public assets were mirrored to `public_html`, and their hashes match the Laravel `public` copies. Configuration, route and Blade caches were rebuilt.
- Local focused checks passed 26 PHP tests / 143 assertions and 10 JavaScript tests. Homepage and login returned HTTP 200 after the release. Authenticated live farmer-card visual inspection and real Sentinel-2 provider calls were not repeated.

The owner selected GitHub deployment on September 21, 2026. The source repository is `https://github.com/vrash12/agri`; production follows `main`. Prefer reviewed Git commits, a normal push, and `git pull --ff-only origin main` over ZIP/File Manager releases. Never force-push a deployment or discard unexplained server edits. The owner must authorize each production release.

## Normal release

1. Inspect the local working tree and isolate the approved changes. Keep unrelated unfinished work out of the release. Run focused tests, Pint, syntax/Blade checks and a secret review before committing. Never commit environment files, private backups, account directories, credentials or local output.
2. Check the live checkout, PHP version and database baseline over SSH. Record the current Git revision and verify that tracked runtime files are clean or reconcile explained manual changes after backup. Do not print environment values or credential files.
3. Push the reviewed commit to GitHub. On Hostinger, fetch and review the intended revision before entering a short maintenance window. Back up the database and affected application/public files into a private directory outside the document root.
4. In the application directory, run `git pull --ff-only origin main`. Confirm HEAD is the approved revision. Production runs PHP 8.3; use the lockfile and production Composer options when refreshing dependencies/autoloading. Do not run Composer update.
5. Run only the release's explicitly reviewed additive migrations, by path, after verifying the existing baseline. Do not run legacy migrations, DatabaseSeeder, geography imports or other data setup automatically.
6. Hostinger currently serves a separate `public_html` directory. Mirror changed tracked public assets from `public` to the same relative location in `public_html`. Preserve its existing entry point, configuration and protected storage. Do not use a deletion sync on either public directory.
7. Refresh configuration, route and view caches. Verify preservation, access scope, rendered pages and both public asset copies, then leave maintenance mode. Check public HTTP and the live interface. Record the installed revision and backup receipts.

SSH authentication is interactive or uses an owner-approved existing key. Never include a password in a command argument, script, repository, deployment document or log. Existing verified SSH host keys must remain enforced.

## Verified Hostinger release — September 24, 2026 — farmer records and all-parcel map

Runtime `c07e78f7d075008114cd47edeeeea81218de8611` was pushed to GitHub main and installed through `git pull --ff-only origin main` from baseline `bd75ced`, on PHP 8.3.33. It includes the richer profile, overview, assistance and harvest screens plus the map-first My Farm view. Seed-history labels use the existing distribution reference and planting period. Verification completed at `2026-09-24T04:58:55+00:00`, followed by reopening the site.

- A verified private database backup covers 21 tables / 11,830 rows, 5,384,833 bytes, SHA-256 `aa36aa75308c3b56a89ec269b30561382005ed1a508c0303ae6b3d17142cad79`. Private archives preserve the prior tracked checkout and affected separate public assets.
- All 21 table fingerprints, account data and the environment remained unchanged after release verification. No migration, dependency update, account provisioning, password change or data import ran.
- Read-only server checks passed for all 12 synthetic sample accounts: 60 rendered overview/profile/farm/assistance/harvest pages and 36 owned parcel boundaries. Routes and both public asset copies match; configuration, route and view caches rebuilt successfully.
- Live office/farmer login and both changed assets return HTTP 200. The private collection endpoint rejects unauthenticated requests with HTTP 401 and no-store headers. Live asset hashes match the deployed files.
- Local verification passed 34 PHP tests / 425 assertions, 11 JavaScript tests, Pint, PHP/JavaScript syntax, nine compiled portal templates, route checks and whitespace checks. Desktop/phone satellite-map interaction was checked with synthetic local data. Authenticated production browser interaction and real-farmer acceptance were not repeated.

## Verified Hostinger release — September 24, 2026 — Farmers overview and shared sign-in

The owner approved runtime `bd75ced2c6c41fc9e1716a0649e73ccd857a6b56`, which was pushed to GitHub main and installed with `git pull --ff-only origin main` from server baseline `9cc3527`. This also installs the already reviewed primary farmer-ID changes in `e19756f`. PHP 8.3.33 was verified, tracked server files were clean, and existing untracked files were retained.

The verified private database backup contains 21 tables and 11,755 rows (approximately 5.1 MB; SHA-256 `4e4bc9e5ad83adb89f80071f4e24d8d1e5371dbb6706d2d434847f74b1325257`). Private archives also preserve the prior tracked checkout and the separate public directory. No migrations, account changes, imports or dependency installations ran. The backup command records its normal audit event.

Configuration, route and Blade caches rebuilt successfully. The installed revision matches GitHub main, and both copies of `login-layout.css`, `farmer-finder.js`, `farmer-picker.js`, `farmer-workspace.js` and `farmers-maps.js` have matching hashes. Live login, workspace JavaScript and login CSS returned HTTP 200. Local release checks passed 87 PHP tests / 1,011 assertions and 140 JavaScript tests. Authenticated production browser flows and satellite performance were not repeated during this release.

The subsequent farmer portal overview/seed-detail/harvest enhancement was not included in `bd75ced`; it was later installed with the map enhancement in `c07e78f` as recorded above. A separately authorized data operation created testing sign-ins for the 12 synthetic Region I farmers only, after a fresh verified backup. All live sign-ins and non-target preservation checks passed; see `docs/REGION_I_SAMPLE_DATA.md`.

## Verified Hostinger release — September 23, 2026 — farmer chooser and collage arrows

Runtime commit `88d3bdc550895d1feb46c32017edfe6d49f13cd1` was pushed to GitHub main and installed with `git pull --ff-only origin main` from the clean tracked baseline `d69eb4a`. PHP 8.3.33 was verified. A private archive preserved the affected application files and the separate public copies before a brief maintenance window.

- A verified database backup contains all 21 tables and 10,909 rows, SHA-256 `ea16432a75a8058f7e63660c6c6e0c407160879a5656899334106ff8f1f430bf`. It includes the separately authorized CALABARZON account changes. The environment file checksum is unchanged.
- Focused validation passed 73 PHP tests / 692 assertions and eight slideshow JavaScript tests, plus Pint, syntax, Blade compilation and whitespace checks. Desktop and 390px phone UI checks used local synthetic fixtures.
- No migrations, dependency updates or operational data imports ran. Production configuration, route and view caches were rebuilt successfully.
- `welcome.css` and `welcome-slideshow.js` match between both public directories and the live HTTPS responses. The homepage returns HTTP 200 with Previous/Next controls and without the old numbered/play controls.
- All seven CALABARZON accounts signed in successfully and opened Farmers with the expected assigned municipality choices; all verification sessions were signed out. The existing Regional Head was retained, three provincial administrators were activated and three provincial staff accounts were created. See `CALABARZON_BOUNDARY_SOURCES.md` for account scope and handoff details.
- The site is online. Production browser interaction with Google Maps was not repeated; the previously deployed hover optimization and slash-separated farmer-card parcel addresses remain in place.

## One-time reconciliation

The old server checkout was at `6822f9e`, while individually deployed runtime files matched GitHub `4546096` except for the known CAR/dashboard/sign-in release. A metadata-only mixed reset to that verified baseline preserves working files; it is only appropriate for this audited transition, after recording the old revision. Back up and preserve the known manual changes and any incoming untracked-file collisions before the subsequent fast-forward pull. A normal future release should not need this reconciliation.

The scoped September 21 release keeps the already installed CAR/dashboard changes, adds saved geofence appearance and the notice acknowledgment, and excludes the independent unfinished farmer-ID display/search work. Its only schema change is `2026_09_21_000100_add_fill_opacity_to_municipality_boundaries.php`. Its only intentional data change is the explicitly requested white/20% appearance for 93 Region II active boundaries, with attributed audit events.

`scripts/releases/2026_09_21_geofence_appearance.php` provides CLI-only `snapshot` and `verify` phases for this one-time release. It requires maintenance mode, a private recovery directory outside the app, and an explicit authorized owner ID. It verifies backup readability, existing-table fingerprints, boundary geometry, environment integrity, exactly the expected migration and 93 audits, matching map payloads, rendered controls and a zero-change repeat preview. It does not perform Git changes, migrations or style writes itself.

## Verified Hostinger release — September 21, 2026

Runtime commit `610013d3e9cb807376ea082226a43b28899a9742` was pushed to GitHub main and installed using `git pull --ff-only origin main`. Verification completed at 02:38:45 UTC (10:38 Philippine time). The site was returned online afterward.

- Isolated release checks: 147 PHP tests / 4,544 assertions; 43 JavaScript tests. Formatting, syntax, whitespace and Blade compilation passed.
- Private application archive SHA-256: `30800f7fcecbf19c925319eb6ee87c9f2156e75f759900873db345ddc3545bc9`.
- Verified private database backup: 439,304 bytes, SHA-256 `3affe7157a52c402f9076e16efd23f3df1194fad99dd1652a07b2e1e2b51eee5`.
- All existing rows in 19 other tables, all 489 boundary shapes and the environment file were preserved. Exactly one additive opacity migration and 93 attributed style audit events were added.
- All 93 Region II references now use white at 20% opacity. Both actual map controller payloads agree on color, opacity and label position. A repeat setup preview proposes zero changes.
- Production Composer install and configuration, route and view caches completed. Both public asset copies match. Public assets require mode 0644; verified the new helper and dashboard script return HTTP 200 after setting these permissions.
- Live login returns HTTP 200 with the required acknowledgment. Production Blade checks confirm Save appearance and shared map styling controls. Visual Google Maps interaction was tested locally; no production interactive map edit was performed during this release.
- Known manual server edits and incoming file collisions were preserved privately before reconciliation. Independent pending farmer-ID display/search changes were excluded.

## Verified Hostinger release — September 21, 2026 — map labels and Baguio barangays

Runtime commit `a751355` was pushed to GitHub main and installed with
`git pull --ff-only origin main`. Verification completed at 04:11 UTC and the
site was returned online.

- The private application archive is SHA-256 `5cf782363ab3e803a990c9f439b3003388e36fc104b3ee24ebd6705516bdf33c`.
- The verified private database backup is 439,311 bytes across 20 tables, SHA-256 `1ad6748468b623f46b23408e52ca85348843f2dfca777ab255c8a316ff19ba38`.
- No migration or database write ran. The 129-feature Baguio GeoJSON was verified at 86,645 bytes with SHA-256 `351c9f3d339f88a068f6b9373e88f5dda849d86899074a08c0d3a76a6d990282`.
- Configuration, route and view caches passed. The three changed public scripts match their `public_html` copies and return HTTP 200. Login returns HTTP 200.
- A read-only check against the actual Baguio workspace returned all 129 features, confirmed System Owner availability, and confirmed Benguet Super Admin isolation.
- Unexplained server edits and the unfinished farmer-ID work remain preserved outside this scoped release.


## Verified Hostinger release - September 23, 2026 - MIMAROPA

Runtime `33a150cfe013ba6fc25f330a7a35b1d29dded8b2` was pushed to GitHub main and installed by `git pull --ff-only origin main` from the clean tracked baseline `edde7a6`, on PHP 8.3.33. All 73 planning geofences and MIMAROPA region membership were activated in one transaction at 05:11:30 UTC. Calapan remains under Oriental Mindoro; Puerto Princesa retains its separate supervising scope.

The verified private database backup contains 21 tables and 10,932 rows, SHA-256 `63e9ea73607b44ce4c923a3ec339f7b91286c6e0724c0438cb31e68a6b1a43bc`; affected runtime files were also archived privately. Every pre-existing row, all accounts, and the environment file remained unchanged. No migrations, dependency changes, public assets, account issuance or operational samples were involved.

All 76 focused tests / 2,204 assertions, Pint, syntax, Blade, route and whitespace checks passed locally. Live service verification confirmed six scope counts, 73 regional choices, city isolation and the Farmers region chooser. Caches were rebuilt and maintenance ended; homepage and login returned HTTP 200, with login still private/non-storable. Interactive Google Maps performance was not benchmarked. See [MIMAROPA_BOUNDARY_SOURCES.md](MIMAROPA_BOUNDARY_SOURCES.md) for full attribution, small-island processing and limitations.

## Verified Hostinger release — September 23, 2026 — Bicol Region

Runtime commit `aabace9e5d957cd6b41bbb1010d7db70e2eb2439` was pushed to GitHub main and installed with `git pull --ff-only origin main` from the clean baseline `898eff793c0a7b1a545345560ecb85f595a44804`. The release was activated at `2026-09-23T07:21:29Z` on PHP 8.3.33.

- The verified private database backup contains all 21 tables and 11,220 rows, 5,195,028 bytes, SHA-256 `a5f31724bec975a48148a6b1d4f5de0f70c6652eb3ad3b560b5aea2264793a78`.
- The explicit Bicol transaction added 114 attributed planning/reference boundaries and Region V membership. Counts are Albay 18, Camarines Norte 12, Camarines Sur 36 including Iriga City, Catanduanes 11, Masbate 21, separate Naga City 1, and Sorsogon 15.
- Live checks passed 114 Regional Head choices, provincial scope isolation, separate Naga City access, the Farmers Region → Municipality chooser, existing-row preservation and unchanged accounts. No migration, dependency update, public-asset change or account issuance ran.
- Local validation passed 26 focused PHP tests / 2,246 assertions, Pint, syntax, Blade compilation, route listing, source geometry checks and whitespace checks. Homepage and login returned HTTP 200 after the release; login retained private/no-store headers. The site is online.
- These are approximate planning/reference boundaries, not legal, cadastral or survey-grade boundaries. See [BICOL_BOUNDARY_SOURCES.md](BICOL_BOUNDARY_SOURCES.md) for source identities, checksums, validation and limitations.

## Pending release — restricted visitor access

The visitor release adds the `visitor_mode` column and a dedicated `visitor:create` command. Run the migration before provisioning an account, then create the active unassigned identity through the command's hidden password prompt. The visitor role remains `super_admin` for compatibility, but server middleware and scoped controllers expose only the aggregate overview and active municipality boundaries. Do not place visitor credentials in GitHub, deployment notes, logs, or support messages.
# Verified Hostinger release — October 15, 2026 — automated climate evidence

Runtime `72d7c78` was fast-forwarded from GitHub main after the verified
`0334da1` release. A private backup was created before the additive
`climate_risk_source_readings` migration: 23 tables / 9,481 rows, 3,378,453
compressed bytes, SHA-256
`c187de2add5dbf92cb556c9cb4d6ceedc3def428b1128a4c0380ce7c4da269e0`.

The scheduled Open-Meteo and CHIRPS source jobs are registered and caches were
rebuilt without clearing the general application cache. An initial Ramos
Open-Meteo snapshot succeeded (seven-day forecast, 18 mm); the CHIRPS provider
returned no usable recent granules yet and was recorded as unavailable because
its preliminary product has a reporting delay. No office assessment, affected
parcel, account, credential, provider-budget or NDVI write ran. Sentinel-2
automation remains opt-in and capped; existing on-demand NDVI behavior is
unchanged. Existing tracked/untracked operational files were preserved.

The scheduler is visible on Hostinger at six-hour Open-Meteo and daily CHIRPS
entries. See [automated climate evidence](CLIMATE_AUTOMATED_SOURCES.md).

# Verified Hostinger follow-up — October 15, 2026 — rotating provider batches

Runtime `77b27cc` was fast-forwarded from GitHub main. Unscoped automated
source jobs now use a cache-backed rotating batch of up to 100 municipalities;
explicit municipality refreshes remain immediate. This prevents the scheduled
Open-Meteo and CHIRPS jobs from creating a single large provider burst. No
migration, account, assessment, parcel, NDVI or provider-budget change ran in
this follow-up; configuration, route and view caches were rebuilt.

# Verified Hostinger follow-up — October 15, 2026 — delayed-source messaging

Runtime `30ebbd6` was fast-forwarded from GitHub main and rebuilds the view
cache. The climate dashboard now explains that an unavailable CHIRPS snapshot
means the provider has not published a usable recent period yet, rather than
showing an unexplained zero. No data, provider, account or migration change
ran in this view-only follow-up.

