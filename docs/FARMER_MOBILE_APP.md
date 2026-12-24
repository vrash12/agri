# Expo farmer app — November 25, 2026

The app is not built or distributed. Its server API was installed December 24, 2026 but stays disabled. Expo replaces the earlier PWA draft. `mobile/farmer-app` is a separate npm package using Expo SDK 58, React Native 0.88, React 19, TypeScript and Expo Router. The existing Laravel application remains the system of record.

## Screens

One Expo/React Native implementation runs on Android, iOS and web. Bottom navigation uses Home / My farm / raised Services / Records / Profile. The web shell is at most 480 pixels wide; native navigation reserves device safe-area space. Navigation preserves Expo Router tab events and protected routes. Selected tabs, record filters and crop disclosures expose explicit ARIA state on web alongside native accessibility state.

| Screen | Information |
| --- | --- |
| Dashboard, first after sign-in | Name/LGU/registry reference, owned parcel count and known area/coverage, all-time assistance and harvest record counts, three recent records per type |
| My farm | Own parcel names/areas and current-year crop/season labels, paginated |
| Records | Separate assistance and harvest lists, original quantities/units |
| Services, raised center tab | Shortcuts to owned parcels, recorded assistance, harvests and profile; no new applications or QR scanner implied |
| My profile | Basic saved identity, recorded farm location, declared area, ecosystem, office-help guidance and sign-out |

Sample mode is explicitly labeled and entirely fictional. It inserts no records and requests no providers. Missing area/quantity/year remains null; counts may be zero. Declared farmer area is separate from summed parcel area. No mixed-unit total or live field assessment is implied. Profile/reference is not a national government ID.

December 7 design/UX follow-up (local, not distributed). It was audited in the web preview with fictional sample records at 390×844 and 320×640, and changes presentation only:
- **Sign-in:** a shorter banner keeps the whole form on the first screen, and short phones (under 640 px tall) drop the banner. Show/Hide password is a pressed-state toggle. When no API address is configured, the working **Preview sample dashboard** action leads instead of a disabled form.
- **Home:** a time-of-day greeting, a compact identity card, chevron stat tiles that open in-app records, and matching icons on both recent-record cards.
- **My farm:** the decorative banner is removed. A summary strip shows parcels, recorded area and parcels with a crop this year; partial pages say so. Crops appear as chips without a tap and areas as pills.
- **Records:** the banner is removed and records are grouped under year headers (stated harvest year first, then the date; "Year not recorded" otherwise). Amounts sit in a right-aligned pill, and each record is read as one item by screen readers.
- **Profile:** an initials avatar (a person icon when no name is recorded), a registry-reference card and icon-labelled farm details. Missing values read "Not recorded". The tab is renamed from Account to Profile to match the screen and the Services shortcut.
- **Small phones:** figures keep their unit on one line ("2.25 ha").

Names are shown exactly as recorded. Unknown areas and quantities are never counted as zero. No API, contract, storage or dependency change.

The visual follow-up uses the existing AgriLGU wordmark and bundled Inter fonts, original farm/harvest artwork labeled illustrative, pastel summary tiles, a saved-area coverage bar, expandable parcel crops, selected record filters, native pull-to-refresh and stable labeled buttons. Native Animated provides short card reveals and press feedback; tabs fade unless system reduced motion is enabled. Animations stop on unmount and keep targets stable. No extra motion package/provider is required. [Artwork provenance and exact prompts](../mobile/farmer-app/assets/ARTWORK.md).

## Server architecture

Routes → enabled flag → dedicated bearer session → farmer policy → `FarmerMobileRecords` DTOs → existing `FarmerPortalRecords` scoped queries.

`FarmerPortalAuthentication::verifyCredentials` shares the existing credential verification without starting a browser session. It retains ID matching, generic errors, account/identifier rate limits, account locking and last-login updates. Browser `login` still starts its original session.

`FarmerMobileSessions` issues 64-character random secrets, stores only SHA-256 hashes in the existing `personal_access_tokens` table, and uses a fixed token name and exact read/session-version abilities. It locks the account and rechecks password/version/scope before issuance, keeps at most three sessions, applies eight-hour absolute expiry and the configured idle timeout, and rechecks activation/version/active ownership and LGU/province scope on every request. Login/logout audits exclude secrets. Invalid tokens are revoked.

**Do not add `HasApiTokens` to `FarmerPortalAccount`.** These tokens deliberately cannot authenticate office Sanctum routes. The custom middleware accepts Authorization bearer headers only; office/farmer cookies, office tokens and query tokens do not authorize it. Public LGU subdomain middleware continues to reject operational APIs; use the central HTTPS host. All API responses are private/no-store and rate limited.

| Method | Route, prefix `/api/farmer-mobile` | Response |
| --- | --- | --- |
| POST | `/login` | Existing login ID/password → bearer token, expiry, type |
| POST | `/logout` | Revoke current token, 204 |
| GET | `/dashboard` | Own summary and recent records |
| GET | `/profile` | Allowlisted basic profile |
| GET | `/parcels?page=1` | Up to 15 own parcels and current-year crops |
| GET | `/assistance?page=1` | Up to 15 same-farmer/same-LGU releases |
| GET | `/harvests?page=1` | Up to 15 same-farmer/same-LGU harvests, foreign parcel names suppressed |

