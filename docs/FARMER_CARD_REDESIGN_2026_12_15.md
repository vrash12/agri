# Farmer registry card redesign — December 15, 2026

Status: **deployed December 24, 2026.** No migration, route, permission or stored
record changed. The card keeps its size (CR80), its QR link, the AgriLGU ID, the issuing
office, seal, signatory and parcel-address rules, and the October 20 owner decision: full
field artwork, blended logos and no white information boxes.

## What changed on the card

- **Front:** a portrait photo (about 35 × 45 proportions), the name and registry ID as the
  focus, and RSBSA, FFRS, municipality, declared area and mapped parcels in one grid.
- **Back:** the issuing office's details sit on a green band. The QR code prints about 20 mm
  wide instead of about 17 mm. The address has more height, and there is more open space
  above the signature lines. Declared farm area was on both sides; it is now on the front only.
- **Artwork:** the same field scene, lighter and lower behind the text. Type is Inter, with
  sentence-case labels instead of small bold capitals.

## Bugs fixed

- Accents above capital letters (Ñ, Ó, É) were cut off in the cardholder's signature name on
  the page and in print. Downloads were not affected.
- Printing included the phone menu bar, the logo and the page background.
- Printed text was laid out at about 4 points, where browsers close the gaps between words.
  The card is now laid out at full size and scaled to CR80.
- Hairline gaps between QR modules weakened scanning at small sizes.

## What changed on the page

Both sides are visible when the page opens; the full view no longer covers them by itself.
It opens from **Present ID**, or from a link with `?side=front` or `?side=back`. Tapping the
card turns it over. Download, edit and registry links are under **Save or edit**. Parcel
addresses and the issuing office are listed below the cards and print with them.

## Editing rules

The card is drawn twice: HTML/CSS for the page and print, and a canvas for the PNG. Both use
a 1011 × 638 grid. In `public/css/farmer-id-card.css`, `calc(N * var(--u))` is N export
pixels; move a field there and in `renderFront()`/`renderBack()` together.
`tests/JavaScript/farmer-card-layout.test.cjs` fails if the front fields drift apart. Bump
the `?v=` value in the CSS and the view when an artwork SVG changes.

## Verification (fictional records only)

- Two cards: a minimal record, and the hardest case (a two-line accented name, all six sector
  tags, a photo, a configured office and a signatory). Page and PNG were compared side by side.
- The QR decoded to its unchanged link from the page and the PNG, scaled down to 505 px wide
  cards (and 420 px for the hardest case).
- A4 PDF: both cards at 85.6 × 54 mm, 100% scale, one page.
- Lowest measured contrast against the artwork: 4.5:1 or better for every text color.
- 172 related PHP tests and all 445 JavaScript tests passed. The full PHP suite was not repeated.

Not checked: a physical print, a card printer, scanning with a real phone, or other browsers.

## Release

Deploy together: the controller, `farmers/id-card.blade.php`, both card stylesheets and the
three `farmer-card-*.svg` files. Mirror the public files to both public directories and
rebuild the view cache. Print one test card and scan it before issuing new cards. Cards
already printed stay valid, because the ID and QR link are unchanged.

## December 22 follow-up: print-safe and calmer (deployed December 24, 2026)

Five independent design critiques (print production, typography, legibility, official-document
look, and the screen experience) were merged into one plan. After building it, four reviews
checked the result and a second pass tried to disprove each finding before it was acted on.

### Card

- **Print safety:** the signature lines moved from y=576 to y=550, so the captions under them
  are about 2.7 mm from the cut edge instead of 0.8 mm. Text on both green bands moved inward.
  Corners are the standard CR80 radius (3.18 mm) on screen, in print and in the download.
- **Legibility:** the smallest text is now 15 px (3.6 pt) and semi-bold, including the
  required "not a substitute for a national ID" notice. Labels use a darker green, icons and
  separator lines are heavier, and the back rows share one spacing.
