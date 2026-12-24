# Sign-in page redesign — December 24, 2026 release

Status: **prepared and committed, not pushed or deployed.** Built directly on
`3ea2ade`, the revision last recorded as live.

## What changes

- The sign-in page is two equal halves: form at left, photograph at right at full
  screen height. Phones and tablets show the form first.
- Refined form: raised account tabs, clearer icons, an eye toggle for the password,
  a Caps Lock hint and a loading state on Sign In.
- The confidentiality notice and its required checkbox sit above Sign In. The wording
  and server validation are unchanged.
- Applies to office, farmer and LGU-branded sign-in.

No migration, dependency, configuration, account, route or controller change.

## Files that must go live together

| File | Where |
| --- | --- |
| `resources/views/auth/login.blade.php` | application checkout |
| `public/css/login-layout.css` | application checkout and `public_html/css/` |
| `public/images/login/field-lines.svg` (new) | application checkout and `public_html/images/login/` |

## Verification before release

Run on a clean copy of commit `f08b4e2`, without the other local work:

- Full PHP suite: 2,388 tests / 40,405 assertions, no failures, 7 skipped (local
  PHP 8.4; production runs 8.3).
- JavaScript: 381 tests passed.
- Office, farmer and LGU-branded pages checked in Chrome from 320px to 1887px wide with
  no sideways scrolling. Both served assets matched the commit.
- Not tested: a browser-saved login, physical phones, screen readers, or production.

## Steps after owner authorization

1. Push the reviewed commit to GitHub `main` as a fast-forward.
2. On Hostinger, record the current revision and confirm the tracked files are clean.
   The December 7 barangay reference file was re-checked-out with LF endings in place;
   it should not appear as modified.
3. Back up the database, the two existing files above and their `public_html` copy to a
   private directory outside the web root.
4. Run `git pull --ff-only origin main` and confirm the revision.
5. Copy the stylesheet and the new SVG to `public_html`. Do not use a deletion sync.
6. Run `php artisan view:cache`. Do not run migrations or `cache:clear`.
7. Check `/login`, `/farmer-portal/login` and one LGU sign-in page: HTTPS 200, both
   assets match Git, and a real sign-in works for one office and one farmer account.

## Rollback

Restore the two previous files and the `public_html` stylesheet, then rebuild the view
cache. The new SVG is harmless if left in place. No data needs restoring.

## Not included

Farmer messaging, soil layers, water sources, the methods page, signatory signatures,
farmer-card redesigns, the wider UX refresh, Assistant changes and the mobile app remain
uncommitted local work. They need their own review and four additive migrations.