List responses include `data`, `page`, `next_page`, `crop_year` (parcels only) and `as_of`. Pages are integers 1–10,000. Caller farmer/municipality IDs never select ownership. Responses omit birth dates, contacts, RSBSA/FFRS values, private paths/tokens, notes, geometry and activation material. Names and recorded farm location are private authenticated profile data.

## Client safeguards

- Zod validates responses and bounded arrays. Fixed endpoint paths, header-only tokens, omitted cookies, rejected redirects and 15-second timeouts protect requests. Raw server exceptions are never shown.
- HTTPS is required except private-LAN/loopback HTTP in development. Public configuration contains only the API base, never credentials/provider keys.
- Native SecureStore stores only the token; browser tokens and all private records stay in memory. No offline database, service worker or localStorage caches private data.
- Logout/session failure removes protected screens, aborts pending record requests and invalidates late responses. Return to foreground refreshes records. A background cover hides the view at application level; OS screenshot protection is not claimed.
- Loading, retry, error, empty and unknown states are explicit. GIS/native map integration, AI, push notifications, record editing and activation remain future mobile work; existing web workflows are unchanged. The one farmer write is a message to their own LGU office (below).

## Messages and announcements — December 7, 2026 (installed December 24, disabled)

Home has a **Your agriculture office** card with Messages and Announcements rows and unread counts (refreshed when the farmer returns to Home); Services adds **Message my LGU** and **Announcements** shortcuts. The Messages screen is a chat thread that refreshes every 15 seconds while open and active, loads earlier messages on request and sends plain text up to 2,000 characters; the farmer sees the office name, never staff names. Announcements lists the LGU's current notices, ten per page. Opening either screen marks its items read. Sample mode shows fictional items and labels a sent message "Sample · not sent".

The client allowlist adds `/messages`, `/messages/read`, `/announcements`, `/announcements/read` and `/notifications`, plus a numeric `before` cursor. Zod contracts validate every response. Notifications are in-app counts only; there is no push service. Server routes, rules and release steps are in [messages and announcements](FARMER_LGU_MESSAGING.md#mobile-api-prefix-apifarmer-mobile-existing-bearer-session); they also require `FARMER_MOBILE_ENABLED=true` and the messaging migration.

## Enablement and rollback

1. Verify mobile checks, scoped API tests and existing farmer portal regression. Perform physical Android/iOS acceptance with a synthetic account before distribution.
2. Verify existing farmer account schema and `personal_access_tokens.expires_at`. No new migration is included; never reseed or replace operational records.
3. Deploy controller/middleware/services, shared credential extraction, API routes, headers and config together after authorization. Preserve private environment and existing data.
4. Enable `FARMER_MOBILE_ENABLED=true` and rebuild Laravel configuration/route caches through the existing deployment procedure. Default false returns 404.
5. Configure the mobile central API base as described in [the package README](../mobile/farmer-app/README.md). New accounts must be office-verified/activated through existing workflows.
6. Configure owned application identifiers/build accounts separately before signed releases. No EAS cloud build, deployment or store submission has been performed.

Rollback: disable the backend flag and rebuild configuration cache. Browser/office workflows continue. Stored mobile tokens cannot be used while disabled; re-enable only after review, or revoke only tokens with `FarmerMobileSessions::NAME` if required. Do not remove unrelated tokens.

## Verification and remaining acceptance

- Mobile API: 11 fresh-SQLite tests / 178 assertions pass, covering hashing/expiry, guard and ownership isolation, allowed fields, pagination, unknown values, malformed linked records, scope/account revocation, session cap/logout, disabled/tenant routes and failed-login throttling.
- Combined mobile, existing farmer portal and security-header regression: 52 tests / 642 assertions pass. No production database or provider requests.
- Seven mobile request/contract tests pass. Web, Android and iOS JavaScript/assets export successfully; this is not a signed/installed native app.
- TypeScript and Expo-configured ESLint pass. Expo Doctor passed 20/20 checks and dependency compatibility passed.
- Expo web synthetic preview: all five tabs, raised Services shortcuts, assistance/harvest filters, keyboard parcel disclosure, selected/expanded states and exit/re-entry passed. At measured 320px width there was no page overflow; tab targets measured at least 61 × 64px. Farm-image cropping and navigation labels were visually checked; the inspected browser console had no errors/warnings. The web shell also stays at app width on wide screens.
- Physical device, SecureStore, native navigation/background behavior and TalkBack/VoiceOver acceptance remain pending. Backend production enablement remains off.

The initial SDK 58 dependency audit reports a moderate minimatch denial-of-service advisory through Expo's build-time fingerprint package (three package entries, one advisory). npm proposes forcing a downgrade to SDK 52, which was not applied. Untrusted glob patterns do not enter this app's runtime. Recheck compatible upstream patches before release; do not silently force a transitive major upgrade.