- **Front:** the name is the only display-size line. A name that fits one line is set larger
  (46 to 38 px). The registry ID plate has a fixed width. The footer shows "Date registered"
  with the full date, because a bare year read as an expiry year, and a sprout replaces the
  shield-with-tick, which implied a verification the system does not perform.
- **Missing data:** "Not recorded" is drawn lighter than recorded values. A card without a
  photo shows a light tile with the initials and "Photo not recorded". A record without a
  registration timestamp shows "Not recorded"; it used to show the day the card was opened.
- **Back:** the registry ID is repeated vertically beside the QR, so a photo or photocopy of
  that side still names the card. The sun glow now sits behind the QR tile. The line under the
  QR title was removed (the parcel count stays on the front).
- **Artwork:** two mirrored families of engraved lines cross behind the text. This is
  decoration, not a security feature.

### One layout size everywhere

The page used to measure text at whatever size the card had on screen, so a name could be
sized or wrapped differently in print and in the download, and could be clipped in print.
The screen card is now laid out at 1011 × 638 and scaled to its column
(`.farmer-id-card.is-scaled`, `--card-scale` set by `scaleCards()`), as print already was.
Fitted sizes were identical at 1440, 1024 and 390 px wide windows for four test cards.

The download draws the QR square by square on whole pixels (`drawQr()`); scaling the SVG had
left each square 5.99 px wide and half a pixel off the grid. Shrunken values and addresses
now keep the page's baseline in the download, and a long signatory title shrinks on one line
in both renderings.

### Page and full view

The full view fits the window (659 px wide card at 1366×768 with every button visible, up to
940 px on large screens), has one Front/Back control above the card, and is titled as a
registry card, not a "digital ID". On tall phones a **Rotate card** button turns the card
sideways, about a quarter larger. The A4 sheet prints a grey cut outline around each card
and a 50 mm line to confirm 100% scale.

### Verification (fictional records only)

- Page and download compared side by side for four cards; line breaks and sizes match.
- QR: two independent decoders read the download at every width from about 400 px to
  1011 px, with one exception: one decoder misses it at 505 and 508 px; the other reads both.
- A4 PDF: both cards at 100% scale on one page, outlines and check line present, from a
  desktop and a phone-sized window.
- 164 related PHP tests and all 447 JavaScript tests pass. The full PHP suite was not repeated.

Not checked: a physical print, a card printer, lamination, a real phone camera, other browsers.

### Known and left alone

- A farmer whose municipality and profile both lack a province still shows "TARLAC" in the
  front heading (older behaviour; changing it could alter existing Tarlac cards).
- Very long values can still shrink below 3.6 pt before the card refuses to export. Raising
  those floors would make more real records fail to export, so they were kept.

### Release

Same file set as above (the artwork version string is now `20261222-cr80-safe`). Print one
test card at 100% and scan it before issuing. Cards already printed stay valid.

## December 22 addition: stored signatory signature (deployed December 24, 2026)

By owner decision an LGU can now upload its signatory's signature in LGU settings, and the
card back places it above the office signature line (card x 703–959, y 500–559) on the page,
in print and in the PNG. The cardholder's line is still signed in ink. Details, rules and the
one additive migration are in `docs/LGU_SIGNATORY_SIGNATURE.md`.

## December 22 addition: LGU logo on both sides (deployed December 24, 2026)

The issuing office's logo was already at the top right of the front (the LGU's own logo once
uploaded in LGU settings, otherwise the Ramos seal or the DA logo). By owner request it is now
on the back too: a cream tile at card x 48–128, y 24–104 on the green office band, with the
logo fitted whole at 66 × 66 px (about 5.6 mm printed) and the office text starting at x 144
(width 434 instead of 530). Page, print and PNG use the same tile; `farmer-card-layout.test.cjs`
checks it, and the back refuses to export if the logo cannot load. No data or migration is
involved: the logo is the one already stored by LGU settings.
