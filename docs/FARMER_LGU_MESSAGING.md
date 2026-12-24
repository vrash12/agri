# Farmer ↔ LGU messages and announcements — December 7, 2026

Status: **local, not committed, not deployed.** Production needs explicit owner
authorization, a verified backup and the additive migration applied by explicit
path (see [Release](#release-and-rollback)). Until that migration exists, every
messaging page, link, badge and API route stays hidden (404).

## Owner decisions (December 7, 2026)

| Question | Decision |
| --- | --- |
| Which office accounts can read and answer farmer messages? | Only the **Municipal Staff and Municipal Head** assigned to the farmer's own municipality |
| Where do farmers use it? | The **farmer web portal and the Expo mobile app** |
| How are people notified? | **In-app only**: unread counts, badges and banners. No SMS, email or push |
| Announcements? | **Yes**: the office can post short notices to all registered farmers of its LGU |

Provincial, regional, Super Administrator, System Owner, veterinary, GIS evaluator
and visitor accounts have **no access**, not even read-only. This is a deliberate
privacy choice: a farmer writes to their own municipal agriculture office.

## What each side sees

**Office (Municipal Staff/Head)**

- **Farmer messages** in the main navigation, with a red count of conversations whose
  newest message is an unread farmer message. While the person is active, the count
  is rechecked every 60 seconds; a newly arrived conversation also shows a small toast
  and the count in the browser tab title.
- **Inbox** (`/farmer-messages`): one row per farmer, unread first, then newest. Search
  by farmer name or complete AgriLGU ID; **All / Unread** filter; 20 rows per page.
- **Thread** (`/farmer-messages/{id}`): the whole office shares one conversation per
  farmer, so colleagues see each other's replies, labelled
  "Staff name · Office name". New farmer messages appear without reloading (checked
  every 15 seconds while the tab is visible and the person was active in the last five
  minutes). A notice explains when the farmer has no active portal account yet.
- **Message farmer** button on the farmer's record page starts or reopens the thread.
- **Announcements** (`/lgu-announcements`): publish a title (120 characters) and text
  (2,000 characters) with an optional "Show until" date (end of that local day, at most
  one year ahead). Withdraw hides it from farmers immediately; it is not deleted.

**Farmer web portal**

- **Messages** and **Announcements** tabs with unread counts, plus a notice on the
  overview: "From your agriculture office: 1 new message · 1 new announcement".
- The farmer sees the office name only (for example "Bacarra agriculture office"),
  never an individual staff member's name, and their own messages as "You".
- Opening Messages marks office messages read; opening Announcements (first page)
  marks announcements read.

**Expo mobile app** (sample mode and live API)

- A **Your agriculture office** card on Home with Messages and Announcements rows and
  their counts; counts refresh when the farmer returns to Home.
- **Messages** screen (chat layout, 15-second refresh while open and active, "Show
  earlier messages") and **Announcements** screen (paged). Services has a
  **Message my LGU** shortcut and an **Announcements** shortcut.
- In sample mode everything is fictional and a sent message is labelled
  "Sample · not sent"; nothing reaches any office.

## Boundaries and privacy

- **Ownership by numeric IDs.** A conversation belongs to exactly one farmer and one
  municipality (`unique (farmer_id, municipality_id)`). A farmer reaches only the
  conversation for their own, currently usable portal account; staff reach only
  conversations whose `municipality_id` is their assigned municipality.
  Conversations, farmers and announcements of other municipalities return 404/403.
  Rules live in `FarmerConversationPolicy` and `LguAnnouncementPolicy`, registered in
  `AuthServiceProvider`; every operation re-authorizes.
- **A moved farmer.** If a farmer's portal account is reissued for another municipality,
  they start a new conversation with that office. The old office keeps its history,
  which the farmer no longer sees, and can no longer start a thread with that farmer.
- **Message text stays private.** Bodies are never written to audit records, logs,
  caches or AI providers. Audit events record only who, which conversation/
  announcement, the municipality and character counts:
  `farmer_message_sent`, `farmer_message_replied`, `lgu_announcement_published`,
  `lgu_announcement_withdrawn`.
- **Plain text only.** Up to 2,000 characters; line endings are normalized, control
  characters removed and long blank runs collapsed. Text is always rendered escaped
  (Blade) or set as `textContent` (JavaScript); no HTML, links are not auto-generated,
  and there are no attachments. The composers remind both sides never to share
  passwords.
- **Read markers** are message IDs that only move forward and never past a message
  the reader was actually sent, so a crafted request cannot mark unseen messages read
  or move a marker backwards.
- **Concurrency.** Sending locks the conversation row in a short transaction, so the
  inbox's last-message fields always match the newest row. Starting a conversation
  uses `createOrFirst` against the unique key, so two staff opening the same farmer at
  once share one thread.
- **Rate limits.** Farmer sends: 10 per minute per portal session or mobile token
  (not per shared IP). Farmer refresh/read/notification calls: 40 per minute. Office:
  replies 30, thread refresh 40, read markers 60, badge checks 30 and announcement
  publishing 10 per minute per account.
- **Moved farmers.** When a farmer is registered with another LGU, the old thread stays
  readable for the old office but accepts no new messages.
- **Failed saves.** A database error is logged without the text; the sender is asked to retry.
- **No idle keep-alive.** Browser refreshes stop after five quiet minutes, so an open
  tab never extends an idle session. Responses use the existing private, non-storable
  headers.

## Data model

Migration `database/migrations/2026_12_07_000100_create_farmer_messaging_tables.php`
(additive; creates three tables, changes no existing table):

| Table | Purpose and key columns |
| --- | --- |
| `farmer_conversations` | One row per farmer and municipality: `farmer_id` (cascade on farmer delete), `municipality_id` (restrict), newest message id/sender/140-character preview/time, `farmer_read_message_id`, `staff_read_message_id`, `announcements_read_id`; index `(municipality_id, last_message_at)` |
| `farmer_messages` | `farmer_conversation_id` (cascade), `sender` (`farmer`/`staff`), `sender_user_id` (null on user delete), `body`; index `(farmer_conversation_id, id)` |
| `lgu_announcements` | `municipality_id` (restrict), `author_user_id` (null on user delete), `title`, `body`, `published_at`, `expires_at`, `withdrawn_at`; index `(municipality_id, published_at)` |

The foreign keys follow the same pattern as the deployed farmer portal accounts table.
Messages are kept until a retention policy is decided (see limitations). Database
backups include these tables like any other.

## Code map

- `app/Modules/Messaging/Application/FarmerMessaging.php`: all reads/writes, cleaning,
  read markers, presentation. Declared in `ModuleMap` (uses `Farmers\FarmerIdentifier`).
- `app/Models/FarmerConversation.php`, `FarmerMessage.php`, `LguAnnouncement.php`
- `app/Policies/FarmerConversationPolicy.php`, `LguAnnouncementPolicy.php`
- `app/Http/Middleware/EnsureFarmerMessagingInstalled.php`: 404 until migrated
- Controllers: `FarmerMessagesController` and `LguAnnouncementController` (office),
  `FarmerPortalMessagesController` (portal), `FarmerMobileMessagesController` (mobile API)
- Routes: `routes/web.php` (portal and office groups), `routes/api.php` (mobile);
  limiters `farmer-message-send` and `farmer-message-poll` in `RouteServiceProvider`
- Views: `farmer_messages/*`, `lgu_announcements/index`, `farmer_portal/messages`,
  `farmer_portal/announcements`, `partials/message-thread*`; navigation in
  `layouts/app.blade.php` and `farmer_portal/layout.blade.php`; the button in
  `farmers/records.blade.php`
- Browser scripts: `public/js/message-thread.js`, `public/js/farmer-message-alerts.js`;
  portal styles appended to `public/css/farmer-portal.css`
- Mobile: `mobile/farmer-app/src/app/messages.tsx`, `announcements.tsx`,
  `components/screen-header.tsx`, Home `InboxCard`, Services shortcuts, contracts,
  sample data and the API path allowlist in `src/lib/api.ts`

### Mobile API (prefix `/api/farmer-mobile`, existing bearer session)

| Method | Route | Response |
| --- | --- | --- |
| GET | `/messages` or `/messages?before={id}` | `data` (30 newest, oldest first), `older`, `office`, `unread`, `as_of` |
| POST | `/messages` | `{ body }` → 201 `{ message }` |
| POST | `/messages/read` | `{ up_to }` → 204 |
| GET | `/announcements?page=1` | `data`, `page`, `next_page`, `as_of` |
| POST | `/announcements/read` | `{ up_to }` → 204 |
| GET | `/notifications` | `{ messages, announcements }` unread counts |

These routes require `FARMER_MOBILE_ENABLED=true` like the rest of the mobile API.

## Verification (December 7, 2026, local only)

- `tests/Feature/FarmerMessagingTest.php`: 9 tests / 201 assertions — portal round trip
  and badges; denial for provincial, Super Administrator, System Owner, veterinary and
  evaluator accounts and for another municipality's staff; validation, escaping and
  body-free audit; staff-started threads; announcement expiry/withdrawal; the mobile
  API; the 10-per-minute send limit; forward-only read markers; hidden before migration.
- `tests/Unit/ModularArchitectureTest.php` passes with the new module declared.
- `tests/JavaScript/farmer-messaging.test.cjs`: 4 tests (escaping, polling/idle stop,
  read markers, badge/toast). Mobile package: 16 tests, `tsc --noEmit` and ESLint clean.
- Laravel Pint and `php -l` on every changed PHP file; all Blade views compile.
- Browser walkthrough against a throwaway database with synthetic records only:
  a Municipal Head started a thread from a farmer record and sent a message; published
  an announcement; the farmer (phone size) saw the overview notice and both counts,
  read and replied, and opened announcements (counts cleared); the office saw the
  badge and the unread inbox row; a second farmer message appeared in the open office
  thread without reloading. Desktop and 390-pixel phone layouts had no horizontal
  overflow and no console, page or HTTP errors. The mobile screens were checked in
  sample mode at 390×844.

Not verified: production MariaDB, real farmer accounts, physical Android/iOS devices,
many simultaneous users, or a real slow network.

## Release and rollback

1. Get explicit owner authorization. Take and verify a private backup.
2. Deploy the reviewed commit through GitHub and `git pull --ff-only` on Hostinger.
   The code is safe before the migration: everything stays hidden.
3. Apply only this migration, by explicit path:
   `php artisan migrate --path=database/migrations/2026_12_07_000100_create_farmer_messaging_tables.php --force`
4. Mirror `public/js/message-thread.js`, `public/js/farmer-message-alerts.js` and
   `public/css/farmer-portal.css` to both public directories; rebuild route, config and
   view caches through the documented procedure.
5. Verify with a Municipal Staff account and a synthetic or consenting farmer account:
   send/reply both ways, another municipality's staff gets 404, provincial accounts see
   no navigation item, audit rows contain no message text.
6. The mobile part additionally needs `FARMER_MOBILE_ENABLED=true` and a distributed app
   build; neither has happened.

Rollback: revert the code to hide the feature. The three tables are additive and can
stay; do not drop them with real messages without a backup and owner approval.

## Limitations and open decisions

- No SMS, email or push notifications (owner decision); farmers see new messages when
  they open the portal or app.
- Refresh is polling (15 seconds in a thread, 60 seconds for the office badge), not
  real-time sockets, to suit shared hosting.
- No attachments, editing or deleting of sent messages, staff assignment or
  office-hours auto-reply.
- Farmers without an activated portal account cannot read messages until the office
  issues access; the office thread says so.
- Announcements go to all registered farmers of the municipality; there is no barangay
  or crop targeting yet.
- **Retention:** messages are kept indefinitely. The owner should decide a retention
  period and whether provincial oversight ever needs aggregate (not message-level)
  statistics.
