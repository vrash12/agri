# Isolated staff demonstration

Created October 21, 2026 at the project owner's explicit request.

## Access and scope

Open https://demo.agri-lgu.online/login (moved from `demo.agritarlac.online` on
December 7, 2026; the old address redirects). The single demonstration account has the normal `municipal_staff` role in **Demo Municipality**. Its email is a sign-in identifier, not a provisioned mailbox. Credentials are held in private operator files outside this repository; do not commit them or put real personal information in this workspace.

Staff can use farmer records and cards, parcel/agronomy records, assistance, harvests, animal-health services, cooperatives, machinery, backups, dashboards and reports with their existing permissions. LGU Settings is read-only for this role. Account administration and audit access remain denied. This does not expand restricted visitor privileges in production.

## Deployment and isolation

The demo is a private copy of runtime `007adc417444935fefc8b3b7061fa6cc0cc81043`, with a conspicuous synthetic-data banner, separate database/user, application key, host-only session cookie, cache namespace and storage. The schema-only copy contains 27 tables; no production rows were imported. The demo database user was verified unable to read the production users table. Private application files and environment remain outside the document root. Both the front controller and web-server rules reject access through the production hostname's `/demo/` path. Robots indexing is disabled.

The demo has four synthetic farmers and four hypothetical parcels in its assigned municipality, sample assistance/harvest records, three animal services, a cooperative, two machinery records, a backup sample and an LGU profile/public page. One additional synthetic farmer in another municipality supports scope-denial verification and is not accessible to the demo account. Fictional registry references are not official registrations.

Following the owner’s explicit “configure it” instruction on October 21, the isolated demo now uses the existing OpenAI, Copernicus and Google Maps provider credentials, transferred privately on the same server. Provider billing and upstream quotas are shared with the existing accounts; the database, sessions, application key and storage remain separate. Secrets remain outside source control and the public root.

The demo enforces these local provider reservation ceilings:

| Service | Daily requests | Monthly requests |
| --- | ---: | ---: |
| AI Assistant | 20 | 200 |
| Satellite statistics and images combined | 10 | 100 |

Assistant user allowance is also 20/day. Automatic climate satellite refresh is disabled. Google map loads and exports retain the application’s existing controls and provider restrictions; they have no new daily billing cap. These request ceilings are not dollar spending caps. Server-side OpenAI uses the existing model, official endpoint and `store=false`; no model migration was performed. Fail-closed bootstrap checks preserve database/session isolation and reject expanded AI/satellite ceilings or enabled automatic satellite refresh. Configuration backup and rebuild affected only the demo; provider counters were preserved.

Verification produced a live AI response with 1,314 input and 224 output tokens. Browser chat answered farmer-card guidance and rendered a requested follow-up as an ordered list. The interactive map reached Ready with all four parcels; the authenticated static-map endpoint returned a valid image with HTTP 200. Copernicus statistics succeeded for September 1–7, 2026 with two observations, neither containing usable unmasked pixels for the sample parcel. A separate true-color image request returned a valid 11×12 PNG. Cloud/coverage gaps are preserved and are not converted into invented vegetation readings. Private provider verification receipts are retained outside the repository.

Production runtime and environment were preserved. A private verified production backup preceded setup, and a separate verified demo backup followed verification. This private deployment does not add a production migration or change the main application's role logic. The demo is a pinned copy and needs its own reviewed update when the main application changes.

## Verification

HTTPS login succeeded in the browser and server HTTP checks. Twenty-eight staff pages returned 200. Additional HTTP checks verified farmer creation, persistence, update and deletion; foreign municipality assignments were rejected; foreign farmer, account administration and audit access were denied; a stale edit returned validation failure without overwriting newer data. Temporary verification records were removed. Final dashboard returned 200 with the demo notice. Repeated broad verification requests hit existing throttles; a bounded final check passed after the limit window, without changing rate limits.

The public root contains no environment file. Production environment checksum remained unchanged. The demo backup verified all 27 tables with one user and five synthetic farmers. Private setup, verification and backup receipts are retained outside the web root and repository. Credentials and receipt paths should not be published.

## Update to the released November version — December 7, 2026

At the owner's request ("update the demo to the latest version"), the demo now runs
the code of released runtime `3ea2ade` (GitHub `main`, the same code production
serves), replacing the pinned `007adc4` copy. It adds the November features: period
reports archive, comparison rates/CSV, harvest import and reminder, natural Assistant
answers and barangay breakdowns, Ask the map, the field-visit priority layer, parcel
briefings, category-only crop advice and phone card layouts. Unreleased local work
(for example the Expo farmer app) was not installed.

- **Method:** the tree was exported from the production repository at `3ea2ade` into a
  private staging directory, the demo `.env`, `vendor` and `storage` were carried over,
  and the five demo-only edits were re-applied by an anchor-checked script: the
  isolation/provider guard in `bootstrap/app.php` and the DEMO WORKSPACE banner in the
  login, welcome, farmer-portal and office layouts. The directories were swapped during
  a short maintenance window. No Composer dependency change was needed; the optimized
  autoloader was rebuilt.
- **Database:** only `2026_11_24_000100_create_generated_reports_table.php` ran, by
  explicit path. The demo migration log still shows three October migrations as
  pending although their tables exist from the copied schema; never run a blanket
  `migrate` on the demo.
