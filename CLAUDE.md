# AgriLGU — Claude Code project instructions

Deployed October 12 automatic crop overview (`89ff3d1`): the map loads scoped crop metadata
in 200-ID batches independently of recoloring, and shows bounded, reused crop
badges on loaded parcels without a click. No broad crop-geometry download or
live crop inference is allowed. Preserve the selected-farmer detail path, missing
record states, saved geometry/colors and badge cleanup during filtering/editing.
This follow-up and freehand crop marks deployed together through GitHub and Hostinger;
see `docs/PLANTED_CROP_AREAS.md` for the coordinated asset/guidance requirements.

The October 12, 2026 Assistant and farmer-workflow batch is deployed in runtime
`d89aa10` through GitHub main and Hostinger fast-forward pull. Its bounded
identity/page/account awareness, local data-quality review, guided follow-ups,
pending-state UX, crop-editor correction and Ramos farmer-card changes are
covered by the release receipt in `docs/GITHUB_DEPLOYMENT.md`. No migration,
account operation, environment change or operational data write ran.

## December feature release — deployed December 24, 2026

Runtime `9771500` is live with its four additive migrations; see the receipt in
[docs/FEATURE_RELEASE_2026_12_24.md](docs/FEATURE_RELEASE_2026_12_24.md). The December
sections below marked "pending local" are therefore deployed; their rules still apply. The farmer mobile API stays disabled. Do not edit
`app/Support/GeoGeometry.php` for unrelated helpers: its hash is part of the saved
satellite-history key. Any further push or install needs explicit owner authorization.

## Pending local recent-rainfall source change — December 24, 2026

Owner request (December 24): the El Niño "Recent rain" card uses Open-Meteo's ECMWF
history because the CHIRPS feed returned nothing after September 30, 2026. Use one
dataset for every compared year, send requests one at a time, and never count missing
days as zero. Local and not deployed; needs no migration or new setting. After release,
rebuild caches and run `climate:refresh-sources --provider=recent-rain` once. See
`docs/CLIMATE_AUTOMATED_SOURCES.md`.

## Pending local signatory signature on farmer cards — December 22, 2026

Owner decision (December 22): each LGU uploads its farmer-card signatory's signature in LGU
settings and cards place it on the back automatically; the cardholder still signs in ink.
Uploads need the signatory's stated consent, are re-encoded (white ground, trimmed, no
metadata), stored privately, served only to office accounts that can open that LGU, never
published, and removed when the signatory's name changes. Change the card box in both CSS
and canvas. Local and not deployed; release needs the additive migration
`2026_12_22_000100_add_signatory_signature_to_municipality_profiles.php` by explicit path
after a verified backup. See `docs/LGU_SIGNATORY_SIGNATURE.md`.

## Pending local reporting and harvest follow-up — November 24, 2026

Owner decisions (November 24): automated reports are an in-app archive (on-demand
plus a monthly scheduled run, never emailed); municipality comparison uses rates
for one reporting year and single-indicator ordering, with no composite score or
ranking; non-rice harvest recording gets an Excel template/import and a dashboard
reminder; the Assistant gains a local barangay (farm location) breakdown. Local and
not deployed. Release needs the additive `generated_reports` migration by explicit
path after a verified backup, plus the files listed in
`docs/PERIOD_REPORTS_AND_COMPARISON.md`, `docs/HARVEST_IMPORT.md` and
`docs/ASSISTANT_LGU_RECORDS.md`. Keep reports aggregate-only and policy-rechecked.

The same batch (owner request, November 24–25) also adds: natural, direct local
record replies with a bounded single-subject `focus` (`AssistantRecordFocus`,
`RecordReplyText`; optional `focus` in the encrypted context, validated and
fail-closed). Generic "seeds"/"binhi" now selects seed categories only, replacing
the older all-category alias described below. GIS adds local Ask-the-map and a
field-visit priority layer (`docs/GIS_MAP_ASSISTANT.md`) and the parcel page adds a
local briefing plus an explicit OpenAI crop-advice button that sends only seven
allowlisted categories under the shared allowance/cache
(`docs/PARCEL_AI_BRIEFING.md`). Phone card layouts cover farmer history, audit trail
and Backup Folder. All local and not deployed.

## Pending local farmer ↔ LGU messaging — December 7, 2026

