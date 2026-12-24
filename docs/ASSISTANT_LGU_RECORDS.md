# LGU record retrieval and Assistant UX

Status: deployed October 25, 2026 in runtime `cdbc85c`; see [the verified release](OPERATIONAL_RELEASE_2026_10_25.md). Local test checkpoints and remaining acceptance limits are retained below.

## Expanded scoped records — November 25, 2026 (local, not deployed)

The assistant reads more supported operational sources through fixed, authorized
local queries. “Read all our LGU records” and “Summarize all records in my scope”
return an eleven-source overview, including active office profile/publication
coverage, saved field checks by crop year and office climate assessments by
observation year. Climate records can be updated by staff: their coverage is not a
historical event archive, live forecast or diagnosis.

“Tell me about farmer Juan Dela Cruz”, “Show the full record of farmer Juan Dela
Cruz” and “Ipakita ang buong tala ni Juan Dela Cruz” use the existing literal
name/ID lookup. Names return up to six signed choices, and selecting a match is
required before follow-ups. A complete canonical ID may resolve directly.
“Show all their records” then combines these sources:

| Source | What the selected-farmer reply reads |
| --- | --- |
| Farmer registry | Name/system ID, office, declared area, farm location/ecosystem; RSBSA/FFRS presence only |
| Parcels and crops | Saved parcel count/area and crop types for the chosen crop year |
| Assistance and harvests | Same-LGU linked records for the chosen year; units remain separate, with explicit incomplete/undated and first-ten-group caveats |
| Retained workbook | Linked Active, Outside LGU, Delisted and unknown-status row counts; rows are not distinct people |
| Cooperatives | Same-LGU membership count and at most five cooperative names with a remainder notice |
| Machinery | Direct farmer assignments and saved availability; cooperative membership does not assign its equipment to a member |
| Field checks | Valid linked saved observations and latest recorded follow-up status per parcel/season; earlier boundary context can remain in history, so these are not current-condition or overdue-work findings |

`AssistantFarmerDetails` re-reads farmer ownership before reading linked records.
Even System Owners cannot join a selected farmer to a different municipality's
release, crop, workbook row, cooperative, machinery or field check. Plot ownership
must match the recorded farmer. Optional missing tables/columns are labeled
unavailable, and unrecognized statuses are disclosed. Current profile/relationship
data never become historical just because annual activity uses a chosen year.

The scope overview uses `AssistantScopeRecords`; all source policies are checked
before operational reads. Veterinary accounts keep Animal Health-only access.
Visitor, evaluator, inactive and unassigned accounts do not gain farmer access.
Existing encrypted references, stale-choice handling, rate limits and audit
metadata remain unchanged. The chat renders at most twelve application-owned
source links, retaining same-origin validation, and six limitations.

This is not arbitrary SQL, a database dump or a model trained on LGU records.
Contacts, birth dates, official registry-reference values, credentials, account
contents, audit logs, raw workbook payloads, notes and files are excluded. Animal
Health owner names cannot establish a farmer link. Satellite observations remain
in the existing context-validated parcel workflow, not this database summary.
Private questions, responses and records never enter external inference or help
caches. Large result sets use aggregate counts and bounded lists; source pages
retain access to full authorized details.

Release the new Reporting services, changed Assistant/Reporting PHP, shared chat
view and `public/js/office-assistant.js` together. Rebuild optimized autoloading and
view/route caches through the existing deployment procedure. No migration,
environment change, data import, paid request or general-cache clear is required.
Production has not been changed for this enhancement.

Verification: 1,260 Assistant/architecture PHP tests passed with 11,724 assertions;
all 381 JavaScript tests passed. New cases cover natural lookup and signed
selection, current/annual follow-ups, municipal/provincial/regional/owner scopes,
invalid cross-LGU relationships, unavailable sources, private-field exclusion,
provider isolation and bounded responses. A separate synthetic MariaDB transaction
verified the full farmer/overview queries and JSON follow-up grouping, then rolled
back every fixture; both reads together took 1.074 seconds locally (not a load
benchmark). Pint, Blade compilation, route inspection and diff checks passed.
No live provider request, production mutation, physical-device check or staff
acceptance was performed for this change.

## Natural, direct record replies — November 25, 2026 (local, not deployed)

