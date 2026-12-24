# December features — December 24, 2026 release

Status: **deployed December 24, 2026.** Runtime `9771500` is live at
https://agri-lgu.online, installed by fast-forward from `a9f1483`.

## What goes live

| Area | Change | Guide |
| --- | --- | --- |
| Messages | Farmers and their own LGU office can message each other; offices publish announcements | [FARMER_LGU_MESSAGING.md](FARMER_LGU_MESSAGING.md) |
| Soil maps | System Owner/Super Administrators upload soil and land-suitability maps, shown on parcel guidance | [SOIL_REFERENCE_LAYERS.md](SOIL_REFERENCE_LAYERS.md) |
| Water sources | Irrigation registry, parcel-map layer and parcel coverage | [WATER_SOURCES.md](WATER_SOURCES.md) |
| Methods page | Printable rules and thresholds, from live settings | [EVIDENCE_METHODS.md](EVIDENCE_METHODS.md) |
| Farmer card | New design, LGU logo and the signatory's stored signature | [LGU_SIGNATORY_SIGNATURE.md](LGU_SIGNATORY_SIGNATURE.md), [FARMER_CARD_REDESIGN_2026_12_15.md](FARMER_CARD_REDESIGN_2026_12_15.md) |
| Parcel map | Expand map, overlap and season checks, parcel comparison, saved satellite timeline | [GIS_MAP_ASSISTANT.md](GIS_MAP_ASSISTANT.md) |
| Assistant | Whole-scope summaries and selected-farmer details, answered locally | [ASSISTANT_LGU_RECORDS.md](ASSISTANT_LGU_RECORDS.md) |
| Design | Grouped menu, simpler record pages, phone layouts | [UX_REFRESH_2026_12_15.md](UX_REFRESH_2026_12_15.md) |
| Reliability | Barangay reference accepts CRLF checkouts; the risk map survives a missing overlay | [PRODUCTION_FIX_2026_12_07.md](PRODUCTION_FIX_2026_12_07.md) |

**Stays off:** the farmer mobile API. `FARMER_MOBILE_ENABLED` is absent in production and
defaults to false, so `/api/farmer-mobile/*` answers 404. `mobile/farmer-app` is source
code only; no app is built or published.

No Composer or npm change for the web application, no new environment value, no account
change and no provider request.

## Corrected during the release review

Two independent code reviews found no blocker and no cross-municipality leak. Fixed:

- An unrelated helper added to `GeoGeometry.php` would have changed the satellite history
  cache key and hidden every parcel's saved readings. It now lives in `PointInPolygon`, and
  `GeoGeometry.php` is unchanged from production.
- A failed database write could have put a private message in the log. Only the kind,
  office and SQL state are logged now.
- An office could keep writing to a farmer who had moved to another LGU. The old thread is
  now read-only and says why.
- `lgu_announcements.published_at` has an explicit default, so older MariaDB versions do not
  reset it when an announcement is withdrawn.
- Overlaps between very detailed parcels showed an invented 100%. They now read "size not
  measured". The overlap check also validates only parcels near the ones being checked.
- The saved satellite timeline slider can be dragged and keeps keyboard focus. Readings
  found with a different cloud filter start a new series.
- Mobile sessions have separate request limits instead of sharing one per network address.
- Typed addresses of not-yet-migrated records answer 404 instead of 500; oversized irrigation
  drawings are refused before the slow checks; KML in unusual encodings is refused.

## Database changes

Four additive migrations, run by explicit path only. They create six tables and add one
nullable column. They change no existing row.

```text
database/migrations/2026_12_07_000100_create_farmer_messaging_tables.php
database/migrations/2026_12_10_000100_create_soil_reference_layers.php
database/migrations/2026_12_10_000200_create_water_sources_table.php
database/migrations/2026_12_22_000100_add_signatory_signature_to_municipality_profiles.php
```

Rehearsed on a disposable MariaDB 10.4 database built from production's table definitions
(structure and migration receipts only, no records) with fictional rows:

- Before the migrations: 26 office, sign-in and portal pages worked, and unfinished
  features answered 404.
- After: existing tables other than `municipality_profiles` kept identical checksums and
  counts. Messages, announcements, water sources, a soil map upload, a signature upload,
  the farmer card and local Assistant answers all worked, and another office was refused.