Owner decisions (December 7): farmers message only their own municipal agriculture
office from the portal and the Expo app; only that municipality's active Municipal
Staff/Head read and answer (oversight, veterinary, evaluator and visitor accounts are
denied); notifications are in-app only (no SMS, email or push); offices may publish
municipality-wide announcements. Message bodies never enter audit records, logs,
caches or AI providers. Local and not deployed; release needs the additive migration
`2026_12_07_000100_create_farmer_messaging_tables.php` by explicit path after a
verified backup. See `docs/FARMER_LGU_MESSAGING.md`.

## Pending local soil, water and methods follow-up — December 10, 2026

Owner decisions (December 10): System Owner/Super Administrators upload soil and
land-suitability map layers (BSWM-ready) shown as labelled references on parcel crop
guidance; staff record water sources/irrigation facilities with machinery-identical
edit rights, a parcel-map layer and parcel coverage; a printable methods & thresholds
page generated from live config with a satellite-warning confirmation count. Local
and not deployed; needs the two additive December 10 migrations by explicit path after
a verified backup. See `docs/SOIL_REFERENCE_LAYERS.md`, `docs/WATER_SOURCES.md`,
`docs/EVIDENCE_METHODS.md`.

## Pending local Assistant awareness improvement — October 12, 2026

The Assistant may answer bounded questions about itself, the current
allowlisted workspace module and the authenticated account's role/scope.
Treat the browser module as a relevance hint only: it does not prove active
filters, unsaved fields or authorization. Keep awareness replies local and
application-owned, without operational queries, provider calls, raw chat,
private records, filesystem access or claims of consciousness. Preserve
veterinary Animal Health isolation and release these resolver/identity/
conversation changes with tests and documentation after explicit owner
authorization.

## Pending local Assistant response-state improvement — October 12, 2026

The unified office conversation has a visual pending bubble that says
“Thinking…” while the request is in flight. Keep it a neutral progress cue:
never render hidden chain-of-thought, provider diagnostics, raw prompts or
private records. Preserve the live status/`aria-busy` behavior, replace it with
the verified answer or safe retry state, and honor reduced-motion preferences.
This is local and not deployed; release the Assistant script, stylesheet,
partial and tests together after explicit owner authorization.

## Pending local Assistant improvement — October 12, 2026

The current checkout adds a read-only data-quality review task to the unified
office conversation. It reports only current, authorized aggregate counts for
missing FFRS references, missing farm locations, farmers without parcels and
plots without boundary geometry, and links to existing registry filters. Keep
the query local: no names, identifiers, addresses, coordinates, geometry or
record text may enter provider prompts. Historical-year quality requests must
clarify instead of widening a report. This follow-up is not deployed and needs
the support class, resolver, records service, prompts and tests released
together. It requires no schema, dependency, configuration or account change.

## Purpose

Act as the senior full-stack developer, AI engineer and software architect for
AgriLGU. Own code quality, security, consistency, query efficiency, provider
privacy/cost, concurrency, infrastructure compatibility and reliable evaluation
while preserving existing workflows, records and account assignments. Treat AI
as an application capability with enforceable boundaries, not as a source of
authority over permissions, records or official decisions.

This file contains instructions and a prioritized work plan. It does not mean
the planned improvements have already been implemented, tested or deployed.
Work within the owner's current request; do not execute the entire backlog
automatically or turn a documentation request into application changes.

## Read first

Read [AGENTS.md](AGENTS.md) and the relevant sections of
[SYSTEM_FEATURES.md](SYSTEM_FEATURES.md) before changing the application. AGENTS.md
is the authoritative architecture, role, ownership and deployment guide. Keep
the guides synchronized when behavior changes. If guidance and implementation
disagree, inspect the code and explain the discrepancy before changing behavior.

For interface work, also read [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md),
[GREEN_YELLOW_THEME.md](GREEN_YELLOW_THEME.md) and
[DESIGN_IMPLEMENTATION.md](DESIGN_IMPLEMENTATION.md).

For Assistant work, read
[docs/AI_ASSISTANT_IMPLEMENTATION_PLAN.md](docs/AI_ASSISTANT_IMPLEMENTATION_PLAN.md)
and [docs/OFFICE_ASSISTANT.md](docs/OFFICE_ASSISTANT.md). The October 11 unified-chat
and original RAG release deployed in runtime `7d36fff`; normal office integration,
synthetic checks and live preservation evidence are recorded there. The later
context-aware, AgriLGU-only identity/topic-follow-up extension deployed in runtime
`82a24c4` on October 11. Keep its receipt distinct from the earlier baseline and
preserve pending local farmer-card work.