- **Public files:** 44 added/changed files under `public/` were mirrored into the demo
  public directory without deletion; the demo `index.php` host guard and `.htaccess`
  were kept.
- **Backups (private, outside the web root):** a verified demo database dump
  (27 tables, 68 rows), and archives of the previous application and public directory,
  in the demo's private `update-20261207` folder; the previous application directory
  is also retained beside the new one for rollback.
- **Verification:** HTTPS `/login` and `/` return 200 with the banner; guests are
  redirected from reports and harvest import; four served assets match Git byte for
  byte. A server-side render as the demo staff account returned 200 with the banner for
  dashboard, reports, report form, harvests, harvest import, farmers, assistance,
  Animal Health, Backup Folder and a parcel crop-guidance page; audit trail (404) and
  account management (403) stay denied. Data preserved: 5 synthetic farmers, 1 account,
  reports table empty. Production HEAD, environment and entry-point fingerprints were
  unchanged before and after.
- **Not done:** no browser walkthrough with the demo login, no live AI or satellite
  request, and no new synthetic data. The demo has no scheduler entry, so automatic
  monthly reports do not run there; reports are generated on request.

## Evaluation sample data — December 7, 2026

At the owner's request, a richer fictional dataset was added to Demo Municipality so
external evaluators (for example DA-BSWM) can explore the GIS and reporting features.
Nothing was copied from production; every name carries "(Sample)" and every record a
synthetic-demo note. Added in one transaction by a deterministic, guarded script that
refuses any database except the demo's and refuses to run twice (marker audit event
`demo_sample_expanded`):

| Added | Count |
| --- | ---: |
| Synthetic municipal boundary (active) around six fictional barangays | 1 |
| Farmers (6 per barangay set; some without parcels, FFRS or farm location on purpose) | 42 |
| Parcels, non-overlapping, all inside the boundary | 42 |
| Crop seasons, 2025–2026 dry and wet (rice, corn, vegetables, root crops, fruit, legumes) | 162 |
| Assistance releases, 2025–2026 (seeds, fertilizer, soil amendment, fisheries) | 219 |
| Harvest records in mixed units; 2026 wet fruit/vegetables left unharvested for the reminder | 115 |
| Animal Health services | 28 |
| Cooperatives / memberships | 2 / 24 |
| Machinery units | 6 |
| Imported-workbook rows (active, Outside LGU, Delisted) | 24 |

October and November 2026 monthly reports were then generated into the archive
(4 each). In-transaction checks confirmed all 46 Demo Municipality parcels lie inside
the boundary without overlaps and the isolation municipality stays inaccessible. A
verified pre-load backup (28 tables, 69 rows) is in the private `update-20261207`
folder. No field-visit records or satellite history were added, so the priority
layer's "overdue visit" and "falling readings" reasons appear only after evaluators
record visits or run satellite checks. Parcel positions are fictional and are not
verified against real land cover.

## External evaluator accounts — December 7, 2026

Three accounts were created for an external technical evaluation. Each has the normal
`municipal_staff` role in Demo Municipality, so evaluators can try every staff workflow
on synthetic data and their actions are audited separately. Sign-in identifiers and
credentials are kept only in private operator files; never record them, or how strong
they are, in this repository. Staff accounts have no automatic expiry: set `is_active`
to false for all three when the evaluation ends.

## Address move to demo.agri-lgu.online — December 7, 2026

At the owner's request the demo's primary address became `demo.agri-lgu.online`.
Because `agri-lgu.online` is a parked alias of the production website, hPanel cannot
create a subdomain on it (the form silently recreates the `agritarlac.online` one).
The owner chose to remove the old subdomain first; that attempt failed the same way and
recreated `demo.agritarlac.online` within about a minute. The working route was a
separate empty PHP/HTML website for `demo.agri-lgu.online` on the same Business plan. It
received an automatic Let's Encrypt certificate.

- The new site's document root holds a copy of the demo public files. Its front
  controller and `.htaccess` accept only `demo.agri-lgu.online`, and it loads the same
  private application, database, cookie and storage.
- Demo `APP_URL` and the bootstrap isolation guard now expect
  `https://demo.agri-lgu.online`. The stale config cache had to be removed before
  `config:cache`, because the guard correctly rejected the old cached URL.
- The old `public_html/demo` folder only issues a 301 to the new host, keeping path
  and query. Its previous files remain for rollback.
- The demo database, the demo public folder and the replaced config and entry files
  were backed up privately first. Hostinger's deletion warning mentions "associated
  databases", but the demo database was unaffected.
- Verified: HTTPS 200 with banner, `noindex` and host-only secure cookie; HTTP→HTTPS
  and old-host redirects; twelve staff pages render as the demo account; audit/admin
  remain denied. Production commit, `.env` and entry-point checksums were unchanged.

Future demo asset updates must be mirrored to the new site's `public_html`.

## Operations

Do not grant this account production access or add real data. Keep the separate database, hostname guards, cookie scope and storage when updating. Review updates against the main repository, retain the demo banner, and back up the demo before changes. The demo does not automatically reset edits; coordinate sample restoration with the owner. Disable the demo account and remove hosting access when the demonstration is no longer needed.