- Undoing all four returned the database to its original 28 tables, and applying them again
  worked.
- The application's own backup of all 34 tables restored into an empty database with
  identical checksums, including a message with accents, emoji, quotes and line breaks.

Production uses MariaDB 12.3 with strict mode.

## Verification

- PHP: the full suite ran on a clean copy of commit `a8d787c`: 2,572 tests, 41,181
  assertions, 7 skipped and 2 failures. Both failures were one omission: the new
  `PointInPolygon` helper was missing from the approved shared-code list in `ModuleMap`.
  That list is read only by the structure tests. After the one-line fix the structure tests
  pass (5 tests, 1,846 assertions); the full suite was not repeated for it.
- The 7 skipped tests check database backups and refuse any database except in-memory
  SQLite. The MariaDB backup and restore above was run in their place; it does not cover
  backup retention or rejection of damaged files.
- JavaScript: 452 tests passed. Mobile app: 16 tests and the type check passed.
- The satellite history files and calculations match production, so saved readings stay
  readable.
- The timeline slider was dragged in Chrome at 1000 px and 390 px without errors.
- Configuration, route and view caches build; 232 routes load.
- No file added by this release clashes with an untracked file on the server.

Not tested: a signed-in Google map, live AI or satellite requests, physical
phones, screen readers and a printed card.

## Production receipt

- Private backup verified first: 28 tables, 11,597 rows, the previous public files, the
  autoloader, caches and revision, in `~/.private/features-release-20261224`.
- Before installing, the code was staged privately on the server under PHP 8.3.38: 87
  changed PHP files parsed, and routes, views and configuration built.
- Maintenance lasted 7 seconds. The environment file is unchanged and tracked files are clean.
- 34 tables. The six new ones are empty. Among existing tables only `migrations` (28 → 32
  receipts) and `municipality_profiles` (the new empty column) differ from the backup.
- 29 page checks with existing accounts passed in a transaction that was rolled back, with
  outside requests blocked. Another town's farmer record, card and parcel were refused, and
  so were messages for provincial and system accounts. The slowest took 407 ms.
- Public pages return 200, private pages lead to sign-in, the mobile API returns 404, and all
  23 public assets match Git. No new application log entries.
- Saved satellite readings are readable. No `cache:clear`, account or provider operation ran.
- Not done: a real sign-in in a browser, a sent message, or a signature or soil map upload on
  the live site.

## Installation steps followed

1. Fetch GitHub, confirm `main` is still at `a9f1483`, then push this branch to `main` as a
   fast-forward.
2. On Hostinger record the revision and environment-file hash, and confirm the tracked files
   are clean.
3. Create a private backup outside the web root and verify it: database, the
   `public_html` files listed below and the revision.
4. `php artisan down`, then `git pull --ff-only origin main`.
5. `composer dump-autoload --optimize --no-dev`. New classes need it; do not run
   `composer update`.
6. Run `php artisan migrate --pretend` and then `--force` with the four `--path` values
   above. Never run a blanket `migrate`.
7. Copy the changed public files to `public_html` without a deletion sync:
   `git diff --name-only a9f1483..HEAD -- public`.
8. `php artisan config:cache`, `route:cache`, `view:cache`. Do **not** run `cache:clear` or
   `optimize:clear`; they erase satellite history, provider limits and sessions.
9. `php artisan up`, then check: tables 28 → 34, unchanged counts in existing tables, only
   the four new receipts, asset bytes match Git, main pages return 200, a farmer of one LGU
   is not visible to another, and no new log errors.

## After it is live

- Tell municipal offices before farmers find the Messages button: someone in each office
  must read and answer. There is no SMS or email notice.
- Each LGU uploads its signatory's signature, with that person's consent, in LGU settings.
- Upload soil maps only when an authorized source file is available.
- Print one farmer card at 100% scale before printing in quantity.

## Rollback

Return the runtime and `public_html` files to `a9f1483`, rebuild the autoloader and the three
caches, and leave the new tables and column in place; the old code ignores them. Undoing the
migrations would delete messages, announcements, water sources and soil maps, so do that only
on the owner's instruction and after another backup.
