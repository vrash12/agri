# Design and UX refresh — December 15, 2026

Status: **deployed December 24, 2026** in the [December release](FEATURE_RELEASE_2026_12_24.md). Presentation only: no route, permission,
query, schema, configuration or stored record changed. It includes the December 7 work
from branch `claude/release-2026-12-07` ([UX_REFRESH_2026_12_07.md](UX_REFRESH_2026_12_07.md)),
applied here unchanged so there is one design, not two.

## How it was chosen

Every main screen (34 pages that load for a Municipal Head, a farmer and the public) was
captured at 1366×768 and 390×844 on a throwaway database of 42 fictional farmers. Each was
checked for sideways scrolling, text under 12 px, contrast, tap targets under 40 px on
phones, unstyled links and unlabelled fields. The weakest screens were fixed and re-checked.

## What changed

| Area | Before | Now |
| --- | --- | --- |
| Main menu | One "Daily work" list of up to 11 modules | Grouped: Daily work, Water & climate, Services & assets, Office tools, then Administration and Settings. Compact rows; repeated arrows removed |
| Assistant button | Wide label covering fields and buttons | Shrinks to its picture after scrolling, on phones and on short laptop screens; the label returns on hover or keyboard focus. Pages have clearance below their last control |
| Farmer registry | The assigned municipality was stated four times above the list | An office with one municipality sees only the view switch. Accounts that choose a municipality keep every filter |
| Farmer record | 8 equal buttons; raw Excel rows shown before the farmer's history | Message, Edit, More actions and Add distribution. Figures, history and charts come first; source rows are last and linked from More actions |
| Phone filters | Every field open above the results | Search stays visible; other fields open with one tap, and start open when one is narrowing the list |
| Phone headers and figures | One full-width button or figure per row | Two per row, with the main action full width |
| Phone lists | Long single-column cards; staff accounts cut off | Paired values; staff accounts are cards |
| Assistance header | 5 buttons squeezing the title | Coverage map, Sheets & files, Record release |

Bugs fixed on the way:

- `.sr-only` was used on several pages but never defined, so text meant only for screen
  readers was visible, including a broken column on the phone assistance list.
- Harvest filters had no padding, and Water sources filters were misaligned.
- Reports dropdowns were bold and cut off.
- Search-enabled dropdowns drew a box inside a box.
- Plain links used the browser's default blue; pagination text was 10 px.

## Measured result

Page height on a 390 px phone, same data:

| Page | Before | After |
| --- | --- | --- |
| Farmers (registry, map and insights) | 14,601 px | 11,360 px |
| Animal Health | 11,006 px | 8,280 px |
| Farmer record | 6,928 px | 5,975 px |
| Assistance | 5,521 px | 4,640 px |

These totals include 104 px of new clearance under each page.

## Rules to keep

- Put a new module in a menu group in `layouts/app.blade.php`; a route not listed there
  falls back to Daily work, so it can never disappear.
- A filter form opts in to phone collapsing with `class="module-filter"` plus
  `data-filter-collapse`, and marks its search field `module-field-search`. Without
  JavaScript all fields stay visible.
- Put less-used page actions in `<details class="module-header-menu">`; keep one primary
  button visible. Escape and an outside click close it.
- Keep three or fewer visible secondary buttons in a page header.

## Files

`resources/views/layouts/app.blade.php`, `partials/operations-ui-styles.blade.php`,
`public/css/office-assistant.css`, `public/css/climate-risk.css`, new
`public/js/page-comforts.js`, and the registry, farmer record, assistance, harvest, animal
health, machinery, water source, backup, audit, cooperative-membership and staff-account views.
Tests: `tests/JavaScript/page-comforts.test.cjs` and `OperationsPresentationTest`.

## Release

No migration. Deploy the views with both CSS files, `page-comforts.js` and the December 7
assets (`parcel-map-expand.js`, `office-assistant.js`), mirror public assets to both public
directories and rebuild the view cache. The December 7 branch must not then be applied a
second time.

## Not covered

- The parcel map itself: the preview has no Google Maps key.
- The public homepage and farmer portal were audited but not redesigned; neither had
  significant findings.
- The Methods & thresholds page is still long on phones (its contents list links to each part).
- Real phones, other browsers and screen readers were not tested.