Record replies now open with one or two plain sentences that answer the question
with the area name and period ("Sample Town has 8 registered farmers. 4 of them
(50.0%) have a saved parcel boundary."), then a short numbered breakdown and at
most one "Note:". Jargon such as "unique linked beneficiaries" is replaced with
plain words. Composition stays local (`App\Modules\Reporting\Application\RecordReplyText`);
no record value, raw message or thread reaches a provider.

`App\Modules\Assistant\Application\AssistantRecordFocus` recognizes one supported
subject — one assistance input from `RiceSeedDistribution::INPUT_CATEGORY_LABELS`
(plus seed/fisheries groups), one commodity from `HarvestRecord::COMMODITY_LABELS`,
recipient counts, or one registry gap (no parcel, no FFRS, no farm location) — and
answers it directly. The rest of the question still passes the existing subset,
place and period guards, so a second subject or extra filter clarifies with no
record query. The subject persists as an optional, validated `focus` in the
encrypted follow-up context (invalid values fail closed; older tokens still work).
Generic "seeds"/"binhi" now means seed categories only. Clarifications now say
what can be answered with an example. "How many animals were vaccinated" still
clarifies (no service-type focus yet). `OfficeRecordReader::answerTask()` gained an
optional `?string $focus = null`. Evaluation: `tests/Feature/AssistantAnswerQualityTest.php`
(49 realistic questions; 17 previously clarified or returned the wrong report).

## Barangay breakdown — November 24, 2026 (local, not deployed)

A new `barangays` record task answers questions such as "farmers per barangay",
"assistance by barangay 2026", "brgy breakdown", "magsasaka sa bawat barangay" or
"ani kada barangay" for the signed-in account's own area. It is local and read-only:
no provider call, no record text in prompts, no generated SQL, scope from
`MunicipalityAccess`.

- **Grouping:** municipality plus the trimmed, case-insensitive `farmers.farm_location`.
  Blank, null and `UNKNOWN` go on a separate "location not recorded" line. Provincial
  and regional accounts see `Location (Municipality)`, so equal names in different
  towns never merge. Farm location is free text, not an official barangay list.
- **Figures:** current registered farmers and farmers with saved parcels; for the
  reporting year, assistance releases and farmers served and harvest record counts,
  placed by the linked farmer's location only when the link is valid and
  same-municipality (others are counted as not placed). Harvest quantities and units
  are never added together.
- **Bounds:** top 10 locations by registered farmers plus a remainder line; about
  eight grouped queries regardless of the number of locations. No farmer names or IDs.
- **Still clarifies:** a named barangay, another municipality, rankings ("top", "rank"),
  commodity/gender/private-field filters, months and multiple years. Farmer-name
  lookups such as "Find farmer Barangay …" keep working.
- Veterinary, visitor and inactive accounts are refused. Files:
  `app/Modules/Reporting/Application/AssistantBarangayReport.php`, wiring in
  `AssistantRecordTopics`, `AssistantIntentResolver`, `AssistantNextSteps`,
  `AssistantOperationalReports`, `AssistantRecords`, and one phrase in
  `resources/assistant/knowledge/office-assistant-help.md`. Tests:
  `tests/Feature/AssistantBarangayReportTest.php` (9) and
  `tests/Unit/AssistantBarangayIntentTest.php` (64 cases); all existing Assistant suites pass.
  Verified on SQLite only; on MySQL's case-insensitive collation accented and plain
  spellings may group together.

## Record coverage

The Assistant answers supported record questions through fixed local database
queries after office authentication, policy authorization and `MunicipalityAccess`
scoping. It does not send private rows to a model or let generated SQL choose the
records. Counts are calculated again for each request; they are not cached help.

| Ask | Data and meaning |
| --- | --- |
| Summarize our LGU records for 2026 | Eleven source groups with the local November 25 expansion: registry/mapping, assistance, harvests, Animal Health, retained workbook rows, seasonal crops, cooperatives, machinery, LGU setup, saved field checks and climate-report coverage |
| Summarize registry sections | Retained active, Outside LGU, Delisted and unrecognized-status rows; these are rows, not distinct people |
| Show outside LGU records | Outside LGU rows, valid same-LGU links and distinct linked farmers; outside addresses do not transfer ownership |
| Show delisted rows | Retained Delisted rows only; stale farmer links do not establish active registrations |
| Show seasonal crop records for 2026 | Valid parcel-season classifications, distinct parcels and excluded invalid links; no inferred planted area, section count or production |
| Summarize cooperatives | Cooperative counts and distinct valid same-LGU member farmers; no eligibility inference |
| Summarize machinery | Saved availability, unrecognized status and the inventory's maintenance-attention rule |
| Show LGU profile setup | Active offices, configured profiles, logo/signatory coverage and published page counts; publication does not verify DNS or HTTPS |

Existing annual assistance, harvest and Animal Health reports, farmer search,
selected-farmer details and data-quality reports remain available. Veterinary
accounts retain only their authorized Animal Health records and help. A broader
account receives its authorized scope, not a caller-selected municipality.

Current registry/setup/inventory values are labeled separately from records for a
stated year. Quantity units are never added together. Optional missing tables
produce an unavailable message rather than a fabricated zero. Cross-LGU linked
records are excluded where the report requires an owned farmer or parcel.

The October 25 refinement explicitly rejects reporting years on current-only
workbook, cooperative, machinery and LGU setup reports, including a year-only
follow-up. These sources have no historical snapshots; clarification clears the
old context and does not query those operational tables or call a provider.
An earlier annual report's context does not prevent a new request for current
records. Crop reports and other supported annual reports retain their year handling.
Additional exact phrases include “How many farmers are delisted?”, “Ilan ang
delisted na magsasaka natin?” and “Show LGU profile setup”; additional geography,
private fields or other unsupported qualifiers are still rejected.

This is broader supported reporting, not unrestricted access to every field.
Private contacts, birth dates, source payloads, uploaded files, credentials,
accounts, audit contents and field notes are not added to model context. Unsupported
subsets, exclusions, status/age filters, rankings, arbitrary geography and multi-year
requests ask for clarification or direct users to the appropriate register. They
must not silently return a broader total. No autonomous write, web search, provider
refresh or private-document ingestion is introduced.

## Evidence and interface

Record replies carry application-owned evidence: account scope, reporting basis,
query time and fixed links to the source registers. The query time is not a claim
about the source's latest update. Figures describe saved records; missing events
and concurrent edits can affect their completeness. Several aggregates run as
separate reads, not a single point-in-time database snapshot.

The chat shows a keyboard-accessible Sources and coverage disclosure, at most
twelve source links and bounded limitations. The renderer accepts only same-origin
links, rejects credentials and unsafe protocols, and renders text without HTML.
Starter cards preserve drafts and stage an editable prompt. Stop checking cancels
the browser request and offers Retry; late responses cannot replace a newer request.
Canceling the browser does not promise cancellation of already-started server work.
Numbered replies, gradual display, reduced-motion support and role-specific prompts
remain intact. Mobile controls account for the available viewport and safe areas.

## Reviewed help retrieval

`registry-sections` and `lgu-settings` add reviewed workflow guidance. The corpus
contains 44 passages across 41 canonical topics, within the existing 48-entry,
80 KiB, three-passage, 7,000-character retrieval bounds. Each passage remains
limited to 2,400 characters. Provider inputs remain canonical questions and
reviewed public workflow material, never raw questions or prior record replies.

Generated and cached help must cite the first, primary retrieved passage.
Secondary-only citations fail validation and use reviewed fallback text. Primary
and secondary citations may appear in either order. This checks provenance and
source selection; it does not establish semantic entailment or guarantee perfect
answers. Existing allowance accounting, single-flight locks, cache identities,
failure behavior and agriculture-only topic restrictions remain in force.

## Verification

- October 25 refinement: the broad PHP checkpoint passed 2,093 tests / 36,374
  assertions, with seven engine-specific backup checks skipped on SQLite. The
  new current-period and wording cases initially reproduced six failures, then
  all 57 LGU intent/conversation tests passed with 508 assertions after correction.
  The final affected run passed 1,078 tests / 9,442 assertions, including Assistant,
  finder, satellite and architecture suites; see the operational UX receipt.
- Integrated Assistant PHP checks: 980 passed / 7,334 assertions, covering local
  routing, record aggregates, role/municipality isolation, context follow-ups,
  unsupported filters, retrieval, provider failures and privacy.
- Assistant and existing JavaScript suites: 344 passed at the Assistant checkpoint.
  Source rendering, cancellation, stale responses, safe links and draft preservation
  are included. Later parcel/satellite work has its own verification receipt.
- After the final help text edit, knowledge retrieval and RAG checks passed again.
- After the parcel guide label update and formatting, 162 focused checks passed
  with 2,515 assertions across retrieval, LGU routing/conversations/aggregates,
  parcel presentation and architecture.
- A separate architecture check identified the fresh-installation date helper as
  missing from the declared shared support inventory; it is now registered there.
- Normal signed-in browser requests against isolated synthetic MariaDB records
  returned the expected scoped overview and Outside LGU row totals, source links,
  period and query timestamp. Desktop and emulated phone layouts and keyboard
  source-disclosure activation were inspected. This is not physical-device,
  screen-reader audio, staff acceptance or production verification.
- With added synthetic crop fixtures, normal browser questions returned two
  valid parcel-season records for 2026; “What about 2025?” retained the crop task
  and correctly returned zero records for that year, with matching evidence.

The browser harness has isolated keys, sessions, storage and synthetic data.
Provider traffic is blocked or explicitly faked; no live-provider accuracy or
production data acceptance is claimed by these checks.

## Release dependencies

No migration, dependency, provider setting, model change or operational data write
is required for this follow-up. Release the Assistant and Reporting PHP, knowledge
corpus, shared Blade partial, CSS and JavaScript together. The source links rely
on the pending scoped farmer workbook section route/view, so include that existing
change in the reviewed release or do not release these links independently.

Build optimized autoloading and the normal configuration/route/view caches after
the reviewed deployment. Mirror the public CSS/JavaScript where hosting uses a
separate web root. Preserve general cache, provider counters, session namespaces,
environment values and existing data. The separate baseline/fresh-installation
work does not authorize running the full migration chain against production.

See [Office Assistant](OFFICE_ASSISTANT.md), [help RAG](ASSISTANT_RAG.md),
[workbook sections](FARMER_WORKBOOK_SECTIONS.md) and
[deployment instructions](GITHUB_DEPLOYMENT.md).
