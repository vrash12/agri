# LGU signatory signature on farmer cards (December 22, 2026)

**Status: deployed December 24, 2026.** Owner decision of December 22, 2026: each LGU stores the
signature of its farmer-card signatory (normally the municipal agriculturist) in its LGU
settings, and every farmer card of that LGU places it on the back automatically. This replaces
the earlier rule that no signature image is stored. The cardholder still signs in ink.

## What staff see

`Settings → LGU profiles, websites & IDs → (an LGU) → Farmer ID signatory & signature`:

- **Upload signature** takes a scan or phone photo (PNG, JPEG or WebP, up to 4 MB) of the
  signature in dark ink on plain white paper.
- The box **The signatory authorized placing this signature on farmer cards** must be ticked
  for every upload. A signatory name and position must be filled in first.
- **Remove stored signature** returns the card to a blank line signed in ink.
- The saved signature appears in the tile and in the issuer preview at the side.

On the farmer card the signature sits above the office signature line on the back, in the page
preview, the full view, **Print both sides** and the downloaded PNG. The print sheet's cutting
note then says only the cardholder signs before laminating.

## Rules

| Rule | Where it is enforced |
| --- | --- |
| Upload, replace and remove: System Owner, the province's Super Administrator, that municipality's head. Everyone else is read-only. | `MunicipalityProfilePolicy@update`, `UpdateMunicipalityProfileRequest` |
| The image is served only to signed-in office accounts that can open that LGU. Veterinary, GIS evaluator, visitor and farmer accounts and the public never receive it. It is not part of the public LGU website. | `MunicipalityProfileController@signature` (`settings.lgu.signature`), existing role middleware |
| A signature belongs to one named person. Changing the signatory's name, or clearing the signatory, removes the stored signature in the same save (retyped spacing or capitals, or a new position, keep it). The page says so after saving. | `MunicipalityProfiles::save` |
| Consent is required for each upload. | `signature_authorized` in the request rules |
| Only an image is stored: PNG/JPEG/WebP, 200 × 60 to 3000 × 3000 px, at most 4 MB, generated file name under `lgu-signatures/{municipality}/` on the private disk. | request rules, `MunicipalityProfiles::save` |
| The response is an inert image: `Content-Security-Policy: default-src 'none'; sandbox`, `nosniff`, `private, no-store`. A tampered stored path or a non-image file returns 404. | `MunicipalityProfileController::image` |
| The audit record notes that the signature changed and whether one is on file. It holds no file path and no image. | `AuditTrail` metadata `signature_changed`, `signature_on_file` |
| A card never prints or downloads with a missing signature image; it stops with a message. | `renderBack()` in `farmers/id-card.blade.php` |

## Image clean-up

`App\Modules\LocalGovernment\Application\SignatureImage` re-encodes every upload with GD before
it is stored:

1. applies a phone photo's rotation, flattens transparency onto white and reduces very large
   pictures to a 1600 px working size;
2. converts to grey levels, finds the paper and ink levels from a sample grid, and remaps the
   levels so paper becomes pure white and ink dark;
3. trims the margins to the strokes, adds a thin margin and stores a PNG of at most
   1200 × 480 px.

Re-encoding also drops the upload's metadata (a phone photo can carry a location). A picture
with no clear ink (blank, or very low contrast) is refused with a message asking for a closer,
clearer picture. If GD is not available on the server, the validated upload is stored as it
is and the card still fits it into the same space.

In the browser, a picture larger than 2000 px on its long side is reduced before upload so a
normal phone photo is not refused for its size. The server remains the only authority.

Limits: uneven shadows on the paper or a patterned background can survive as grey marks, and
the ink is reproduced in grey/black whatever pen colour was used. A flatbed scan or an evenly
lit photo gives the best result.

## Card placement

The signature is fitted whole into a box at card x 703–959, y 500–559 on the 1011 × 638 grid
(about 21.7 × 5.0 mm on a printed CR80 card), centred, resting on its bottom edge so it sits
just through the line at y 550–552, and multiplied into the card so a white ground disappears.
The same box is used by `.farmer-card-signature-image` in `public/css/farmer-id-card.css`
(page and print) and by `signatureImage()` in `renderBack()` (PNG).
`tests/JavaScript/farmer-card-layout.test.cjs` checks that the two agree.

## Database

One additive migration, applied by explicit path after a verified backup:

```
database/migrations/2026_12_22_000100_add_signatory_signature_to_municipality_profiles.php
```

It adds the nullable column `municipality_profiles.signatory_signature_path`. Until it is
applied, the signature section is hidden, uploads are refused, the signature route returns 404
and cards keep their ink lines. No existing row is changed.

## Files to release together

- `app/Modules/LocalGovernment/Application/SignatureImage.php` (new), `MunicipalityProfiles.php`
- `app/Modules/Farmers/Application/FarmerCardSignatory.php`
- `app/Http/Controllers/MunicipalityProfileController.php`, `FarmerController.php`
- `app/Http/Requests/UpdateMunicipalityProfileRequest.php`, `routes/web.php`
- `resources/views/settings/lgu/edit.blade.php`, `partials/styles.blade.php`,
  `partials/scripts.blade.php`, `resources/views/public-lgu/partials/icon.blade.php`
- `resources/views/farmers/id-card.blade.php`, `public/css/farmer-id-card.css` (mirror the
  stylesheet to both public directories)
- the migration above, the tests and this document

Before release, confirm on Hostinger that PHP has GD (`php -m`), and that `storage/app`
(the private local disk, where `lgu-signatures/` sits beside `lgu-logos/`) is included in
backups.

## Checks run locally (synthetic data only)

- `MunicipalityProfileSettingsTest`: six new tests cover consent, a named signatory, refused
  files, clean-up and trimming, private delivery and headers, role and municipality isolation,
  tampered paths, replacement and removal without stray files, stale saves, automatic removal
  when the signatory changes, card placement for the farmer's own LGU only, and behaviour
  without the column.
- `farmer-card-layout.test.cjs`: page and PNG use the same signature box.
- Browser (Chrome, throwaway database): a made-up 4000 × 3000 signature photo on shaded grey
  paper was reduced in the browser, refused without consent, saved with consent, stored as a
  trimmed 819 × 264 PNG on white, and appeared in the same place on the page card, the PNG and
  the print layout. A blocked signature image stopped the download with a message.

Not checked: a physical test print, a real signature photographed by office staff, other
browsers, and GD on the production server.