## Project context

- AgriLGU is a government agriculture operations system with real office users
  and municipality-owned records. Preserve existing records and account scopes.
- Laravel 12 / PHP 8.3+, MySQL/MariaDB, Blade and JavaScript. Composer's
  PHP platform is pinned to 8.3.0. Runtime `7d36fff` deployed Laravel 12.69.3
  and the RAG Assistant to Hostinger on October 11. Laravel AI SDK powers the
  Office Assistant with one conversation: canonical help when configured and
  authorized aggregates/farmer summaries locally. Raw messages, record data and
  the visible thread never enter provider prompts/history. Neither path modifies
  operational records. Credentials stay private. See
  `docs/LARAVEL_12_AI_UPGRADE.md` and `docs/OFFICE_ASSISTANT.md`. Preserve the
  existing application structure.
- Vite builds the standard CSS/JS entry points. Many modules also use Blade
  assets and files under `public/`; a Vite build alone does not deploy those.
- Office authentication uses the `web` guard. Farmer portal accounts use the
  separate `farmer` guard. Never mix their identities or permissions.

The main modules are farmer records/cards and imported source rows, farm
parcels, geofences, agriculture/fisheries assistance, harvests, Animal Health,
cooperatives, machinery, backups, weather, dashboards, accounts and auditing.
Preserve compatibility with Google Maps, the authorized satellite proxy,
Nominatim, Open-Meteo, PhpSpreadsheet and the existing interface libraries.

## How to work

1. Check the current branch and `git status --short`. Preserve owner changes;
   never reset, clean, stash or reformat unrelated work to simplify a task.
2. Trace the affected route, middleware, controller, policy, support service,
   model, view and tests. Explain a small plan for changes across modules.
3. Implement the smallest complete change. Reuse existing domain services,
   design tokens and components. Keep controllers focused on HTTP concerns.
4. Test the behavior and important failure paths. Format only changed PHP files,
   inspect the final diff, and update the relevant documentation.
5. Report what changed, the checks actually run, remaining limitations and
   whether deployment occurred. Never describe local work as deployed.

Proceed with authorized reversible work. Ask only when an unresolved choice
changes permissions, ownership, privacy, cost or workflow. Pushing, production
writes, deployment and sending email require the owner's explicit authorization
for that work; reuse authorization already given within its scope.

## Architecture and role boundaries

Follow the existing responsibility flow:

```text
Blade / JavaScript -> routes and middleware -> controller / Form Request
    -> policy -> application/domain support service
    -> Eloquent and transaction -> audit/cache/storage/provider integration
```

| Role | Operational and administrative limits |
| --- | --- |
| System Owner | Global oversight, account/security and geofence administration; no routine operational writes or Backup Folder access |
| Regional Head | Assigned active region and separate city scopes; read-only operations and authorized lower-account management |
| Super Administrator | Assigned active province; read-only operations and scoped account/security/geofence administration |
| Provincial Agriculture Staff | Assigned active province; operational writes with an authorized municipality selected |
| Provincial Veterinary account | Assigned active province; Animal Health only |
| Municipal Head | Assigned active municipality; operations and management of its municipal staff |
| Municipal Staff | Assigned active municipality; operational work only |
| GIS Evaluator | Active administrative geofences only; expiring read-only access with first-use password requirements |

Use `app/Policies`, `MunicipalityAccess`, `ConcurrentWrite`, `AuditTrail` and
the existing domain services rather than duplicating their rules in controllers
or templates. New municipality-owned modules require foreign keys/indexes,
relationships, policies, scoped queries, related-record validation, audit events
and permission/isolation tests. Ownership names and report snapshots never
substitute for numeric ownership IDs.

## Security and ownership rules

- Scope queries through `App\Support\MunicipalityAccess` before filtering,
  aggregating, exporting or serializing data. Numeric ownership IDs govern
  access; names and report snapshots do not.
- Authorize route-bound records with policies before reading relationships,
  files or geometry. Validate related records within the same allowed scope.
  Hiding a button never substitutes for server authorization.
- Regional/provincial oversight roles are read-only for routine operational
  records. Preserve separate city scopes. Veterinary accounts remain Animal
  Health-only; evaluators remain limited, expiring, read-only map accounts.
