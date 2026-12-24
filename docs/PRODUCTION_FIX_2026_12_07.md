# Production fixes — December 7, 2026

Two production problems were found from the live error log and fixed on the owner's
explicit instruction ("Yes, fix both"). Production stayed on commit `3ea2ade`; no
code was pulled and no other file, setting, account or record was changed.

## 1. El Niño risk map 500 (Ramos barangay reference)

**Symptom.** `/climate-risk/map` returned 500 for a Ramos account. The log showed
`RuntimeException: The barangay reference checksum does not match.` from
`BarangayBoundaryReferences::forMunicipality()`. The same failure broke the Ramos
assessment form and assessment saving. The boundaries page barangay layer showed
"temporarily unavailable".

**Cause.** The live working copy of
`database/seeders/data/ramos_barangay_reference_boundaries.geojson` had CRLF line
endings (SHA-256 `cd34baa1…`), identical in content to the committed LF file
(`fbd8bfbb…`). Commit `cdbc85c` (October 25) pinned the LF checksum and added an
`eol=lf` rule, but a fast-forward pull does not rewrite a file whose normalized
content is unchanged, so the server kept its CRLF copy.

**Fix.** The CRLF copy was saved to a private backup folder outside the web root.
The file was then removed and checked out again from Git. It now has LF bytes
matching the pinned checksum, and `git status` reports no change to tracked files.

**Verified.** Through the live service, Ramos returns 9 barangay outlines. Read-only
in-process requests as the affected account returned 200 for `/climate-risk/map`
(`barangays.available = true`, 9 features), `/climate-risk/create`, `/climate-risk`
and `/municipality-boundaries`. The log recorded no new errors.

**Prevention (deployed December 24, 2026).** The checksum now normalizes CRLF to LF before
hashing, so a CRLF checkout of the same JSON verifies while any other byte change
still fails. The risk map now hides an unavailable barangay overlay instead of
returning 500. Tests: `BarangayBoundaryTest` (CRLF copy passes, altered copy fails)
and `ClimateRiskDashboardTest` (overlay failure keeps the map). Release through
GitHub with the next authorized deployment.

## 2. Automatic climate refresh failing since October 14

**Symptom.** Every scheduled `climate:refresh-sources` run had logged `Unknown column
'visitor_mode'` since October 14, 492 failures in total. The El Niño page therefore
showed older readings awaiting refresh.

**Cause.** Migration `2026_09_27_000100_add_visitor_mode_to_users` was never applied
in production. The refresh command's municipality query filters users on
`visitor_mode`.

**Fix.** A verified private database backup was taken first: 28 tables, 10,971 rows,
gzip integrity checked, outside the web root. `--pretend` showed one additive
statement, `alter table users add visitor_mode tinyint(1) not null default '0'`.
The single migration was then applied by explicit `--path` (29 ms). No blanket
`migrate` was run. The six remaining "Pending" entries are the known legacy
baseline receipts and were not touched.

**Verified.** The column exists, all 94 accounts have `visitor_mode = 0`, and
`migrate:status` shows the migration as Ran. A manual Open-Meteo refresh, the same
command the 6-hourly schedule runs, completed: 23 municipalities refreshed,
10 skipped for having no active boundary point, 0 failed, and no new log errors.
CHIRPS runs on its normal daily schedule.

## Rollback

- **File:** restore the saved CRLF copy. This brings the 500 back and is not recommended.
- **Migration:** its `down()` drops the column after deactivating any visitor
  account. No visitor accounts exist.
- **Database:** restore the private backup only if the column must be removed
  through a full restore.
