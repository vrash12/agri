# UI/UX refresh — December 7, 2026

The owner asked for UI/UX improvements to the parcel map workspace, dashboard and
empty states, phone layouts and the Assistant chat panel. Before any change, the
pages were audited at 1440×900 and 390×844 against a local copy loaded only with
the demo's synthetic data. Every change is presentation-only: no route, query,
permission, migration or provider change.

## Parcel map workspace

- **Expand map** in the map scope bar fills the screen with the map and the
  Farmer & parcels panel. The scope bar stays on top with **Exit full screen** and
  page scrolling is locked.
  - **Escape** exits, except while a boundary draft is open; Escape keeps its
    existing job of cancelling the draft.
  - Focus returns to the control. Links such as "Back to registry" close the
    overlay first.
  - On phones the bar collapses to one line so the map starts near the top.
- **Measured locally:** 848 px of map at 1440×900 (previously 640 px, partly below
  the fold) and 784 px on a 390×844 phone (previously 410 px).
- **Files:** `public/js/parcel-map-expand.js` (new), `farmers/maps.blade.php`
  (button and scoped CSS), `farmers/partials/maps-scripts.blade.php` (include).
  The scoped overrides use `!important` because the existing 720/600 px heights do.

## Dashboard and empty states

- **Dashboard key figures that read 0** explain why:
  - no farmers registered;
  - no parcels mapped;
  - no releases this month;
  - no machinery registered, or none of N assets available.
- **Next-step links** (Add the first farmer, Record a release, Register machinery)
  appear only for accounts that can manage operational data. Oversight sees the
  explanation without the link.
- **An empty Harvest Records list** now offers Import from Excel and Record
  harvest, for the same accounts only.

## Phone layouts (≤560 px)

- **Module page headers:** secondary actions share a two-column row; the primary
  action and notices span the full width. This covers the 10 module pages that
  use the shared operations styles.
- **Module key figures:** two per row, with captions that wrap instead of
  truncating. One column below 360 px.
- **Dashboard action card:** the place label sits above full-width actions instead
  of squeezing them beside it.
- **Reports archive:** labelled cards instead of a sideways-scrolling table.

## Assistant chat panel

- **Long answers open at their first line.** The chat follows a reply only until
  its first line reaches the top; it no longer scrolls to the reply's end.
- **Reaching the end:** "Jump to latest" / "New messages" stays available. Short
  replies still scroll fully into view.
- **Where it applies:** only where layout can be measured, as in real browsers.

## Verification and limits

- **Tests:** 1,435 related PHP tests and all 387 JavaScript tests passed on the
  release branch. New tests:
  - the expand control: toggle, Escape during drafting, overlay links;
  - reply anchoring;
  - dashboard zero states per role.
  Blade views compiled.
- **Browser checks:** headless Chrome at desktop and phone sizes on the local
  synthetic copy. They confirmed no horizontal overflow on the audited pages, the
  expanded map heights, Escape and focus behaviour, and the new layouts.
- **Not checked:**
  - Live map tiles: there is no local Maps key, so the map stage was empty locally.
  - Physical phones and screen readers.
- **Deployment:** mirror the changed `public/js` files to both Hostinger public
  directories when this release is deployed.