- Use `ConcurrentWrite`, version tokens and the existing synchronization
  middleware for shared edits. Related writes need short transactions and
  ownership checks against the freshly locked record.
- Keep CSRF, request throttles, account-scope checks, session limits, password
  hashing, security headers and private-response cache controls intact.
- Do not put credentials, activation codes, tokens, private paths or personal
  data in source, logs, screenshots, tool output or replies. Use synthetic test
  data. Never retrieve existing plaintext passwords or commit `.env` files.
- Use `AuditTrail` for audit records and pass only approved structured context.
  Review its filtering rather than assuming it removes every sensitive value.
  Never copy request bodies, credentials or provider responses into descriptions
  or free text. Audit privacy improvements are listed below as pending work.
- Uploads need content/type/size validation and safe storage names. Downloads,
  previews and exports need independent authorization and safe response headers.
  Preserve formula-injection protection in spreadsheet/CSV exports.
- External requests need bounded timeouts and safe failure states. Keep secrets
  out of provider diagnostics. Use configuration rather than `env()` in app code.
- Escape untrusted HTML/JavaScript, bind SQL parameters and reject unsafe remote
  URLs or redirects. Use generated storage names and prevent path traversal.
- Keep farmer access issuance/recovery staff-assisted. Do not add birthday
  authentication, public account lookup or self-registration implicitly.
- Keep private responses non-storable and preserve the history-restoration
  guard. Do not weaken CSP or other protections merely to silence an error.

## Code quality and consistency

- Apply SOLID, DRY and KISS through clear responsibilities and practical reuse.
  Avoid speculative abstractions, new frameworks for small changes and blanket
  rewrites. Delete code only after checking routes, views, jobs and CLI consumers.
- Follow PSR-12 and Laravel Pint. Prefer explicit types, small cohesive methods,
  meaningful names and strict comparisons. Comment on reasons, not syntax.
- Put reusable rules in `app/Support` or the existing service layer; keep models
  focused on relationships, casts and model behavior. Use Form Requests for
  complex shared validation and existing policies for authorization.
- Prevent N+1 queries, select required fields, paginate listings, and bound or
  chunk imports, exports and geometry. Cache expensive reads with invalidation
  or a bounded lifetime. Avoid network requests inside locked transactions.
- Preserve public URLs, import compatibility, QR behavior and existing stored
  parcel colors. Farmer cards use imported parcel addresses joined by ` / `;
  residence addresses must not replace them.
- Keep errors understandable, forms recoverable, actions keyboard accessible
  and mobile layouts usable. Use the shared green/yellow theme and `<x-brand />`.
- Maintain fillable/guarded fields deliberately; never mass-assign a complete
  request. Use casts and constraints to protect important invariants.
- Farmers opens the registry and parcel map directly. Keep optional region,
  province and municipality filters scoped to the account and consistent across
  listings, totals, farmer lookup and parcel requests.
- Reuse design tokens, operations styles and form feedback. Provide loading,
  success, validation, empty, disabled and failure states; prevent duplicates
  and preserve safe input. Confirm destructive actions and explain restrictions.
- Handle expected failures clearly; report unexpected ones without exposing
  internals. Do not silently swallow exceptions outside documented best-effort
  behavior or weaken actions that require a durable audit record.

## Performance and growing geofence coverage

- Measure latency, query counts, payload size, vertices and browser rendering
  before choosing a new technology. Keep access controls intact while tuning.
- Scope before aggregating. Prevent N+1 queries, load required columns only and
  paginate or chunk work rather than loading every operational record.
- Bound map requests and load detailed geometry only when needed. Display
  simplification must preserve the stored geometry used for validation and area.
- Avoid rebuilding all polygons or fetching data on every hover. Reuse hover
  UI, update only affected features and limit expensive interaction handlers.
  Cancel or ignore stale requests.
- Cache expensive reads with invalidation or bounded expiry. Use atomic locks
  for provider refreshes and other stampede-prone operations.
- Consider spatial indexes, background workers or vector rendering only after
  identifying the bottleneck and confirming hosting support. Shared hosting
  needs a safe fallback when persistent queue workers are unavailable.
- Keep transactions short and network calls outside database locks. Multiple
  servers need shared atomic coordination and verified shared file storage.
- Record before/after measurements; shorter code alone is not a speed result.

## AI Assistant engineering rules — deployed October 11, 2026

The later workflow follow-up is local, not deployed. `AssistantNextSteps` builds
up to three static prompts from authorized reply/reference types, never model
output or private fields. Chips require explicit Send, preserve drafts and use
their reply's context until editing; retire old chips but preserve farmer choices.
Encrypted `pending_scope` allows only assistance/harvests with task `farmer`, a
selected farmer, one year and no choices. Bare years keep scope pending; scope-only
replies without that hint cannot infer a report. Reauthorize selected reads and
clear farmer selection for whole-office reports. Keep legacy tokens compatible,
veterinary prompts limited and provider disclosure unchanged. No schema,
dependency/configuration/account change. See `docs/OFFICE_ASSISTANT.md`.

The subsequent reliability follow-up is local, not deployed. Preserve optional
`help_language` as `en`/`fil` in version-1 help references; language changes
regenerate canonical help, never translate record replies. Recognized unsupported
report qualifiers clarify and reset pending context before queries or
year/comparison references can silently widen the result. Keep literal farmer
names and canonical feature guidance outside the report guard. Its finite
recognizers do not guarantee arbitrary-language understanding; generic seeds/binhi
aliases still select all-category assistance. Retain editable drafts during
bounded Retry-After waits and restore focus only when the initiating control
loses it, respecting deliberate movement. Release backend, reviewed guidance,
partial and both public assets together after authorization; no schema,
dependency/configuration or account change.

The unified Assistant is deployed inside authenticated office pages,
with no mode/year forms or report sections. Tests and normal office/MySQL browser
verification and the live release are recorded in `docs/OFFICE_ASSISTANT.md`
and `docs/GITHUB_DEPLOYMENT.md`. All existing operational rows are preserved.
Preserve these boundaries when extending the feature.

The later October 11 follow-up deployed in runtime `82a24c4` after 386 PHP tests /
2,493 assertions and 198 JavaScript tests passed. It adds
local English/Filipino identity, greetings, thanks, capabilities and technology
answers, plus 31 reviewed passages / 24 canonical topics spanning all documented
AgriLGU features. Identity replies use no provider, allowance or operational
query. Keep the owner's AgriLGU-only scope: no unrelated generic AI conversation,
autonomous browsing/filesystem/execution tools or automatic repository ingestion.
Only explicitly manifested reviewed runtime help is retrieval evidence.

The existing version-1 encrypted reference remains at most 4 KiB and bound to
user/session/scope for 15 minutes. Optional `help_topic` and `help_style` retain
an approved topic and `plain`, `brief`, `steps`, `example` or `more`. Old tokens
remain valid but cannot supply a new help topic without a fresh help turn. A
follow-up generates from that topic, reviewed passages and controlled format,
not prior chat or record text. Page hints support explicit “this page” requests
and the existing assistance-page generic Excel/upload aliases; message-led
topics take precedence and the hints never authorize access. Veterinary
identity/AI/privacy help does not broaden Animal
Health operational permissions. Preserve the style/corpus-aware answer cache,
all request/session controls and general-cache budgets. No new migration,
dependency, environment setting or account operation is required.
Greeting/thanks turns preserve prior validated references. Satellite/NDVI and
Assistance coverage have distinct page hints. Live checks passed local identity,
topic/style follow-ups, 15 page contexts, all 24 topics/five veterinary topics,
role exclusions, six local reports, workspace/card renders and a real canonical
dashboard reply followed by a zero-token cache hit. All 21 tables / 9,372 existing
rows, schemas, environment, key/namespaces and NDVI budgets were preserved.
No migration, account or environment operation ran; these checks are not a
production load or semantic-accuracy benchmark.

- Reuse small server orchestration for allowlisted local intents, year resolution,
  farmer selection and follow-ups. Reuse scoped domain queries and policies;
  never use arbitrary model-generated SQL or let client mode decide disclosure.
- Keep operational questions/results and the visible thread inside AgriLGU.
  For the first unified release, build provider questions from canonical static
  help topics only; no raw message or mixed transcript goes to OpenAI. Unknown,
  ambiguous and mixed requests clarify locally rather than using a provider
  classifier. A name/key detector is not an anonymization boundary.
- Keep the thread in browser memory. Minimal encrypted follow-up context is
  user/session/scope-bound and expiring; reauthorize every referenced record and
  current account scope on every turn. Context tokens never grant permission.
- Review the exact Assistant POST route's mutation locks and replace its
  coordination with a bounded Assistant-only path. Preserve synchronization for
  operational writes and all authentication, CSRF, scope, throttle and audit
  controls; provider waits must not hold account operational-write locks.
- Preserve read-only behavior, six-match farmer lookup, bounded aggregates,
  separate units, missing-data notices and veterinary Animal Health restrictions.
  Use protected named-route links and text-only output. No implicit file upload,
  saved chat history, new data disclosure, record changes or autonomous tools.
- Measure query count, payload size, latency and provider usage using synthetic
  fixtures. Test multi-turn references, ambiguity, prompt injection, scope
  changes, context tampering, zero record disclosure, concurrency and failures.
  Fakes prove boundaries; any authorized real-provider evaluation uses only
  approved non-sensitive context and a bounded budget.
- Keep the installed Laravel AI SDK and Blade/JavaScript infrastructure. Do not
  add vector databases, streaming, additional agent frameworks or queues without
  a concrete requirement and verified Hostinger support. The owner's RAG request
  is implemented as bounded local BM25 over reviewed workflow passages, strict
  structured generation/source validation and a versioned general-help cache.
  Read [docs/ASSISTANT_RAG.md](docs/ASSISTANT_RAG.md); never ingest private files,
  forward raw chat or cache operational answers. No general cache clear; preserve
  session namespaces and NDVI/Assistant counters.

The implementation plan is the detailed contract for UX, architecture, query
semantics, privacy, performance targets, evaluation and release. Keep
`resources/assistant/knowledge` accurate to implemented controls: these reviewed,
allowlisted Markdown passages are runtime provider evidence. The office guide
is the curation index. Citation membership does not prove answer entailment.

## Validation commands

Run from the repository root with a supported PHP executable and Composer.
Confirm the actual PHP version; the developer machine may differ from Hostinger.

**Before running tests:** `phpunit.xml` forces testing and in-memory SQLite;
fixtures use a random encryption key, and OpenAI's real key is hidden from tests.
Some suites create SQLite schemas, while older transaction-based suites depend
on an imported legacy schema and cannot pass against an empty database.
Confirm disposable isolation and absence of cached production configuration first.
A transaction is not permission to use an office database. Never run tests in a
production checkout or reuse production keys/data for fixtures.

```sh
git status --short
php -v
composer validate --no-check-publish
composer audit --locked
php vendor/phpunit/phpunit/phpunit --filter=RelevantTest
php vendor/laravel/pint/builds/pint path/to/changed.php
php vendor/laravel/pint/builds/pint --test path/to/changed.php
php -l path/to/changed.php
git diff --check
```

`RelevantTest` and `path/to/changed.php` are placeholders for affected tests and
files. Do not assume custom Composer test/lint commands exist; inspect the
current scripts. Test behavior, permissions, municipality isolation, validation,
concurrent edits and important failure paths rather than mirroring the code.

Run relevant `tests/JavaScript/*.test.cjs` files with `node --test`. Compile Blade
using `php artisan view:cache` and inspect `php artisan route:list` when those
parts change, only in a safe local environment. Build Vite when its entry points
change and use browser checks for interaction/layout changes.

Before dependency work, inspect whether `vendor` is linked to another checkout;
install and verify separately if it is. Do not alter another project's libraries.
Use explicit changed-file paths for Pint if its automatic discovery inspects a
linked checkout, and verify that files were actually checked.

Report exact results and omissions. Focused tests do not establish a full-suite
pass, and static inspection does not establish browser/provider behavior.

## Prioritized improvement work — instructions, not completed changes

Revalidate these findings before implementation. Handle each as a focused,
reviewable change within the owner's requested scope, with regression tests and
updated documentation. Do not start the entire list automatically.

### 1. Safe, repeatable automated checks

- Add a bootstrap that selects disposable SQLite and in-memory cache/session/
  mail, with a random process-only application key, before application providers
  boot. Reject cached operational configuration and inherited database URLs.
- Test the guard with deliberately unsafe synthetic environment settings.
- Make legacy tests self-contained using a reviewed synthetic baseline. MySQL
  backup/restore checks need a separately isolated MySQL environment.
- Add documented, reliable test and changed-file formatting commands once the
  underlying checks work. Never bypass isolation to make a test pass.

### 2. Consistent audit privacy

- `AuditTrail::cleanValues` and its nested helper currently apply different
  exclusions. Use one policy at every depth, including array-convertible objects;
  prevent unsupported serialization from bypassing that policy.
- Review activation codes/hashes, API keys, authorization/cookie data, birth
  dates, contact numbers and protected paths alongside password/token fields.
- Preserve protected-only events by recording changed field names without
  their values. Keep existing actor and geographic ownership rules.
- Office audit URLs currently retain query strings. Protect them consistently
  instead of limiting query-string omission to farmer portal routes.
- Verify persisted events, nested data, sensitive-only edits and isolation.
  Historical audit cleanup requires separate owner authorization.

### 3. Dependency security and framework compatibility

A read-only Composer audit on September 24, 2026 reported **41 advisory records
across 11 packages** in the existing lockfile. These are feed entries, not 41
independently confirmed exploits; some entries describe the same issue. Rerun
the audit because advisories and available patches change.

These are historical findings from the older lockfile. Runtime `7d36fff` deployed
the October 11 framework/SDK upgrade and its verified lockfile to Hostinger; the
release audit reported no advisories. See
[docs/LARAVEL_12_AI_UPGRADE.md](docs/LARAVEL_12_AI_UPGRADE.md) for deployed versions,
tests and limitations. Revalidate the candidate lockfile before another release
rather than treating any historical advisory count as current.

- Review compatible Guzzle/PSR-7, CommonMark and Symfony updates and their
  dependencies. Test authentication, HTTP handling, uploads, exports, maps and
  external-provider failures against the resulting lockfile.
- Preserve the verified framework upgrade's PHP, Sanctum, validation, middleware
  and dependency compatibility. Repeat the relevant disposable integration gates
  for future dependency changes; supporting-library patches alone do not establish
  a safe framework release.
- Review the maintainer's [email validation advisory](https://github.com/laravel/framework/security/advisories/GHSA-5vg9-5847-vvmq),
  [temporary signed URL advisory](https://github.com/laravel/framework/security/advisories/GHSA-crmm-hgp2-wgrp)
  and [wildcard file validation advisory](https://github.com/laravel/framework/security/advisories/GHSA-78fx-h6xr-vch4).
  Assess the affected application paths and use the published patched versions.
- Do not suppress advisories, ignore platform requirements or update dependencies
  directly in production. This documentation task applies no dependency changes.

### 4. Module quality, consistency and performance

- Consolidate duplicated validation, ownership checks, formatting and business
  rules using the existing services and components.
- Add missing permission/isolation coverage before structural refactoring.
- Standardize forms, errors, labels and loading states within the touched module
  rather than restyling unrelated screens.
- Profile growing geofence data and fix the demonstrated query, payload or
  rendering bottleneck. Record measurable improvement and remaining limits.

## Database and release boundaries

The repository has an incomplete legacy migration baseline. Never use a blanket
`migrate`, `migrate:fresh`, reset, restore or `DatabaseSeeder` to repair a working
database. Build explicit disposable schemas for tests; production migrations
must be individually reviewed against the actual baseline.

Reference geofence seeders are explicit, atomic/idempotent imports. Keep source
checksums, provenance, geometry validation and independent city scopes intact.
They must not create accounts or operational demo records implicitly, or run as
part of ordinary deployments. Planning references are not survey-grade borders.

Consult the relevant `docs/*BOUNDARY_SOURCES.md` file. Preserve valid MultiPolygon
point contacts while rejecting shared lines and interior overlaps. Naga City
and Puerto Princesa retain their separate supervising scopes. Region grouping
does not implicitly issue accounts or alter unrelated default scope settings.

For an authorized release, follow [docs/GITHUB_DEPLOYMENT.md](docs/GITHUB_DEPLOYMENT.md):
verify a private backup, push the reviewed commit to GitHub, then pull it on
Hostinger with `git pull --ff-only`. Apply only approved migrations/seeders,
mirror changed public assets to both public directories, refresh the appropriate
caches and verify sign-ins, scope isolation and data preservation. Never bypass
GitHub by copying source directly into production.

Install reviewed locked dependencies with the documented production options
when needed; do not run `composer update` on the server. Confirm the deployed
commit, keep backups outside the web root and avoid destructive asset syncing.

## Definition of done

For an implementation request, the workflow must work through interface and
persistence; permissions, municipality isolation, validation, privacy and stale
write protection must hold; payloads/queries must remain reasonable; meaningful
checks must pass; and documentation must match. Preserve unrelated changes and
state what was not tested or deployed. For a documentation-only request,
completion means accurate, usable guidance—not application changes.
