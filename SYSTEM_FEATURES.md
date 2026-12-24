# AgriLGU — Complete Feature Catalog

December 22 signature on farmer cards (deployed December 24, 2026): in **Settings → LGU profiles, websites & IDs**, each LGU can upload the signature of its farmer-card signatory (normally the municipal agriculturist). The picture is cleaned to dark ink on white and trimmed, and every farmer card of that LGU then shows it above the office signature line on the back, in the preview, print and PNG download. Each upload needs a tick confirming the signatory agreed. Only the System Owner, the province's Super Administrator and the municipal head can upload or remove it; the signature is never shown on the public LGU website, and it is removed automatically when the signatory's name changes. The cardholder still signs in ink. Needs one small database update before use. See `docs/LGU_SIGNATORY_SIGNATURE.md`. The LGU's uploaded logo, already at the top right of the card front, now also appears on the back beside the issuing office's details.

December 15 farmer card redesign (deployed December 24, 2026): the registry card has a portrait photo, a clearer name and ID, one aligned set of details, a larger QR code and more room for the address and signatures, over a calmer version of the same field artwork. Opening the card page now shows both sides straight away. Accents on names are no longer cut off under the signature line, and printing no longer includes the menu bar. A December 22 follow-up makes it safer to print: small text is larger and further from the cut edge, the footer shows a labelled registration date instead of a bare year, missing details and a missing photo are clearly marked, and the page, the printout and the download now size every name the same way. The card size, ID number and QR link are unchanged, so printed cards stay valid. See [the card redesign](docs/FARMER_CARD_REDESIGN_2026_12_15.md).

December 15 design and UX refresh (deployed December 24, 2026): the main menu is grouped by purpose (Daily work, Water & climate, Services & assets, Office tools) instead of one long list. The assistant button shrinks out of the way on phones, short screens and after scrolling. A farmer's record opens with their figures and assistance history, with less-used actions under **More actions** and the original Excel rows at the end. On phones, search stays visible while other filters open with one tap, figures and buttons sit two per row, and staff accounts show as cards instead of a cut-off table. It also corrects unstyled links, tiny page numbers, cut-off dropdowns and hidden screen-reader text that was showing. No records, permissions or workflows changed. See [the refresh and its measurements](docs/UX_REFRESH_2026_12_15.md).

December 10 soil, water and methods improvements (deployed December 24, 2026): **Soil & suitability maps** let the System Owner and provincial Super Administrators upload soil or land-suitability maps (GeoJSON, KML or KMZ, for example from BSWM); each parcel's crop-guidance page then shows its mapped soil series, texture, pH, drainage and suitability class beside the staff field readings, clearly labelled as a map reference rather than a field measurement. **Water sources** let agriculture staff record irrigation facilities — small water impounding projects, diversion dams, farm reservoirs, tube wells and others — with location, condition and drawn service area; they appear as a parcel-map layer, and each parcel's crop-guidance page says whether a recorded service area covers it. Edit rights match the machinery inventory; oversight roles view only. A printable **Methods & thresholds** page lists every rule, threshold and data source behind crop suitability, satellite checks and El Niño readiness, read from the running system, and counts how often satellite warnings were confirmed by later field checks. Two additive migrations are required; until applied, the soil and water features stay hidden. See [soil maps](docs/SOIL_REFERENCE_LAYERS.md), [water sources](docs/WATER_SOURCES.md) and [methods](docs/EVIDENCE_METHODS.md).

December 7 farmer ↔ LGU messages and announcements (deployed December 24, 2026): a farmer can write to their own municipal agriculture office from the farmer portal or the mobile app, and only that office's Municipal Staff and Municipal Head can read and answer. Staff open **Farmer messages** (unread first, with a red count in the navigation) or use **Message farmer** on a farmer's record; farmers see a notice and counts on their portal overview and the app's Home screen. Farmers see the office name, not individual staff names. The office can also publish short **Announcements** (optional end date, withdraw anytime) to every registered farmer of its LGU. Notifications are in-app only — no SMS, email or push. Provincial, regional, owner, veterinary, evaluator and visitor accounts have no access. Message text never enters the audit trail or any AI provider. One additive migration is required; until it is applied the feature stays hidden. See [messages and announcements](docs/FARMER_LGU_MESSAGING.md).

Expo app navigation (local preview): Home, My farm, a raised center Services button, Records and Account share one mobile-style layout on Android, iOS and Expo web. Services provides direct shortcuts to parcels, assistance, harvests and the farmer profile. Green selected states, labeled touch targets and brief press animations make navigation easier; imagery remains clearly illustrative.

November 25 Expo farmer app (local; not deployed): the new mobile app starts with **My dashboard** after farmer sign-in. It shows the farmer's own parcel count/recorded area, assistance and harvest record totals, recent activity, and links to **My farm**, **Records** and **My profile**. A clearly labeled fictional preview works without a server or account. Original illustrative farm images, colorful tiles, area-coverage statistics, expandable crop details and subtle animations improve navigation; reduced-motion preferences are respected. Live access uses existing activated farmer accounts and remains disabled until the companion API is deployed/enabled. This first version is read-only; offline records, mobile maps, AI, notifications and editing are not included. No production accounts/data or settings changed. See [mobile setup and limitations](docs/FARMER_MOBILE_APP.md).

November 25 additional GIS guidance (local, not deployed): **Explain this parcel** adds an **AI field-visit checklist** and **Explain satellite and rainfall signals**, alongside general crop-care checks. Staff choose a purpose and explicitly request advice; missing evidence stays visible and no farmer identity, coordinates or private notes are sent. **Compare saved evidence** places two of the selected farmer's loaded parcels side by side for the same crop period, with source dates and limitations. This comparison uses local records, makes no AI request and does not rank or diagnose farms. AI advice remains for the primary parcel only. See [GIS guidance and comparison](docs/GIS_MAP_ASSISTANT.md#additional-advice-purposes-and-parcel-comparison).

November 25 GIS assistance expansion (local, not deployed): **Explain this parcel** brings saved crop, field-visit, satellite, area-level rainfall and harvest evidence into the parcel map, with a suggested next action and links to source pages. An optional **Ask AI for suggested checks** action uses the existing reviewed crop guidance and sends only seven general categories; opening the panel makes no paid request. Missing/older data and mixed reporting periods are labeled, and historical crop years do not offer the GIS AI action. Ask-map prompt shortcuts, clearer interpreted filters and dated priority explanations help staff find parcels. Stale responses cannot change a newer selection, and incorrect harvest links no longer hide missing-harvest flags. See [workflow and limits](docs/GIS_MAP_ASSISTANT.md).

November 25 Assistant record expansion (local, not deployed): ask “Summarize all records in my scope” for eleven groups of permitted office records, including LGU setup, saved field checks and climate-assessment coverage. “Tell me about farmer [name]” finds a farmer; after choosing the correct match, “Show all their records” combines identity, parcels/crops, annual assistance/harvests, farm location/ecosystem, registry-reference coverage, imported workbook statuses, cooperative memberships, direct machinery assignments and saved field checks. Counts and bounded lists come directly from scoped database queries and show their source links and limits. Private contacts, birth dates, official reference values, notes, documents and credentials stay out of chat; detailed authorized records remain available through their existing pages. The assistant remains read-only and agriculture-focused. See [details and verification](docs/ASSISTANT_LGU_RECORDS.md#expanded-scoped-records--november-25-2026-local-not-deployed).

November 25 production release: runtime `43e9b9b` deploys the November 24 reports/import/map/parcel-advice features after PHP, JavaScript, synthetic MariaDB and browser checks. All 27 existing tables / 10,077 rows, settings and provider budgets were preserved; only the report archive table and its migration receipt were added. Live scoped renders/queries and public assets passed. Historical local-only notes below are superseded. See [release evidence](docs/NOVEMBER24_RELEASE_2026_11_25.md).

November 24 reporting and harvest follow-up (local; not deployed): a new **Reports** archive keeps monthly, quarterly and annual summaries for each account's area — one report per municipality and province is saved automatically after each month, and staff can generate any past period. Reports hold aggregates only and are never emailed. The dashboard municipality comparison now uses one reporting year for every activity figure, adds mapping coverage, assistance reach and harvest follow-up rates, orders by one chosen indicator and downloads as CSV — still with no combined score or ranking. A dashboard reminder lists planted seasons with no harvest recorded yet, and harvest records gain an Excel template and validated all-or-nothing import. The Assistant can break records down by barangay (farm location) inside the account's own area. The parcel map gains **Ask the map** (plain questions such as "corn parcels with no harvest this wet season" are understood locally and highlight matching parcels with counts) and a **field-visit priority layer** (overdue follow-ups, falling saved satellite readings, planted seasons without harvests — a planning aid, not a diagnosis), plus phone-friendly controls. The parcel crop-guidance page adds a locally composed **parcel briefing** and an explicit **Ask AI for crop advice** button that sends only seven category values (no names, IDs, places or coordinates) under the existing AI allowance and cache. Farmer assistance history, the audit trail and the Backup Folder now reflow as cards on phones. One additive migration (`generated_reports`) is required. See also [GIS map assistant](docs/GIS_MAP_ASSISTANT.md) and [parcel AI briefing](docs/PARCEL_AI_BRIEFING.md). See [period reports and comparison](docs/PERIOD_REPORTS_AND_COMPARISON.md), [harvest import](docs/HARVEST_IMPORT.md) and [the Assistant barangay breakdown](docs/ASSISTANT_LGU_RECORDS.md#barangay-breakdown--november-24-2026-local-not-deployed).

October 27 homepage showcase (deployed in `a095aaa`): all 28 feature areas now have clearly labeled fictional sample images, grouped into the existing seven workflows. Visitors can enlarge a preview, move to the previous/next image and close the viewer with Escape; ordinary image links and feature descriptions remain available without JavaScript. The samples illustrate records, maps, reports and office workflows without creating farmers, accounts, releases or other operational data. Existing sign-in access remains in place. Automated and browser checks passed; the showcase is live on agri-lgu.online. See [the showcase addendum](docs/HOMEPAGE_FEATURE_CATALOG.md#october-27-sample-showcase).

October 27 production address: the main site and office/farmer sign-in are now at `https://agri-lgu.online`. Existing main-domain links redirect with their paths preserved. Published LGU websites continue on their existing `agritarlac.online` subdomains; their sign-in leads to the new main domain. Accounts and records are shared with the existing installation, and the separate demo remains isolated. See [deployment verification](docs/DOMAIN_CUTOVER_2026_10_27.md).

October 26 deployment: the Assistant improvements and colorful Registry insights described in the next two development notes are now live in runtime `6cdf65a`. Existing accounts, records and settings were preserved; no migration was needed. See [the verified release](docs/ASSISTANT_REGISTRY_RELEASE_2026_10_26.md). Their original local-only labels below are historical checkpoints.

October 25 Assistant improvement (local; not deployed): the chat includes an optional agriculture topic picker, useful follow-up choices for broad or multiple farming questions, and clearer agriculture/system guidance labels. Questions about improving harvests, yellow crops and watering reach relevant reviewed guidance instead of software instructions. “Our LGU” works for account-scoped reports; unsupported irrigation-assistance filters explain their limit. Replies identify whether guidance was generated, reused or supplied directly from the reviewed guide. Agriculture-only scope and private local record queries remain in place. See [examples and verification](docs/ASSISTANT_AGRICULTURE_TYPING.md#october-25-guidance-refinement-local-not-deployed).

October 25 registry-insight redesign (local; not deployed): Farmers insights now show separate gender and ranked farm-location bars with counts and percentages of the current filtered result set. Colorful category bars, tinted panels and matching count/rank badges supplement the readable labels. Five locations are visible initially; additional top locations expand with the keyboard or pointer. Figures no longer need a chart-library download. Scope, applied filters, empty results and other/unrecorded locations are explicit. See [the UX record](docs/OPERATIONAL_UX_2026_10_25.md).

October 25 production release: the Assistant retrieval/refinements, LGU charts, parcel/satellite guidance, full-name finder, Outside LGU/Delisted sections, LGU office sign-in and sharper card mark are live in runtime `cdbc85c`. Existing data, accounts and provider settings were preserved; no migration ran. Earlier local checkpoint notes below are superseded for deployment status. See [verified release and testing limits](docs/OPERATIONAL_RELEASE_2026_10_25.md).

October 25 local refinements (not deployed): map and beneficiary searches now recognize full names across separate fields, including surname-first input. Older results cannot return after the map search is cleared. Satellite date shortcuts end on the last complete UTC day, and returning with browser Back offers an explicit image retry. Assistant workbook, cooperative, machinery and office-setup summaries explain that historical snapshots are unavailable when a year is requested. Common English/Filipino record questions are recognized while unsupported filters still ask for clarification. See [verification and limits](docs/OPERATIONAL_UX_2026_10_25.md).

October 25 local UX improvements (not deployed): the LGU dashboard shows mapping coverage, yearly assistance reach and monthly input-weight charts immediately, with readable figures and clear periods/units. The parcel workspace puts saved parcels and their crop period before optional profile details, groups record actions, and offers Retry parcels after failed loading. Satellite checks provide a three-step introduction, plain-language choices, recent-date shortcuts and clearer dated results. Empty or cloudy readings remain unavailable, never evidence of damaged crops. See [scope and verification](docs/OPERATIONAL_UX_2026_10_25.md).

October 24 LGU Assistant enhancement (local; not deployed): office questions now read more authorized saved data, including Outside LGU/Delisted workbook rows, cooperatives, machinery, seasonal crop records and LGU profile setup. The workspace overview covers eight operational sources. Replies identify source registers, account scope, reporting period and when the data was queried, with explicit limits. Unsupported filters clarify instead of misleading broader totals. Improved shared chat adds useful starter questions, readable source disclosures, mobile controls and Stop checking. Reviewed help includes workbook sections and LGU settings and requires its primary source citation. Private records remain local. See [coverage and verification](docs/ASSISTANT_LGU_RECORDS.md).

October 21 Assistant refinement (local source; not deployed): the Assistant remains limited to agriculture, related farm topics and permitted AgriLGU help/records. The proposed General questions mode was withdrawn and removed; arbitrary questions stay local and are declined. Improved prompts, first-question numbered steps and the gradual typing effect remain. See [agriculture scope and typing](docs/ASSISTANT_AGRICULTURE_TYPING.md).

October 21, 2026: an isolated staff demonstration is live at `https://demo.agritarlac.online`, using synthetic records and normal municipal-staff permissions. It has a separate database, credentials, application key, sessions and storage. Following explicit owner authorization, AI, satellite and Google Maps use the existing provider accounts. Demo limits are 20 AI requests/day (200/month) and 10 satellite requests/day (100/month); automatic satellite refresh remains disabled. Production visitor permissions are unchanged. See [the demo operations note](docs/STAFF_DEMO.md).

October 20 AgriLGU rename (deployed in runtime `e804e57`): visible application branding
now reads AgriLGU. The wordmark removes the e and uses the original A mark plus
Poppins Bold green griLGU; `agrilgu-wordmark-v2.svg` is 306 x 104 and its PNG is
1,224 x 416. The shared component, titles, navigation, public LGU pages, farmer
portal, identifier labels and Assistant copy use the new name. Existing farmer
IDs, QR destinations, routes, stored namespaces, private APP_NAME, provider
headers and original compact mark remain compatible. Both old/new names still
resolve in the Assistant. Cards retain their standalone front mark. The release
also preserves the LGU Settings/public-site design from `8d5b497`. See
[the verified deployment receipt](docs/AGRILGU_NAME_DEPLOYMENT_2026_10_20.md).

October 20 full-field farmer-card revision (deployed in runtime `ddcc8d8`): the landscape
extends to every edge on both sides without boxed information panels. Dark
forest-green text sits over a continuous warm wash in the shared background;
the QR keeps a small opaque cream scan area. Logo white margins blend into
the landscape using matching CSS/canvas multiply compositing; original uploaded
assets are retained unchanged. The larger QR panel is transparent. The front uses only the standalone agriculture mark on the left, retains
the issuing LGU seal on the right, labels the identifier Registry ID and adds
recorded declared area and mapped-parcel count below the photo. The back has no
system logo or wordmark; its header shows issuing-office details and available
contact channels, with return/lost-card/record-correction guidance above the ink
signature area. The existing record creation date is labeled Registered.
Screen/print and canvas use the same artwork version `20261020-open-field`.
No record, schema, permission, QR destination or parcel-address rule changes.

October 20 compact green wordmark follow-up is deployed in runtime `eeb9ed9`. The e uses agriculture green; the A mark and griLGU sit closer together. The shared v4 asset supplies site and farmer-card screen/print/canvas branding. All 27 tables / 9,987 rows and environment/provider settings were preserved. See [the deployment receipt](docs/GREEN_WORDMARK_DEPLOYMENT_2026_10_20.md).

October 20 Assistant update (deployed in runtime `80166f4`): reviewed general agriculture
questions now use ten canonical topics alongside existing system help, with
local unrelated-question refusal. Raw chat and records stay local. General
livestock-care guidance is available to veterinary roles without additional
operational access. Numbered replies use safe semantic lists, including legacy
inline sequences. Corpus: 42 passages / 39 topics, bounded at 48 entries with
unchanged byte/retrieval limits. See [agriculture help](docs/ASSISTANT_AGRICULTURE.md)
for source provenance, limitations, tests and deployment requirements.

Deployed and verified October 20, 2026 in runtime `fed7289`: **LGU profiles, public websites and Poppins eAgriLGU branding**. Settings lets authorized office managers configure the LGU logo, approved office contacts/location and printed ID signatory, then prepare and publish an LGU website with services, announcements and office hours. Published pages use the `/lgus` directory and fixed public links; optional subdomains require host DNS/HTTPS setup. Pages remain unpublished until an authorized manager publishes them. Site/card branding uses Poppins Bold, the owner's logo as A and a blue/red e. The farmer card keeps a visible green-field background and removes the Republic emblem/heading. Existing records/accounts were preserved; the two new LGU tables remain empty and subdomain DNS was not changed. See [the deployment receipt](docs/EAGRILGU_LGU_DEPLOYMENT_2026_10_20.md), [LGU profiles](docs/LGU_PROFILE_SETTINGS.md), [LGU websites](docs/LGU_PUBLIC_WEBSITES.md) and [branding](docs/AGRIGOV_BRANDING.md).

October 19 satellite-index expansion (deployed in runtime `aeb8eb5`): the existing parcel
field check adds NDMI for investigating vegetation water stress, SAVI for sparse
crop cover and EVI for dense vegetation alongside NDVI. Each explicit search
processes one selected index with its own map, measurements, legend and history.
NDMI uses an approximately 20 m grid; the other indices use approximately 10 m.
The climate dashboard remains NDVI-only; no risk levels are inferred from an
index. Shared request allowances and provider settings remain unchanged.
See [satellite indices](docs/SATELLITE_INDICES.md).

October 18 efficiency follow-up (deployed in runtime `aeb8eb5`): owner/admin aggregate
usage and server/database metrics, viewport-triggered map startup, reusable crop
and reauthorized satellite views, and longer historical NDVI caching. Actual
Google billing remains in Google Cloud. See [cost and efficiency](docs/COST_EFFICIENCY.md).

October 16 internal architecture refactor (deployed in runtime `aeb8eb5`): business
workflows are grouped into Farmers, Land, Agriculture, Animal Health, Climate,
Assistant and Reporting modules within the existing Laravel application.
Local reports and crop-to-harvest checks use explicit module interfaces.
Existing pages, permissions and record formats retain their current behavior.
See [the architecture guide](docs/MODULAR_MONOLITH.md).

October 15 whole-parcel crop display: saved crop records without drawn sections
now show their crop-color tint and icon immediately. All parcel outlines stay
white; parcels without crop records remain white. Drawn sections retain their
own colors without tinting the remaining land. A whole-parcel tint identifies
the recorded seasonal crop and does not measure planted hectares. Saving a
crop updates the edited parcel before the dialog closes.
Near-closed crop marks also retain their shading when a tiny final click crosses
the starting edge. The display correction keeps the saved points unchanged and
still checks the parcel boundary and neighboring crop sections.

The interface now uses locally hosted Inter typography for navigation, office
forms/tables, chat, homepage, login, farmer portal and crop labels. Controls use
the shared font and tabular table numerals improve numeric scanning. System
fallbacks keep text readable while the font loads.

October 15 crop-map correction: the map's crop-layer callback now lets saved
crop colors and icons load when the parcel map opens and refresh from the save
response before the crop dialog closes. Parcel bases stay white; saved rice,
corn and other crop sections retain their colors above them. No replotting or
record changes are needed. The full JavaScript suite passes 264 tests; live
authenticated visual acceptance remains to be confirmed.

The visible application brand is now **eAgriLGU** across login, dashboards, navigation, farmer portal, Assistant, public parcel pages and digital farmer IDs. Existing registry identifiers and compatibility headers remain stable, and the production session/cache namespace is preserved.

Deployed October 14, 2026 (`166cdcb`): the **El Niño Readiness** workspace combines a scoped municipality/barangay
risk map, seven-day rainfall forecasts, dated drought/seasonal rainfall
assessments, explicitly reported affected parcels and saved NDVI readings.
Office staff record Normal, Watch, Alert or Critical with evidence and review
dates; missing or expired assessments show Not assessed. Municipality colors
show the highest current office priority, while available barangay outlines
(Ramos/Baguio) keep their own assessment. Forecast and satellite observations
show sources and dates and do not automatically declare drought or damage.
Oversight is read-only; visitors, evaluators, vets and farmer sessions have no
access. Staff can update or withdraw assessments with validation and conflict
protection. Installation requires the additive climate-registry migration and
the documented runtime/assets bundle. These are installed on Hostinger;
the registry starts empty with no disaster reports prepopulated. Server role,
data-preservation and rainfall checks passed; map/NDVI visual checks remain pending.
See [El Niño readiness](docs/EL_NINO_READINESS.md).

Automated evidence refresh is available through scheduled source snapshots:
Open-Meteo forecasts run every six hours and recent-rainfall/reference
comparisons run daily. Recent rain moved from CHIRPS to Open-Meteo history on
December 24, 2026 (local, not deployed) after the CHIRPS feed stopped. Copernicus Sentinel-2 remains on-demand by default to
protect processing quotas, with a separately capped opt-in command. These
snapshots support staff review and never create a risk assessment or mark a
parcel affected. See [automated climate evidence](docs/CLIMATE_AUTOMATED_SOURCES.md).

Deployed October 15, 2026 (`fcfa8ca`): Farmers camera changes coalesce
close-range overlay work, skip redundant distant refreshes and reuse crop badge
markers across compact/full zoom states. Crop-modal saves reuse authoritative
validated rows, batch layer notifications and close on the next frame, so new
crop icons and lines appear faster without duplicate layer reads. Parcel
geometry, crop records, icons, colors and permissions remain unchanged.

Deployed October 14, 2026 (`8861fda`): all saved parcels
use white outlines and pale white fills across every Farmers map scope. A
parcel with only a saved crop classification also stays white; crop icons and
separate saved crop sections retain their crop colors above the parcel base.
Crop filtering, hover feedback, focus/hide controls and edit visibility retain
their behavior. Stored parcel colors, geometry, hectares and exports are
unchanged. This supersedes the earlier Ramos-only and classification-color
presentation and includes the whole-map crop-drawing work.

The same release lets staff use **Record harvest** beside a saved crop section.
The direct harvest form preselects the farmer, parcel, section, compatible crop,
year and season. Production is entered explicitly; no quantity, hectares or yield
is inferred. The server checks office scope and matching records. Release-projected
harvests remain managed through their assistance release. Signed-in Maps/NDVI
browser acceptance remains pending; the runtime/schema/asset checks passed.

The follow-up crop-badge refinement (`a73f5a7`) keeps grouped parcel icons compact
when the map is zoomed out and restores the larger labeled crop badge at close
parcel view. This is display-only and does not change saved crop records.

Deployed October 14, 2026 (`8861fda`): the Farmers parcel map shows
saved crop lines and shaded sections across all loaded parcels for the selected
year and season, without choosing a farmer first. Zoomed out, parcels show
grouped crop icons; zooming in shows icons on individual sections. Click a
section to see its farmer while keeping the other parcels visible. Loading uses
small batches, displays progress, preserves completed drawings on a partial
failure and lets Retry continue the remaining batches. Focus, hide and crop
filters still apply. Stored parcel/crop records remain unchanged.

Deployed correction, October 12, 2026 (`2d366ae`): Satellite field check has
separate per-account limits for picture searches and image loads. Ordinary map
requests and other users cannot consume these limits. A genuine temporary limit
shows a retry countdown and pauses the affected button without automatically
sending another request. Daily/monthly provider allowances remain unchanged.

Deployed October 12, 2026 (`c1d83db`): the general Ramos map automatically colors
parcels with saved crop classifications for the selected year/season. Parcels
without a record remain white. Colors identify recorded crops; they do not
measure planted hectares. Earlier local follow-ups below are included in this
and the preceding releases. See [deployment receipt](docs/GITHUB_DEPLOYMENT.md).

Local follow-up, October 12, 2026 (not deployed): drawing a crop line across a
concave parcel notch is stopped at the point that would leave the saved parcel.
Staff can continue by adding points around the bend or along the white outline.
The server repeats the containment check. Whole-map saved crop icons remain
visible over terrain and map labels, including in white Ramos parcel areas.

Earlier local stage, October 12, 2026 (superseded by the October 14 follow-up):
the Ramos Farmers map used white for imported Earth/KML plots without crop
records and crop colors for saved classifications. Crop icons and planted
sections remained visible; stored parcel colors, geometry and exports were
preserved. The October 14 local presentation keeps parcel bases white in every
Farmers map scope.

Local follow-up, October 12, 2026 (not deployed): crop sections can sit beside
each other and share edges, but cannot cover the same land. Overlapping drawings
stay unfinished for correction; conflicting point edits restore the previous
shape. Saving also checks overlap on the server. Existing conflicts appear as
outlines with a correction message; records and crop icons are preserved.

Local follow-up, October 12, 2026 (not deployed): crop marks drawn around a
simple enclosed section show translucent crop-color shading and an interior
crop icon in the editor and selected-farmer map. Two-point or crossing marks
remain lines. Shading is visual only, calculates no hectares and preserves the
saved parcel. Selected crop icons stay visible over terrain and competing map
labels; overview symbols keep their existing collision handling.

Deployed follow-up, October 12, 2026 (`89ff3d1`): opening the Farmers parcel map
automatically shows icons for saved crops in the chosen year and season without
clicking a farmer. Multiple crops share a parcel badge; missing crop records have
no icon. Parcel recoloring remains optional. Zooming separates overlapping icons,
and selecting a farmer reveals the detailed crop lines/areas. Icons describe
saved classifications, not current growth. Requests remain permission-scoped.

Deployed follow-up, October 12, 2026 (`d89aa10`): the Assistant is context-aware
within AgriLGU. It can explain who it is, whether it understands the system,
which allowlisted workspace module is open, and the authenticated role and
office scope. The same release includes read-only registry data-quality review,
guided follow-ups, a visible pending-state cue, crop-editor error handling and
Ramos farmer-card artwork/signatory support. These changes preserve policy
authorization, veterinary isolation and private-record boundaries. See
[GitHub deployment](docs/GITHUB_DEPLOYMENT.md).

Deployed follow-up, October 12, 2026 (`89ff3d1`): seasonal crop recording now
supports freehand visual crop marks made from two or more points inside the
saved parcel. These marks do not calculate hectares; existing enclosed crop
areas remain compatible. The server, editor, crop layer and map renderer keep
the same role, municipality and parcel-boundary safeguards.

Local follow-up, October 12, 2026 (not deployed): the Office Assistant is
context-aware within AgriLGU. It can answer who it is, whether it understands
the system, what allowlisted workspace page is open, and which authenticated
role and office scope are active. These answers use application-owned labels
and account state only; they do not read farmer records or call OpenAI. A page
hint never exposes unsaved fields, grants access or overrides role policy.
Veterinary users remain limited to Animal Health operations. See
[Office Assistant](docs/OFFICE_ASSISTANT.md).

Local follow-up, October 12, 2026 (not deployed): the Office Assistant now
shows a ChatGPT-style pending bubble while a request is being prepared. It
announces “Thinking…” to assistive technology, animates a small progress cue
when motion is allowed, and returns to the verified answer or safe retry state
without revealing internal model reasoning. The conversation, permissions,
privacy boundary and browser-only chat retention are unchanged. See
[Office Assistant](docs/OFFICE_ASSISTANT.md).

Local follow-up, October 12, 2026 (not deployed): the Office Assistant can
review current registry completeness inside the signed-in user’s permitted
scope. Ask “What needs attention in our registry?” for counts of missing FFRS
references, missing farm locations, farmers without saved parcels and plots
without boundary geometry, with links to the existing farmer review filters.
It is a read-only local query, does not send farmer records to AI and does not
pretend to provide historical-year quality totals. See
[Office Assistant](docs/OFFICE_ASSISTANT.md).

Local workflow follow-up, October 11 (not deployed): replies offer follow-up
buttons for steps, language, related records and years. Click to fill an editable
message, review it and press Send; unfinished drafts are preserved. After finding
a farmer, an assistance/harvest request can ask “Selected farmer” or “Whole
office” while keeping the requested year. A year-only reply still asks which scope
to use. Permissions apply again when the report runs; veterinary suggestions stay
within Animal Health. See [Office Assistant](docs/OFFICE_ASSISTANT.md).

Local follow-up, October 11, 2026 (not deployed): system-help follow-ups keep the
chosen English/Filipino language. After a guide, ask “In Filipino” or “In English”
to explain the same topic in that language. Private records are not translated by
AI. Simple questions about farmer IDs, parcels and seasonal crops open help
instead of registry totals. Recognized unsupported report filters—such as corn,
dry season, a month, female farmers or dog vaccinations—clarify and direct staff
to the relevant register instead of showing broader totals. The chat displays a
retry countdown after rate limits and improves keyboard focus while preserving
drafts. See [Office Assistant](docs/OFFICE_ASSISTANT.md).

Deployed follow-up, October 11, 2026 (`82a24c4`): the Assistant can introduce
itself, answer greetings or thanks, explain its technology and describe what it
can do in English or Filipino without calling AI or reading office records.
Its reviewed help now covers all documented AgriLGU features through 24 topics
and 31 guide passages: the dashboard, weather, cooperatives, machinery, protected
files, auditing, geofences, farmer registry/data review, assistance management
and coverage, plus the existing parcel/crop, seed-import, harvest, Animal Health,
sign-in and ID-card guidance. It remains an AgriLGU helper rather than an unrelated
general chatbot or a tool that browses files or changes records.

After a help answer, ask “Explain more”, “Make it shorter”, “Give an example” or
“Step by step”. The Assistant remembers only the approved help topic and format
for up to 15 minutes in a protected reference. “Explain this page” uses the
current page as a relevance hint. Permissions still apply.
Satellite/NDVI and Assistance coverage have their own page guidance. Greetings
and thanks preserve the earlier help topic or validated report reference.
Generic workbook-upload help on the assistance page keeps its seed-import
guidance; the page does not grant access to any records. Veterinary accounts
keep Animal Health-only operational access and can also ask who the Assistant is
or how its AI/privacy works. Private records and the conversation stay inside
AgriLGU. The release passed 386 PHP tests / 2,493 assertions and 198 JavaScript
tests. All 21 tables / 9,372 existing rows, schemas and private configuration
were preserved; no account, migration or environment change ran. Live identity,
help/follow-up, page-context, permissions, reports and provider/cache smoke checks
passed. Runtime `82a24c4` was pushed through GitHub and pulled on Hostinger.
See [Office Assistant](docs/OFFICE_ASSISTANT.md).

The deployed RAG follow-up adds documented sources to Assistant workflow answers.
It retrieves relevant reviewed guidance, checks returned source references and
reuses accepted general answers for ten minutes. Failed AI replies fall back to
saved guidance; missing evidence is stated honestly. Farmer records and totals
remain fresh, permission-scoped local reads. No private records or conversation
go to OpenAI. Natural English/Filipino workflow phrasing is improved and separate
tasks prompt a clarification. Hostinger installed runtime `7d36fff` on October 11;
all 21 tables / 9,366 existing rows and their schemas were preserved. See
[ASSISTANT_RAG.md](docs/ASSISTANT_RAG.md).

Deployed update, October 11, 2026: **Assistant** is now one conversation inside the
signed-in office system. Ask for help, permitted farmer information and reports
without choosing modes, sections or a year form. It resolves years/farmer choices
and clarifications in messages, with current scope and source shown. Reports stay
inside AgriLGU; AI receives only canonical static help topics, never raw questions
or record history. Existing permissions apply, excluded private fields remain
excluded, and veterinary users receive Animal Health only. Visitors/evaluators/
farmer sessions are denied. Records remain read-only. The application and MySQL
integration were verified with synthetic data; Laravel 12/PHP 8.3+ and the
Assistant are now deployed with verified live role/report/provider checks.
See [OFFICE_ASSISTANT.md](docs/OFFICE_ASSISTANT.md) and
[AI_ASSISTANT_IMPLEMENTATION_PLAN.md](docs/AI_ASSISTANT_IMPLEMENTATION_PLAN.md).
AgriLGU corn branding, the in-page seasonal crop editor, saved crop icons and the System Owner/Super Admin satellite/map usage panel are deployed in runtime `c322a5e` on October 10, 2026. Existing records and farmer IDs are unchanged. Usage shows local NDVI reservations and outgoing Google Static Maps attempts, not complete provider billing or interactive map loads. The deployed runtime has no planted-section harvest link; a local additive follow-up now permits a direct harvest to reference one keyed saved section after matching farmer, parcel, year, season and crop checks. Release the migration, crop/harvest backend and harvest form together; release-projected rice harvests remain unlinked.

The deployed October 20 card replaces the earlier field-artwork and Ramos presentation notes. The front/back use the same visible rice-field artwork and Poppins eAgriLGU wordmark in screen, print and PNG rendering. Configured LGU details and logo take precedence; active Ramos, Tarlac retains its municipal seal when unconfigured, and other unconfigured offices use the DA logo. The Republic emblem/heading is removed. Readable information panels, white QR quiet area, ink-signature lines, identifiers, complete parcel addresses and access rules remain. See [farmer IDs](docs/AGRIGOV_FARMER_IDS.md).

Bicol Region is live with 114 explicit planning/reference geofences: Albay 18, Camarines Norte 12, Camarines Sur 36 including Iriga City, Catanduanes 11, Masbate 21, separate Naga City 1, and Sorsogon 15. The import is atomic and idempotent, preserves existing rows and accounts, and is activated only through `BicolBoundarySeeder` plus `region-access:configure --region=region5`; it issues no accounts. Naga City is a separate scope. See `docs/BICOL_BOUNDARY_SOURCES.md` for sources and limitations.

MIMAROPA is live on Hostinger as of September 23, 2026 (runtime `33a150c`), with 73 municipality/city planning geofences across its five provinces and the separate Puerto Princesa City scope. Calapan stays under Oriental Mindoro. The verified import preserved every existing record and account. Its region membership is configured, so MIMAROPA appears in the Farmers region chooser. The small-island checks retain Kalayaan's full source shape and all 36 Cagayancillo parts in a compact reference. These outlines require LGU/NAMRIA verification before official use. See [MIMAROPA sources, checks and deployment status](docs/MIMAROPA_BOUNDARY_SOURCES.md).

Latest interface release: Hostinger installed `bd75ced` on September 24, 2026. Farmers opens directly to the visible directory and parcel map with role-aware region/province/municipality filters, and office/farmer sign-in share one clear audience switch. Homepage collages use Previous/Next arrows. CALABARZON has one active Regional Head plus active provincial administrator and staff accounts for Cavite, Batangas and Laguna; each account's live sign-in and assigned municipality choices were checked.

Deployment status: the September 20, 2026 Hostinger release includes the welcome collage, dashboard graphs, assistance coverage, Ramos barangay references, Region II, Negros Island Region and Mountain Province geofences. See `docs/FULL_DEPLOYMENT_2026_09_20.md` for verified scope and limitations.

The September 21 Hostinger release adds compact dashboard charts/tables, the remaining 53 CAR geofences (77 municipality/city references total), and the office sign-in confidentiality/testing notice. Existing data and account assignments were preserved. See `docs/CAR_DASHBOARD_DEPLOYMENT_2026_09_21.md`. The pending primary farmer-ID display/search update was not included.

## 1. System overview

Regional Heads can oversee the active provinces and separate city scopes in their assigned region, view operational reports/maps, and manage provincial heads and lower accounts there. Operational editing and geofence editing remain unavailable to them. Provincial heads use the province-limited Super Admin role. The System Owner manages Regional Head assignments. See `docs/REGIONAL_SUPERVISION.md` for setup and deployment status.

The system uses the **AgriLGU** name and a corn-and-leaf A emblem across its welcome pages, office/farmer login, dashboard/navigation, farmer portal, browser tabs and digital/printed cards. Green and gold retain the agriculture identity, while official seals remain separate. Actual farmer ID numbers and existing sign-ins stay the same. This October 10 branding update is local and pending deployment; historical releases used AgriGOV. See [AgriLGU branding](docs/AGRILGU_BRANDING.md).

The Agriculture Information System is a Laravel and MySQL platform for multiple supervised provinces for managing agricultural records across the Provincial Agriculture Office and participating municipal agriculture offices. It combines farmer registration, GIS land mapping, agricultural and fisheries assistance, animal-health services, cooperative management, machinery monitoring, protected files, dashboards, reporting, user administration, and audit records in one municipality-aware system.

The application is designed for multiple offices using the system at the same time. Every operational record is assigned to a municipality, and users only receive the records and actions allowed by their role.

An explicit System Owner demonstration import can populate four clearly labeled sample farmers in each of three Region I municipalities, three hypothetical plots per farmer and sample rice distribution: 12 farmers, 36 plots, 12 releases and three batches (480 kg total). The import preserves existing records and accounts, issues no farmer sign-ins, and rejects duplicates or changed samples. A separately authorized September 24 testing operation enabled portal sign-in for exactly these 12 synthetic farmers; all 12 live sign-ins were verified. **These samples appear in dashboard totals and do not represent actual farmers, surveyed land or seed delivery.** This was deployed to Hostinger on September 24, 2026 for Bacarra, Narvacan and Bacnotan after a verified private backup. See `docs/REGION_I_SAMPLE_DATA.md` for workspaces and verification.

### Public farmer welcome page

- Visitors to the homepage can read guides to farmer registration, crop inputs, fisheries assistance, animal health, farm mapping, cooperatives, and machinery inquiries.
- The homepage presents farming/fishing photographs as a bold collage, with services before the system overview, separate farmer/office sign-in, keyboard-friendly disclosures, and manual Previous/Next collage arrows. Its layout adapts to phones and keeps decorative transitions low-motion; this visual redesign was deployed September 20, 2026.
- A clearer three-line welcome message highlights the farmer audience. Buttons, links, photo frames, and service disclosures give subtle visual feedback; section shortcuts preserve keyboard focus and mark the current section. Reduced-motion preferences remove the decorative movement.
- Official DA, RSBSA Finder, PhilRice, ATI, BFAR, and PAGASA links provide program, learning, and weather information.
- An office-visit checklist helps visitors prepare their information; the local office confirms requirements, schedules, and eligibility.
- Mobile navigation and keyboard-accessible service disclosures work alongside a separate office sign-in entry.
- Credited Philippine agriculture photographs illustrate the services, including rice farming, fisheries, livestock, and machinery.
- Twenty photographs show Philippine farming, fishing, crops and livestock in five different collages, with four photos per view and wrapping Previous/Next arrows. The first four photos work without JavaScript; later collages load when visited.
- System features now describes 28 areas across seven groups: farmer records/access; land/crops/maps; weather/field decisions; assistance/harvests; everyday office work; connected offices/guidance; and access/accountability/data. It includes the portal, IDs/QR, satellite indices, El Niño readiness, field checks, Assistant, LGU websites, protected files, accounts, audit and import/export tools alongside the core modules.
- Category shortcuts lead to native expandable descriptions with concise bullet lists, office/farmer sign-in and a public LGU directory link. All descriptions remain available without JavaScript and the layout adapts to phones. The catalog is static public information; tools remain subject to the existing permissions. The catalog deployed in runtime `95e831a`. See [homepage catalog](docs/HOMEPAGE_FEATURE_CATALOG.md). The DA seal continues to accompany official resource links.
- The page displays no private records or operational totals and does not offer public applications, account registration, or equipment bookings.
- Signed-in users keep their existing dashboard or Animal Health destination.

## 2. Supported user roles

| Role | Main access |
| --- | --- |
| System Owner | Oversight of all configured provinces; province Super Admin management, geofences, and global audit/security |
| Super Administrator | Operational viewing, municipality geofences, staff management, and audit records limited to the assigned province |
| Provincial Agriculture Staff | Operational access within the assigned province, with the ability to select a municipality when creating or importing records |
| Provincial Veterinary Office | Access within the assigned province, limited to Animal Health services |
| Municipal Head Agriculturist | Full operational access for the assigned municipality and management of municipal staff accounts |
| Municipal Staff | Operational access limited to the assigned municipality |

### Role and municipality safeguards

- Municipal accounts can only view and manage records belonging to their assigned municipality.
- Provincial agriculture staff can work across municipalities but must select the correct municipality for new records and imports.
- Provincial Veterinary Office accounts can only access the Animal Health module.
- System Owners and Super Administrators have read-only oversight of ordinary operational records.
- A Benguet Super Admin sees only Benguet workspaces; a Tarlac Super Admin sees only Tarlac workspaces. The same separation applies to staff, maps, dashboards, reports, searches, and exports. Data in other provinces is retained.
- Provincial agriculture and veterinary staff require their own province assignment. Unassigned or inactive province access is blocked at login and on protected requests.
- System Owners can manage geofences across provinces; Super Administrators can manage only their province’s geofences.
- Dedicated GIS Evaluator accounts can review active municipality geofences and available read-only barangay reference layers across configured provinces. They cannot access farmers, parcels, assistance, dashboards, snapshots, exports, drafts, accounts, audit trails, or editing actions; those operational queries are not run for evaluator sessions.
- Restricted visitor accounts keep the `super_admin` role for compatibility while using `visitor_mode` to provide an independent, unassigned identity. They can view aggregate system coverage and active municipality geofences only. Farmer, parcel, assistance, harvest, account, audit, and export details are excluded from their dashboard and boundary responses.
- Evaluators must change their temporary password before viewing maps and have an enforced expiry date. Boundary visits and password changes are audited. NAMRIA evaluation access is issued for 30 days.
- System Owners and Super Administrators cannot access the Backup Folder.
- Municipal Heads can only manage Municipal Staff accounts from their own municipality.
- Every protected record is checked again on the server before it can be viewed, changed, deleted, downloaded, previewed, or exported.

## 3. Authentication and session security

- Secure email and password login.
- Desktop sign-in places the form beside an eight-photo Philippine agriculture slideshow that loops automatically without visible controls. On smaller screens the form comes first. Reduced-motion preferences disable automatic playback; photo credits are linked as Image sources in the sign-in footer.
- Below the office sign-in button, a confidentiality notice states that access is for authorized testing and validation, asks participants to keep nonpublic information confidential, and restricts sharing or reuse of confidential materials to reproduce AgriLGU without the owner's written permission. A required **I have read and understood** checkbox must be checked before office sign-in; both browser and server validate it. It starts unchecked and stays checked after an incorrect password so the user can retry. This is an acknowledgment, with no stored signature or separate acceptance record. The checkbox update is live on Hostinger as of September 21, 2026 (610013d). Farmer sign-in is unchanged.
- Optional “Remember me” login.
- Passwords are stored as one-way hashes and cannot be retrieved as plaintext.
- New and changed passwords must be at least 12 characters, and passwords that appear in known public data breaches are refused. A few ordinary words together satisfy this and are easier to remember than a short password with symbols. The check never sends the password itself, and account creation still works when the office has no internet connection.
- Session ID regeneration after a successful login.
- Active-account and supported-role validation.
- Municipality assignment and municipality status validation for municipal accounts.
- Last-login timestamp tracking.
- Successful, failed, and blocked login auditing.
- Sign-in attempts are limited to five per email address from one device before a five-minute lockout, which is recorded once in the audit trail. Signing in successfully clears the count, and a lockout on one account never blocks a colleague signing in from the same office.
- Secure logout with session invalidation and CSRF-token regeneration.
- Signed-in pages use non-storable responses; restoring a page with the browser's Back/Forward cache hides its old contents and reloads it to check the current sign-in session.
- Automatic logout after 15 minutes of inactivity.
- One-minute session-expiration warning.
- Activity synchronization across browser tabs.
- Server-side idle-session enforcement even when browser JavaScript is unavailable.
- Throttled activity heartbeat while a user is active.

### Shared interface behavior

- Consistent green/yellow theme with a nearly white background and faint corner tints, solid work surfaces, Roboto typography, readable form controls, and visible keyboard focus; color rules are documented in [GREEN_YELLOW_THEME.md](GREEN_YELLOW_THEME.md).
- Navigation grouped into daily work, office tools, and administration as permitted by the account role.
- Mobile menu with keyboard focus handling and a skip-to-content link.
- Optional form sections keep entered values and open when validation errors need attention.
- Error summaries link to the first field to check; the existing idle-session warning explains the risk to unsaved changes.
- Detailed assistance, Animal Health, machinery, and farmer charts open through labeled reports or insights, with readable figures available if charts fail.

Implementation status and remaining staff/staging checks are documented in [DESIGN_IMPLEMENTATION.md](DESIGN_IMPLEMENTATION.md).

## 4. Dashboard and analytics

### Municipal and provincial operations dashboard

- Annual assistance reach: distinct registered farmers with a valid same-municipality release, farmers without such a recorded release, and the share of the current registry reached.
- Releases requiring a valid farmer link and undated releases excluded from annual figures.
- Current geofence coverage across active municipalities, with missing and conflicting active versions shown separately.
- These figures appear under **Reports and office details → Program activity and equipment** and follow the account's authorized scope.

- Registered farmer totals.
- Farmer mapping coverage.
- Mapped and unmapped farmer counts.
- Total farm parcels and mapped hectares.
- Agriculture and fisheries assistance release totals.
- Kilograms of eligible farm inputs released.
- Fish fingerlings released.
- Animal-health service and animal totals.
- Cooperative totals.
- Machinery inventory, availability, and maintenance indicators.
- Current-month activity summaries.
- Monthly assistance-release trend chart.
- Leading seed varieties and assistance items.
- Recent agriculture and fisheries releases.
- Recent animal-health services.
- Recent parcel activity.
- Farmers missing FFRS numbers.
- Farmers missing farm locations.
- Farmers that still need parcel mapping.
- Backup-file summary for roles allowed to access protected files.
- Role-aware dashboard actions and links.
- A default view with four key figures, up to three common actions, attention items, and five recent assistance releases.
- Attention shortcuts open farmers missing parcels, FFRS numbers, or locations and machinery requiring maintenance.
- Reports disclosure for detailed totals, current-month activity, charts, recent services, and parcel activity; chart loading starts when opened and monthly figures remain available without charts.
- A **View graphs and reports** shortcut near the dashboard heading.
- Machinery condition and availability charts grouped by equipment type, with missing inventory classifications shown explicitly.
- Monthly animal-health graphs showing service counts by vaccination, deworming, vitamins/supplementation, and treatment.
- Fingerlings distributed by active municipality, measured in pieces separately from release counts and beneficiaries.
- A reporting-year selector for monthly animal-health services, fingerling quantities, and municipality production comparisons. Other totals retain their stated reporting periods.
- Production comparisons by municipality, commodity, and unit for accounts with multiple active municipalities in scope; no combined score or mixed-unit total.
- A commodity/unit selector for the yearly production trend, with missing harvest entries distinguished from recorded zero production.
- Figures tables behind every graph, including notices for incomplete or undated records; they remain usable when charts cannot load.
- Municipality graphs show eight offices at a time with name search and Previous/Next controls. Full figures open on request in scrollable tables, keeping large regional and national dashboards compact. This update was deployed to Hostinger September 21, 2026.

### System Owner and Super Administrator dashboards

- **Satellite & map usage** shows shared service activity across AgriLGU offices for scoped Super Administrators and the System Owner. Visitors, Regional Heads and staff do not receive this panel.
- NDVI satellite checks show local daily/monthly request allowances, usage, remaining requests, progress, near-limit warnings and UTC reset times. Satellite pictures share these allowances; cached results are excluded.
- Google Maps shows recorded server-side satellite-image requests for parcel and municipality exports. Failed attempts are included; cached images are excluded. Full interactive-map usage, charges and provider quotas remain in Google Cloud, with a dashboard link.
- Counters are cache-backed and best-effort; clearing the application cache resets them. Google tracking begins with this update. Provider billing and Copernicus processing units are not estimated. Configuration and unavailable states are explained without exposing credentials or farmer details. This update is local; deployment is pending. See `docs/PROVIDER_USAGE_DASHBOARD.md`.

- Separate province-wide municipality comparison with search, status filters, sorting, and scoped directory links.
- Farmer totals per municipality.
- Mapping coverage and mapped hectares per municipality.
- Distribution, animal-health, cooperative, machinery, and staffing statistics.
- Identification of municipalities without a Municipal Head.
- Identification of municipalities without farmer records.
- Identification of municipalities behind on parcel mapping.
- Monitoring of operational records that have no assigned municipality, visible only to the System Owner.
- Read-only oversight without operational data-entry controls: all provinces for the System Owner, or the assigned province for a Super Administrator.

## 5. Farmer registry

- Local follow-up, not deployed: **Outside LGU** and **Delisted** sections under Farmers retain the selected authorized LGU/region/province scope. Staff can search original names, FFRS, RSBSA and parcel references, page through source rows and expand every original workbook field. Delisted entries show recorded Duplicate, Deceased and Inactive reasons without creating active farmers or IDs. Repeated parcel/commodity rows stay separate, and counts explicitly measure source rows. Empty/unavailable source data is explained. Existing office read permissions apply. See [workbook sections](docs/FARMER_WORKBOOK_SECTIONS.md).

- Create, view, edit, search, filter, paginate, and delete farmer profiles.
- Farmers opens directly with farmer records and the parcel map across the account's authorized area. A System Owner can filter by region; a Regional Head can filter by province or separate city scope within the assigned region. Municipality filtering is optional, and existing municipality bookmarks still work.
- Location filters apply to records, totals, farmer search and parcel data together. Provincial and municipal permissions remain fixed. Broad map views explicitly label capped outline/parcel layers and can be narrowed by location.
- Registry totals and map data reflect the selected authorized area. This overview update is locally implemented; deployment is pending.
- Filtering by municipality, gender, mapping status, missing FFRS, and missing farm location.
- Registry-only filters that do not unexpectedly remove other municipality parcels from the shared map.
- Farmer name, identity, contact, classification, location, and declared farm-area fields.
- FFRS and RSBSA number storage.
- ARB, 4Ps, IP, PWD, Senior Citizen, and OFW classifications.
- Ecosystem and farm-location information.
- Private farmer profile-photo upload, replacement, removal, and authorized streaming.
- JPG, PNG, and WebP photo support up to 3 MB.
- System-generated farmer registry number in the format `PAIS-FRM-######`.
- Farmer assistance-release history.
- Farmer machinery assignments.
- Farmer parcel totals and mapped-area summaries.
- Date range, top assistance item, top variety, and weighted release totals.
- Farmer-level charts and historical record views.
- Safe farmer deletion rules that protect linked assistance and parcel records.
- Automatic cooperative-membership cleanup when deletion is allowed.
- Five-column directory with explicit details/history, ID, profile-edit, and map actions according to role.
- Optional contact, photo, and classification sections in farmer forms.
- Authorized farmer record pages show every retained field from the original municipality Excel source rows, including classifications, addresses, parcel references, commodities, crop areas, farm type, livestock head count, agency, ownership and original owner details. Repeated workbook rows remain separate, and original conflicting RSBSA values do not replace the canonical farmer identity.
- Registry source rows inherit municipality ownership from the linked farmer. The source workbook hash, sheet and row number make the backfill idempotent and traceable without exposing the workbook publicly.
- Delisted workbook rows are retained separately without an active farmer link; duplicate, deceased and inactive source statuses do not reactivate a profile.
- Parcel Map workspace opened separately from directory work while preserving existing map bookmarks; map startup and parcel retrieval begin on opening.

### LGU office settings and public websites

Local follow-up, not deployed: each published LGU website has a branded office sign-in entry with its approved logo, office name and location. Only that municipality's existing head/staff accounts may use it. Credentials and the resulting dashboard remain on the central host with existing permissions, notice, lockouts and session protections. Other office roles and farmers keep their current central sign-in. No extra accounts are created. See [LGU office sign-in](docs/LGU_OFFICE_SIGN_IN.md).

Subdomain hosting was activated October 21, 2026. The existing published Mayantoc page is available at `https://mayantoc-tarlac-8.agritarlac.online/`. The requested `ramos-mao.agritarlac.online` hostname has working DNS/HTTPS and remains unavailable publicly until approved Ramos content is saved and published. Future LGU hostnames still require provider setup before publication. See [the hosting receipt](docs/LGU_SUBDOMAIN_HOSTING_2026_10_21.md).

System Owners, scoped provincial Super Administrators and municipal heads maintain approved office profiles and website content from Settings. Regional Heads, provincial agriculture staff and municipal staff can view and preview within scope; veterinary, GIS evaluator, visitor and farmer-portal identities have no access. Settings includes unconfigured active offices and does not grant operational editing permissions.

Profiles supply office name, logo, public website/contact details, address/location, description and optional printed ID signatory. PNG/JPEG/WebP uploads are validated and privately stored. Stale saves are rejected and administrative changes are audited. Existing printed/downloaded IDs retain their original details.

Public websites add a fixed slug, welcome message, services, announcements, office hours and cover photograph. Active offices with saved profiles can publish; unpublished pages remain staff-preview only. Published pages appear in `/lgus` and `/lgus/{slug}`. The selected tenant domain is `agritarlac.online`, so a configured LGU becomes `https://{slug}.agritarlac.online/` after its Hostinger hostname and HTTPS certificate are verified. Hostinger shared hosting requires each requested subdomain to be created; sign-in and operational records remain on the central host. The existing `demo.agritarlac.online` host is reserved. No farmer or parcel data appears publicly. The feature requires two additive migrations and official office content to be supplied; it creates no accounts, profiles, DNS records or published pages automatically.

## 6. Farmer ID and digital identification

- Print-ready, two-sided farmer registry card.
- Responsive digital-ID preview.
- Front and back card switching.
- Download of the currently displayed card side.
- Farmer profile picture on the ID.
- System-generated farmer ID number.
- RSBSA and FFRS numbers.
- Municipality and barangay information.
- Farm and sector information.
- QR code embedded in the card.
- Enlarged QR view for easier scanning.
- QR code links to the farmer’s public interactive parcel page.
- The card clearly identifies itself as a local agriculture registry card rather than a Philippine national government ID.
- Shared green-field artwork, readable panels, one Poppins eAgriLGU wordmark per side, issuing LGU logo, bounded title, highlighted ID, label icons, classification pills and a white QR panel. The logo replaces A and the e is agriculture green with tighter spacing around the A mark; the Republic emblem/heading is removed.
- Cardholder signature line over the farmer's printed name, signed in ink after printing.
- Optional printed office signatory from LGU settings; blank saved signatory fields omit the office line. Configured fallback entries apply only to offices without profiles. In the deployed version no signature image is stored; the local December 22 follow-up lets an LGU store its signatory's signature for the card back (`docs/LGU_SIGNATORY_SIGNATURE.md`).
- Existing role scope, complete parcel-address rules, QR destination and registry numbers remain intact. The October 20 revision deployed in runtime `fed7289`; earlier signature artwork deployed in runtime `18cf956`.

## 7. GIS farmer and parcel workspace

- Google Maps hybrid and satellite mapping.
- Province and municipality map views.
- Municipality selector that reloads farmer records, parcels, totals, and weather for one municipality.
- Complete farmer finder for the selected municipality.
- Search by farmer name, FFRS number, or farm location.
- Farmer and parcel visibility controls.
- Draw a parcel polygon directly on the map.
- Save, rename, recolor, reshape, and delete parcel boundaries.
- Server-side parcel area calculation in hectares.
- Server-side parcel-centroid calculation.
- Fit-to-municipality, fit-to-parcel, and reset-map controls.
- Parcel hover card showing farmer, FFRS, location, parcel name, and area.
- Clicking a parcel isolates the selected farmer’s parcels.
- In-map reset restores all parcels for the selected municipality.
- Parcel boundaries are displayed without unnecessary centroid pins. The drawing follow-up shows a green first corner, numbered dots and connecting lines as each next point is added. New parcel drawing accepts further clicks after the fourth corner; existing parcel adjustments keep their corner/edge tools. Deployed October 9 in runtime `b2bc46b`.
- Large 3D parcel collections draw in batches using one interactive shape per parcel. The overview uses lighter display outlines, while selection and close inspection restore full detail. Stored boundaries, measured areas, editing, and exports retain their original coordinates.
- Municipality-scoped parcel loading prevents parcels from different municipalities from being mixed.
- **Crops on the map:** select a year and dry/wet season to see saved crop colors, icons and drawings. **All parcels with saved crops** shows whole-parcel crop tints or drawn sections within white outlines; **Filter parcels by saved crop** limits the visible parcels using recorded rice/palay, corn, vegetables, root crops, fruit, legumes, mixed crops, or other crops. A labeled crop-color legend shows the classifications and counts for loaded parcels. A tint identifies the saved crop without asserting planted hectares.
- Staff record and correct a parcel's seasonal crop from the **Seasonal crops** action beside that parcel. Optional notes can identify crops grown together or the source of the observation; saved seasons remain available for review.
- Planted-area drawing: the **Seasonal crops & drawings** action (formerly **Crop areas / season**) lets staff draw separate crop sections inside a parcel, with optional names/varieties. Sections may touch but cannot overlap or extend outside the parcel. The Farmers map opens the editor in an in-page dialog so staff keep the parcel map visible while drawing and saving; the standalone seasonal-crop route remains available as a fallback. Draft corners show numbered dots and connecting lines. Illustrated crop icons appear inside saved sections and automatically on the selected farmer's main map, with a brief reduced-motion-aware selection bounce in the editor. Back to parcel map preserves farmer/year/season. Unmarked land remains unclassified and mapped hectares are approximate. Core drawing deployed in `571a408`; the workspace/icons/guides deployed October 9, 2026 in `b2bc46b`; the modal follow-up is currently local until explicitly deployed.
- Local modal correction, October 12, 2026: the nested editor safely resolves the surrounding form's save status, preventing a null `textContent` error when the crop workspace opens. No schema or record change is involved; deploy the versioned editor script with the existing modal assets.
- Super Admin and System Owner accounts may inspect seasonal crops but cannot change them. Municipality ownership, audit logging, and stale-edit protection apply to crop records.
- Missing crop records are labeled **Not recorded** and have no crop icon; their parcel bases remain white. This does not mean fallow. Seasonal classifications do not establish current planting, planted hectares, or production; assistance and harvest records are not automatically assigned to parcels.
- Switching back to **All parcels with saved crops** removes crop filtering. Whole-parcel crop tints, sections and icons retain their colors; stored parcel boundaries, colors, hectares and exports are unchanged. Loading/error states are distinct from missing crop records.
- Authorized selected-farmer KML and KMZ import.
- Server-side KML and XML bulk parcel import for one municipality.
- Import matching by parcel code, full name, surname and barangay, or a unique surname. Shared-surname matches fail closed for staff review instead of attaching a parcel to the first database row.
- Each completed bulk parcel import records one aggregate audit event with counts; farmer names and parcel coordinates are excluded from the audit metadata.
- Imported KML colors are preserved when available.
- Printable parcel information sheet.
- In the Farmers map, saved Land Plots appear as compact expandable cards. The card header keeps the plot name, date, area and color marker visible; opening it reveals map focus, satellite field check, seasonal crops, edit, download, print and delete actions according to the user's existing permissions.
- High-resolution parcel PNG export.
- Same-origin Google Static Maps proxy for satellite exports.
- Authorized Sentinel-2 parcel monitoring through Copernicus Data Space. The deployed October 19 expansion lets staff select NDVI, NDMI, SAVI or EVI, choose a date range, compare cloud-masked index colours with true-color imagery and review usable-pixel summaries inside a saved parcel. The Farmers map action is labeled **Satellite field check** and opens the analysis in an accessible in-page modal with a three-step flow, plain-language controls, a colour guide and expandable technical details; a full-page fallback remains available. Cloudy/no-data states explain that no reading is not crop damage. Indices are field-check signals rather than diagnoses, soil-moisture percentages, yield estimates, ownership proof or eligibility decisions.

## 8. Official municipality geofencing

### Boundary management

- Google Maps geofence workspace scoped to the signed-in account.
- Municipality search and selection for provincial staff and Super Administrators. Municipal heads and staff open their assigned workspace directly, without the municipality finder or references to other workspaces.
- The sidebar office label uses the assigned workspace's municipality and province rather than a fixed province name.
- Display of active, draft, and archived boundary records.
- Saved boundary colors and subtle municipality labels inside the mapped areas.
- Faster map browsing through reusable shapes, drawing in small batches, and hiding off-screen boundaries. Municipality names appear when zoomed in or when one municipality is selected. Search waits for typing to pause and cancels superseded requests. Stored coordinates, editing precision, and snapshot exports retain full detail.
- **Geofence appearance** includes a color picker and a **Geofence color opacity** slider from 0% (clear fill) to 100% (solid fill). System Owners and authorized provincial Super Administrators use **Save color & opacity** to persist the selected boundary's appearance for both maps, or **Discard changes** to restore it. Other roles can view the saved settings. Preview changes remain unsaved until confirmed with Save; conflicts and failed saves retain the preview with an explanation.
- Both municipality geofences and the Farmers parcel map use that saved color and opacity. Reload an already open Farmers page after saving. Labels stay subtle and hide when the parcel map is zoomed far out. Outlines remain visible at 0% fill. Parcel colors and exported snapshot styling are unchanged.
- Existing boundary shapes retain their saved opacity while being edited; new drawings start at 20%. The separate appearance controls are disabled during shape editing. The saved fill is suppressed during editing and restored on cancel so two fills do not blend. Appearance can be saved for multi-island boundaries without editing their shape.
- Fit-to-boundary and reset controls; municipal users stay on their own boundary and parcels.
- Active official geofences are also displayed beneath parcels in the Farmers 3D map, with a show/hide control and scope-aware camera fitting.
- Boundary creation and modification by the System Owner or the assigned province Super Administrator.
- Draw official municipality polygons directly on the map.
- Import KML, KMZ, GeoJSON, JSON, and XML boundaries.
- Polygon and MultiPolygon support.
- Boundary preview before saving.
- Draft, active, and archived boundary lifecycle.
- Confirmation before replacing an existing active boundary.
- One active official boundary per municipality.
- Boundary area, centroid, vertex count, and bounding-box calculation.
- Invalid coordinate rejection.
- Ring-closing and geometry normalization.
- Self-intersection and invalid-hole detection.
- Precision-aware validation of short survey edges, preserving valid detailed parcel shapes while rejecting actual crossings and rings smaller than one square metre.
- Safe simplification of oversized geometry.
- Configurable maximum geometry size.
- Detection of overlapping active municipality boundaries.
- Shared municipality edges are allowed when they do not create an actual overlap.
- Changing a boundary's name or color preserves its saved shape. Vertex edits retain untouched shared-border coordinates at their original precision, preventing rounding from creating false overlap errors; genuine overlaps remain blocked.
- Save boundary shows a saving indicator, prevents repeated submissions, and keeps failed edits with a persistent explanation beside the save controls. Expired sessions are explained clearly. Name/color-only updates do not require geometry replacement confirmation; changing an active shape still does.
- Optimistic locking and municipality-level mutation locks for concurrent edits.
- Explicit, idempotent reference imports cover all 18 Tarlac workspaces (17 municipalities and Tarlac City), all 24 Bulacan workspaces (20 municipalities and the component cities of Baliwag, Malolos, Meycauayan, and San Jose del Monte; legacy workspace spelling `Baliuag` is preserved), Baguio City, and all thirteen Benguet municipalities.
- Reference files must be imported into each deployment's database before their boundaries appear on maps; deploying the code alone does not activate geofences. The Bulacan importer recognizes the legacy workspace code without renaming or replacing its existing records.
- Region III coverage totals 130 municipality/city references across seven provinces and the separate Angeles City and Olongapo City scopes. Provincial administrators cannot access either independent city through Pampanga or Zambales. The 88 additional references preserve existing Tarlac/Bulacan data; a coarse Bulacan province outline is retained as archived history when replaced by municipality boundaries. No accounts or sample records are created. See `docs/REGION_III_BOUNDARY_SOURCES.md`.
- Region I has explicit planning-reference imports for 125 cities and municipalities: Ilocos Norte (23), Ilocos Sur (34), La Union (20), and Pangasinan (48). Repeated town names are labeled with their province. Imports preserve existing data, stop on conflicts, and create no accounts or sample records. Paoay’s reference includes its lake; boundary area is not farmland area. Dagupan is in the geographic Pangasinan planning group. These approximate boundaries require LGU/NAMRIA verification before official use. See `docs/REGION_I_BOUNDARY_SOURCES.md`.
- Region II has 93 planning-reference geofences: Batanes (6), Cagayan (29), Isabela (36), Nueva Vizcaya (15), Quirino (6), and Santiago City (1). Santiago has its own access scope and is excluded from Isabela administrator access. Repeated names are province-qualified; existing records are preserved. These imports create no accounts or sample farmer records. See `docs/REGION_II_BOUNDARY_SOURCES.md`.
- The new saved-appearance feature starts these 93 Region II references with white fill at 20% opacity. Applied and verified locally and on Hostinger on September 21, 2026 (610013d). The setup preserves boundary shapes, other provinces' colors and all account assignments. See `docs/GEOFENCE_APPEARANCE_2026_09_21.md`.

- Mountain Province has ten municipality planning-reference geofences: Barlig, Bauko, Besao, Bontoc, Natonin, Paracelis, Sabangan, Sadanga, Sagada and Tadian. Authorized users select Mountain Province in Municipality geofences; Bontoc appears as Bontoc (Mountain Province). Existing records and province permissions are preserved. Deployed September 20, 2026; these approximate outlines require LGU/NAMRIA validation before official use. See `docs/MOUNTAIN_PROVINCE_BOUNDARY_SOURCES.md`.

- Negros Island Region has 63 municipality/city planning-reference geofences: Negros Occidental (31), Negros Oriental (25), Siquijor (6), and Bacolod City (1). Bacolod has its own access scope and is excluded from Negros Occidental administrator access. The local setup preserves the existing geofences and farm records, updates source identifiers and separates Bacolod supervision. These are approximate planning references requiring LGU/NAMRIA verification before official use. No accounts are created. Deployed September 20, 2026; see `docs/NEGROS_ISLAND_BOUNDARY_SOURCES.md`.
- Ramos, Tarlac has nine barangay planning-reference outlines. Select Ramos in Municipality geofences, choose a barangay to highlight it and press Focus to zoom. Includes a visibility toggle, labels, PSGC codes and source/accuracy notes. These simplified references require local validation; they do not assign farmers/parcels, change official boundaries, determine eligibility or appear in municipality snapshots. Access follows existing municipality/province permissions. Deployed September 20, 2026; see `docs/RAMOS_BARANGAY_BOUNDARIES.md`.
- Baguio City has 129 barangay planning-reference outlines in the same Barangay boundaries panel, with alphabetical selection, highlight, Focus, labels, PSGC codes and a visibility toggle. Access follows Baguio's separate city scope; Benguet access alone does not include it. Existing records and the city geofence are preserved. These approximate outlines require local validation. Deployed to Hostinger September 21, 2026 in `a751355`; see `docs/BAGUIO_BARANGAY_BOUNDARIES.md`.
- A separate boundary-only Tarlac import adds Bamban, Capas, Gerona, La Paz, Mayantoc, Moncada, Pura, San Clemente, San Jose, San Manuel, Santa Ignacia, and Victoria. It preserves the six existing references and archived boundary history, creates no sample operational records, and stops the entire import if any boundary or workspace conflicts. The pinned municipality identities and areas are checked against PSA/GeoRiskPH references. These approximate planning boundaries require LGU/NAMRIA verification before official use; normal municipality isolation and parcel geofence validation apply once active.
- The province-level Bulacan import is stored as a clearly labeled ADM2 planning/reference boundary and does not create farmers or operational records.
- A separate Bulacan municipality import adds all 20 municipalities and the 4 component cities (including Baliwag, stored with the legacy `Baliuag` spelling) as ADM3 planning references. It creates missing workspaces or reuses existing active ones and creates no users or sample operational records. Two workspaces deliberately differ from the source wording: the municipality is named Bulakan, because the source spelling is identical to the Bulacan province workspace, and the three cities follow the existing "Tarlac City" wording.
- Because a province boundary contains every municipality inside it, the two cannot both stay active. The municipality import archives the active Bulacan province reference as superseded, records that in the audit trail with its reason, and leaves the province workspace and its archived history otherwise untouched; re-running the province import restores the province-level view. Any other conflicting boundary stops the entire import and the archival is rolled back with it.
- The Baguio import uses a pinned city-level boundary from geoBoundaries, checked against PSA identity and area references. It creates or reuses the Baguio workspace without creating sample records, preserves an existing different active boundary, and applies the normal parcel validation once active. The boundary is an approximate planning reference requiring LGU/NAMRIA verification before official use.
- La Trinidad, Atok, and Tublay have a separate import using verified municipality features from the same pinned dataset. It creates or reuses their Benguet workspaces and activates all three references together, preserving existing different active boundaries and creating no sample records. Any conflict stops the entire import. These planning references retain normal municipality isolation and require LGU/NAMRIA verification before official use.
- A second Benguet boundary-only import adds Bakun, Bokod, Buguias, Itogon, Kabayan, Kapangan, Kibungan, Mankayan, Sablan, and Tuba. It creates missing municipality workspaces or reuses existing active ones, preserves existing boundaries and archived history, and creates no users or sample operational records. All ten references are applied together; an identity or boundary conflict stops the entire import. They use the existing geofence visibility and opacity controls, municipality isolation, and parcel validation. These are approximate planning references requiring LGU/NAMRIA verification before official use.

- Remaining CAR coverage adds 53 municipality/city planning-reference geofences: Abra (27), Apayao (7), Ifugao (11), and Kalinga (8, including Tabuk City). Together with Benguet, separate Baguio City and Mountain Province, this covers 77 CAR municipalities/cities. Repeated town names include their province, and Tabuk remains under Kalinga supervision. Existing records and account permissions are preserved; imports do not create accounts or assign Regional Heads. See `docs/REMAINING_CAR_BOUNDARY_SOURCES.md` for sources and deployment instructions and `docs/REMAINING_CAR_LOCAL_SETUP_2026_09_21.md` for local installation status. These approximate outlines require LGU/NAMRIA validation before official use.

### Parcel geofence validation

- Every existing parcel is classified as inside, near boundary, crossing, outside, invalid, or unconfigured.
- Review list for parcels that require field verification.
- Newly created and edited parcels are checked against the farmer’s official municipality boundary.
- Parcels completely outside the assigned municipality are blocked.
- Invalid parcel geometry is blocked.
- Parcels crossing a boundary can be saved with a visible warning.
- Parcels near a boundary receive a review warning.
- Browser KML/KMZ imports and server bulk imports use the same municipality-boundary validation.
- Outside or invalid bulk-import parcels are skipped and included in the import result summary.

### Municipality land snapshot

- Download button for the currently selected municipality.
- Available only when the municipality has an active official boundary.
- Includes all municipality-owned plotted parcels, including parcels outside the active municipality geofence.
- Produces a high-resolution square PNG framed around the official boundary and every municipal parcel.
- Satellite imagery is visible only inside the official municipality boundary.
- Areas outside the official boundary are rendered white.
- Municipality-owned parcels fully outside the boundary remain visible as white shapes with red warning outlines.
- Parcels crossing the boundary show imagery and fill only for the portion inside the municipality, with an orange warning outline that remains visible over white areas.
- Inside and near-boundary parcels use separate visual styles.
- Omits titles, timestamps, statistics, legends, exception lists, footers, and other report text so the downloaded image contains only the geofence and in-boundary parcel map.
- Preserves the Google logo and attribution area.
- Uses a same-origin, authenticated, and throttled Google Static Maps request.
- Explains satellite download failures for Google access/configuration, quota, connectivity, and busy exports; failed images are not cached, and diagnostic logs exclude provider bodies and secret-bearing URLs.
- Uses a versioned map frame to prevent stale satellite imagery from becoming misaligned after boundary changes.
- Records a successful completed snapshot download in the audit trail without storing the full geometry.

## 9. Public QR land verification

- Public read-only land page opened from a farmer ID QR code.
- Random 40-character public token instead of a sequential farmer ID.
- Google Maps hybrid satellite view.
- Interactive pan, zoom, and map-type controls.
- Read-only parcel selection.
- Parcel area and declared farm-area display.
- Farmer registry ID, farmer name, and general farm location.
- Multiple parcel support.
- Mobile-friendly layout.
- Rate limiting of public requests.
- Search-engine indexing disabled.
- Browser and intermediary caching disabled.
- Contact numbers, birth dates, account details, assistance records, and other sensitive information are excluded.

## 10. Agriculture and fisheries assistance

The historical database name remains `rice_seed_distributions`, but the module supports both agriculture and fisheries assistance.

### Record management

- Create, view, edit, delete, search, filter, paginate, import, and export assistance releases.
- Link every release to a registered farmer.
- Copy a farmer identity and location snapshot into each historical release record.
- Municipality ownership and authorization checks.
- Municipal users automatically receive their assigned municipality.
- Provincial users select the municipality for new records and imports.

### Supported agriculture assistance

- Rice seed.
- Corn seed.
- Vegetable seed.
- Fertilizer or abono.
- Soil amendment.
- Other seeds and agricultural inputs.
- Custom assistance item, variety, specification, and notes.

### Supported fisheries assistance

- Tilapia fingerlings.
- Hito or catfish fingerlings.
- Bangus fingerlings.
- Carp fingerlings.
- Other fish species.
- Fish feed.
- Fishing gear.
- Aquaculture inputs.
- Other fisheries assistance.

### Quantities and reporting

- Kilograms, sacks, packs, grams, liters, milliliters, bottles, pieces, sets, rolls, boxes, and bundles.
- Fingerling releases require the piece unit.
- Kilogram reports exclude pieces, sacks, bottles, liters, and other incompatible units.
- Separate agriculture and fisheries reporting.
- Fisheries release totals and fingerling counts.
- NRP claimed area, claimed seed, lot series, crop establishment, sowing label, harvested area, production bags, planted variety, and seed class.
- Text, municipality, sector, category, identity, gender, eligibility, numeric-range, and date-range filters.
- Monthly release charts.
- Item, category, location, gender, age, eligibility, crop-establishment, yield-variety, seed-class, and municipality-area charts.
- Chunked filtered CSV export with spreadsheet-formula protection.
- NRP Excel import with municipality-scoped FFRS and RSBSA matching.
- Import validation: oversized text identifies the Excel row and column to correct, without shortening values or showing confidential cell contents. Lot Series supports longer references up to 10,000 characters after the targeted TEXT-column migration; seed varieties and sowing labels allow 120 characters each. Rejected imports save no rows or updates; unreadable Excel files receive recovery guidance. The longer-reference fix deployed on October 4 in runtime `77a1e41` with its targeted migration. See `docs/RICE_SEED_IMPORT_VALIDATION.md`.
- Certified, Registered, and Not Specified seed classes, with imported legacy values kept editable.

### Assistance coverage map

- Open **Agriculture & Fisheries → Assistance coverage map** to compare recorded
  releases by municipality in an authorized province or independent-city scope.
- Filter by municipality, assistance type, exact program/sheet reference, planting
  year, and dry/wet season. Program and planting period currently come from rice
  distribution sheets; legacy and other releases remain available under All
  seasons / All years or Not recorded. Seasons are never guessed from dates.
- View release counts, distinct linked farmer records, and quantities separated
  by unit. Incomplete period, farmer-link, and quantity data are disclosed.
- Open the map on demand. Municipality colors represent recorded release counts;
  gray means no matching releases, not proof that the area received no assistance.
  Areas without a usable active boundary remain in the table.
- Individual farm parcels are not colored because releases have no explicit
  parcel link. The report does not calculate hectares or eligibility coverage.
- The table works without the map or JavaScript. Scope and role restrictions apply
  to both the report and the boundary endpoint; no records are changed.

### Rice Seed Distribution Sheet

- Group existing assistance releases into a printable distribution sheet for one programme reference and planting season.
- Create, edit, search, and delete municipality-owned sheets; a sheet holding releases must be emptied before it can be deleted.
- Record the planting season and year, an optional harvest season and year, an optional default seed-bag weight, and sheet notes.
- Attach a release to a sheet in the same municipality only; releases recorded before sheets existed stay fully editable without one.
- Record the declared rice area separately from the total farm area, and the seed-bag weight separately from the harvest bag weight.
- Record the number of seed bags; the released kilograms are computed from bags multiplied by bag weight and kept in the single existing total.
- Record the harvest season and year explicitly; they are never guessed from the planting season or the current date.
- Record data-privacy consent as yes, no, or not recorded, with not recorded as the default for anything never asked.
- Record Kalinga Package kits received and the name of a representative who collected on the farmer's behalf.
- View the sheet on screen and download the same sheet as a wide grouped Excel workbook.
- Grouped season headings built from the stored season and year, headers repeated on every printed page, a totals row, and a blank signature column for the recipient.
- Spreadsheet-formula protection on every exported cell.
- Sheet downloads and sheet changes appear in the audit trail.
- Municipal staff work only in their own municipality, provincial staff choose a municipality in their province, and System Owner and Super Administrator access stays read-only.
- Very large sheets are directed to the streaming CSV export instead of a single oversized workbook.

## 11. Animal Health services

The historical route and table names retain “anti-rabies” for compatibility, but the module supports general animal-health services.

### Supported services

- Vaccination.
- Deworming.
- Vitamins and supplementation.
- Treatment.

### Supported animals

- Dogs and cats.
- Cattle and carabao.
- Goats and sheep.
- Swine.
- Chickens, ducks, and turkeys.
- Horses and rabbits.
- Other farm animals.

### Animal-health records and reports

- Multi-animal entry: enter an owner once and add up to 20 animals or groups, such as 2 dogs and 1 cow. Each row has its own service and medicine; all rows save together or none save. Previously served animals can be added with their recorded counts. Reports count the animals served across the separate records; this is not an animal inventory. Saved services remain individually editable. Deployed on October 8, 2026 in runtime `571a408`.
- Create, view, edit, delete, search, filter, and paginate service records.
- Owner or raiser information.
- Barangay and optional birthday.
- Animal species, breed, name, and color.
- Number of animals served.
- Product, medicine, vaccine, vitamin, or treatment used.
- Dosage and administration route.
- Diagnosis or reason for service.
- Service notes and administering staff.
- Service date and next follow-up date.
- Existing-owner lookup within the selected municipality.
- Previous animal or group suggestions for an owner.
- Filters by municipality, service type, species, owner, animal, product, diagnosis, barangay, and year.
- Total service, animal, owner, and animal-profile reporting.
- Service mix, species coverage, monthly activity, barangay, breed, and owner-age charts.
- Legacy anti-rabies records default safely to vaccination, Anti-rabies vaccine, and one animal when generalized fields are missing.
- Province-wide Animal Health workflow for Provincial Veterinary Office accounts.

## 12. Farmers’ cooperatives

- Create, view, edit, delete, search, filter, sort, and paginate cooperatives.
- Cooperative name, chairperson, contact number, address, and description.
- Municipality-owned cooperative records.
- Assign and synchronize cooperative members.
- Only farmers from the cooperative’s municipality can be assigned.
- Cooperative membership-change auditing.
- Prevent municipality transfer while a cooperative still has assigned members.
- Cooperative, member, populated-group, empty-group, and machinery totals.
- Formatted Excel export of assigned farmers.
- Standardized Laravel route-model binding for reliable edit, update, and delete actions.

## 13. Agricultural machinery inventory

- Municipality-specific machinery dashboard.
- Create, view, edit, delete, search, filter, sort, paginate, and export assets.
- Search-first inventory controls with quick views for available, in-use, attention, repair, and unassigned assets.
- Collapsible advanced filters and clear active-filter summaries.
- Responsive asset cards for phone and tablet workflows.
- Assign equipment to either a farmer or a cooperative.
- Holder must belong to the same municipality as the machinery.
- Municipality-unique asset codes.
- Machinery type and category.
- Brand, model, and serial number.
- Acquisition year, date, source, and cost.
- Equipment condition and availability.
- Current location.
- Service-hour tracking.
- Last- and next-maintenance dates.
- Maintenance and operational notes.
- Registered, available, and in-use asset totals.
- Farmer and cooperative holder statistics.
- Total acquisition value.
- Machinery-category and condition charts.
- Maintenance-attention queue.
- Automatic attention indicator for maintenance, repair, unserviceable status, and maintenance due within 30 days.
- Municipality-scoped farmer and cooperative holder lookup.
- Guided create/edit workflow with optional acquisition and notes sections, a live record summary, assignment feedback, and maintenance-date warnings.
- Chunked and formula-safe CSV export.

## 14. Backup Folder

The Backup Folder is a protected document repository. It is not an automatic database-backup scheduler.

- Upload one or multiple files.
- Maximum file size of 50 MB per file.
- Web-page, image-markup, and program files such as .html, .svg, .js, .php, and .exe are refused, because they can run inside the browser instead of being read as documents.
- Folder names accept letters, numbers, spaces, dashes, underscores, and / only.
- Private local storage.
- Municipality ownership for every file.
- Uploader, folder, notes, MIME type, file size, and SHA-256 hash tracking.
- Filename, folder, note, and hash search.
- Contains, starts-with, ends-with, and exact search modes.
- Municipality, folder, uploader, extension, date, and file-size filters.
- Sorting and filtered storage totals.
- Authorized preview, inline viewing, download, editing, and deletion.
- PDF, image, text, spreadsheet, and supported document preview.
- Any other stored file, including one saved before the upload rules above, downloads instead of opening in the page, so a saved file can never run as part of the system.
- Text-like file editing.
- In-browser `.xlsx` editing.
- File size and SHA-256 recalculation after an edit.
- Physical stored-file removal when its database record is deleted.
- Municipal users only access their assigned municipality’s files.
- Provincial agriculture staff can work across municipalities.
- System Owners, Super Administrators, and Provincial Veterinary Office accounts are denied access.

## 15. User management

- Account listing, search, filtering, and pagination.
- Create and edit accounts.
- Activate and deactivate accounts.
- Assign and change supported roles.
- Assign municipalities to municipal roles; their province follows their municipality.
- Assign an active province to Super Admin, Provincial Staff, and Provincial Veterinary Office accounts.
- Clear municipality assignment for provincial roles.
- Reset passwords securely.
- Require password confirmation, at least twelve characters and a breached-password check in normal account forms.
- Prevent more than one active Municipal Head for the same municipality.
- Prevent self-deletion.
- System Owners can manage provincial Super Admin accounts. Super Admins cannot manage other Super Admins or the System Owner.
- Protect every System Owner account and prevent users from changing their own role, province, municipality, or active status.
- Municipal Heads can manage only Municipal Staff from the same municipality.
- Super Administrators can manage only provincial staff, veterinary staff, municipal heads, and municipal staff in their assigned province.
- Only the System Owner can choose a different province for a provincial account.
- Inactive Super Admin accounts prepared during setup require a new password before activation.
- Create province-wide Animal Health-only Provincial Veterinary Office accounts.

## 16. Audit trail

- System Owner audit dashboard across all provinces, and Super Administrator audit dashboard limited to the assigned province.
- Province ownership is saved with each audit event and does not follow later account reassignment. Global, unknown-scope, and cross-province reassignment events are visible only to the System Owner.
- Activity totals for today and the previous seven days.
- Security, failed-login, blocked-login, lockout, repeated-failure, timeout, and deletion alerts.
- When one device produces a long run of unsuccessful sign-ins, the trail keeps the first 20 entries and then records a single entry saying the rest of the 15-minute window was suppressed, so a flood of generated entries cannot hide genuine activity. Successful sign-ins are always recorded.
- Search and filtering by event, module, municipality, actor, and local date range.
- Before-and-after values for supported changes.
- Request method, URL, IP address, browser information, actor, role, and municipality context.
- Audit records for farmers, parcels, assistance releases, Animal Health, cooperatives, machinery, backups, users, and municipalities.
- Authentication and session-timeout events.
- Export events.
- Cooperative membership changes.
- Municipality boundary creation, import, update, activation, archival, and replacement.
- Completed municipality snapshot downloads.
- Filtered CSV export using a stable maximum audit ID.
- UTC timestamp storage with Philippine-time display.
- Automatic removal of passwords, tokens, secrets, profile-photo paths, and other protected values from audit data.
- Audit failures do not interrupt the user’s main operation.

## 17. Weather and agricultural advisories

- Weather panel embedded directly in the farmer Parcel Map.
- Municipality-specific forecast selection.
- Municipal users are locked to their assigned municipality.
- Provincial and Super Administrator users can select an active municipality in their assigned province; the System Owner can select across provinces.
- The panel follows the municipality of the currently selected farmer.
- Current temperature and apparent temperature.
- Humidity and wind conditions.
- Seven-day rainfall total.
- Peak rain probability and wind-gust indicators.
- Three-day outlook.
- Rule-based farming guidance for heavy rainfall, rain probability, strong wind, heat, and irrigation review.
- Cached Open-Meteo forecasts.
- Last-known forecast fallback during provider outages.
- Manual refresh with anti-request-stampede locking.
- Direct PAGASA weather, tropical cyclone, flood, and agricultural weather links.
- Clear distinction between system guidance and official PAGASA or disaster-risk warnings.

## 18. Import, export, and reporting capabilities

| Module | Import | Export or download |
| --- | --- | --- |
| Farmers | Excel parcel-listing and outside-LGU sheets | Farmer ID, profile data, and registry views |
| Farm parcels | KML, KMZ, XML, and selected-farmer imports | Parcel sheet and high-resolution PNG |
| Municipality geofences | KML, KMZ, GeoJSON, JSON, and XML | Municipality land snapshot PNG |
| Agriculture and fisheries assistance | NRP Excel workbook | Filtered CSV |
| Harvest records | Excel template and validated all-or-nothing harvest import (local, not deployed) | Filtered CSV |
| Dashboard | — | Municipality comparison CSV (local, not deployed) |
| Reports | Automatic monthly archive and on-request period reports (local, not deployed) | Printable report and CSV |
| Cooperatives | Member assignment workflow | Formatted member Excel workbook |
| Machinery | Holder selection and record entry | Filtered CSV |
| Backup Folder | Multiple protected file upload | Authorized original-file download |
| Audit trail | Automatic system events | Filtered CSV |

## 19. Data-quality and duplicate-control features

- Municipality-scoped farmer and record matching.
- FFRS and RSBSA matching during imports.
- Repeated parcel rows are aggregated into one farmer when matching rules identify the same person.
- Related records must belong to the same municipality.
- Farmer deletion is blocked when protected dependencies exist.
- Cooperative municipality changes are blocked while members are assigned.
- Machinery asset codes are unique within each municipality.
- One active Municipal Head per municipality.
- One active municipality geofence per municipality.
- Dashboard warnings for missing FFRS numbers, locations, municipality assignments, and parcel mapping.
- Geofence review for misplaced, crossing, near-boundary, and invalid parcels.

## 20. Concurrent-user and performance features

- Parcel hover cards reuse their measured size and move once per animation frame, without background blur or unnecessary geometry scans for stored areas.
- Geofence overview uses one polygon per component; extra contrast outlines return when zoomed in or a municipality is selected. Original boundaries remain exact.

- Per-account request synchronization for state-changing operations.
- Shared record locks when two staff members try to change the same record.
- Municipality-level locks for boundary and parcel mutations.
- Optimistic record-version tokens on normal edit forms.
- Stale-edit rejection instead of silently overwriting newer changes.
- Database row locking inside retried transactions.
- Duplicate form-submission protection in the browser.
- Atomic multi-record transactions where required.
- Chunked large CSV exports.
- Stable export boundaries so new records do not unexpectedly enter an export already in progress.
- CSV formula-injection protection.
- Lazy municipality parcel loading on maps.
- Cached weather, active-boundary, map-frame, and Static Maps data.
- Atomic cache locks that prevent simultaneous requests from overloading external providers.
- Pagination for large lists.
- Server-side municipality filtering before search, charts, totals, lookups, and exports.

## 21. External services and integrations

- OpenAI through Laravel AI SDK for canonical software help in the single Office Assistant conversation. Scoped operational summaries/search/follow-ups run locally; no raw question, record or mixed thread goes to OpenAI. Chat has in-message choices/links/loading/retry and New chat, with no mode/year forms. Context is encrypted and ephemeral. Reports preserve unit/year/missing-data distinctions. Response storage is off; this is not a universal provider zero-retention claim.
- Google Maps JavaScript API for authenticated maps and the public QR map.
- Google Map ID support.
- Google Maps Static API for satellite PNG exports.
- Open-Meteo for municipality-level weather forecasts.
- PAGASA links for official Philippine weather and agricultural bulletins.
- Nominatim and OpenStreetMap for authenticated geocoding.
- PhpSpreadsheet for Excel imports and exports.
- Endroid QR Code for farmer land-verification QR codes.
- Chart.js for dashboard and module charts.
- DataTables, Tom Select, Handsontable, SheetJS, CodeMirror, JSZip, and document-preview libraries in applicable interfaces.

## 22. Privacy and security principles

- Municipality data separation is enforced by `municipality_id` rather than display text.
- Interface visibility is never treated as the only security control.
- Laravel policies protect record-level actions.
- CSRF protection is used for state-changing browser requests.
- Public QR pages expose only limited, reviewed farmer and land information.
- Farmer profile photos and Backup Folder files use private storage.
- API and public-map requests are rate-limited.
- Server-side API proxies keep private service keys out of downloadable content and browser scripts when appropriate.
- Spreadsheet exports are protected against formula injection.
- Audit records exclude passwords, tokens, secrets, and protected paths.
- Random farmer public tokens prevent predictable public land URLs.

## 23. Important operational requirements

- The municipality-boundary migration must be applied before using geofencing.
- General agriculture/fisheries input fields must be migrated before using `input_category` and `quantity_unit` reports.
- The machinery migration must be applied before using Machinery Inventory.
- The Animal Health extension migration must be applied before using generalized services and animal counts.
- A Google Maps JavaScript key and Map ID are required for interactive authenticated maps.
- A Google Maps Static API key is required for satellite PNG and municipality snapshot exports.
- `APP_URL` must match the deployed HTTPS domain.
- The application timezone should remain UTC for storage, while `APP_DISPLAY_TIMEZONE` controls local display.
- A shared atomic cache such as Redis is recommended before running the application on multiple servers.
- A single Hostinger server can use the shared file cache as long as all PHP workers use the same filesystem.

## 24. Current scope clarifications

- The Backup Folder stores protected files but does not automatically schedule database backups.
- Weather guidance is advisory and is not an official PAGASA warning.
- The farmer registry card is not a replacement for a national government ID.
- The public parcel map is for verification and does not expose confidential farmer records.
- Office accounts have no public self-registration, email verification, forgotten-password, or user-facing password-reset workflow. Farmer portal recovery is assisted by authorized agriculture staff after identity verification.
- Local October 24 work makes a new empty installation reproducible from repository migrations, with no SQL dump or automatic accounts/data. A guarded interactive command creates the first System Owner; existing deployments retain explicit backup and migration-review requirements. See [fresh installation](docs/FRESH_INSTALLATION.md). Not deployed.

---

**Document status:** Updated October 24, 2026. Dated local changes are not deployed unless their release note explicitly says so. See [acceptance evidence](docs/ACCEPTANCE_2026_10_24.md) for completed engineering checks and outstanding human acceptance. Update this catalog whenever a role, module, workflow, integration, or security rule changes.

### Assistance form usability

The assistance entry/edit form provides a searchable beneficiary selector with names, FFRS and RSBSA identifiers, a scoped beneficiary count, municipality-first guidance, and no-match messages. Dropdowns open above surrounding form sections. Larger controls, clearer profile/summary text, and stacked mobile fields improve entry.

### Local Baguio and Benguet account setup

The local setup now matches the four Hostinger Baguio/Benguet accounts and their roles. Baguio City is separately supervised; the Benguet Super Admin cannot access its records. The Benguet office Head Agriculturist is limited to the legacy Benguet office workspace, and the La Trinidad staff account is limited to La Trinidad.

## Farmer portal — September 24, 2026

Local follow-up, pending deployment: **My Profile** has a clearer farmer card with a prominent name and **AgriLGU farmer ID** (`AGRI-F-######`), grouped personal/registry and farm details, office correction guidance and a **View my farm and parcels** button. The layout stacks on phones and preserves all existing information. RSBSA and FFRS remain separate from the AgriLGU sign-in ID.

The 12 existing synthetic Region I farmers in Bacarra, Narvacan and Bacnotan now also have unique random demonstration RSBSA aliases in the form `01-00-00-000-######`. These dummy values resolve to their existing activated accounts and do not represent official RSBSA registrations. Existing passwords and real farmer records were preserved. See `docs/REGION_I_SAMPLE_DATA.md` for the September 24 data-operation receipt and verification.

Farmers can sign in separately from office users to see their own profile, farm parcels, recorded crops by year and wet/dry season, assistance history and harvest history. The overview shows bounded parcel, area, assistance and harvest figures plus recent records. Each account belongs to one verified farmer record. Other farmers and office modules remain inaccessible.

Authorized agriculture staff issue access through **Farmer profile/history → Farmer portal access**, after verifying identity. A single-use code expires in 24 hours; the farmer chooses their own password. A stable AgriLGU login ID always works; a recorded RSBSA number is accepted for sign-in only when unique. Birthdays cannot be used to activate or recover accounts. This does not connect to a central RSBSA login service. The September 24 release shares the office and farmer login layout, with a clear switch between both. Activation prompts are removed from the login screen while staff-assisted activation remains available at its separate route.

Staff can reissue access for recovery or disable it. Both revoke old access. There is no automatic portal account creation, SMS delivery, public registration, farmer editing, assistance application, correction-request queue or digital-ID download in this first version. Contact the agriculture office for corrections. Every saved farmer has an AgriLGU ID; issuing portal access enables activation with that same ID. The primary-ID display/search update was installed on Hostinger in `bd75ced`; see [AgriLGU farmer IDs](docs/AGRIGOV_FARMER_IDS.md).

The read-only satellite map opens with all owned parcel boundaries fitted into one map. A farmer can choose a parcel to see its area and selected-year crop records, while the existing individual parcel map links remain available and the records disclosure supports map failures. Collection requests use owned, municipality-scoped cursor pages with bounded geometry and clear office-review messages for invalid records. The portal has mobile layouts, pagination, missing-record messages, sign-out and inactivity expiration. Installation requires one additive account-table migration. See `docs/FARMER_PORTAL.md` for activation and deployment details. The overview cards, richer seed-release details, bounded `/farmer-portal/harvests` history and map-first My Farm enhancement were deployed on Hostinger through GitHub in runtime `c07e78f` on September 24. Existing records and accounts were preserved. An approved real-farmer pilot remains pending; see `docs/FARMER_PORTAL_DEPLOYMENT_2026_09_20.md`.

### Map label visibility

Farmers and Municipality geofences offer a Map labels: On/Off button to hide Google's place and road labels and show satellite imagery. Parcels, geofences and AgriLGU municipality names remain visible. Labels start on when reopening the page. Deployed to Hostinger September 21, 2026 in `a751355`; see docs/MAP_LABEL_VISIBILITY.md.

Farmer cards show distinct imported parcel addresses separated by a slash. Farm location never falls back to a residence address; missing parcel addresses are labeled as not recorded. The back supports wrapped addresses in the preview and digital/PNG card, with a full address list above the preview and on the printed sheet. Oversized card text refers to that list; oversized digital/PNG backs show guidance instead of silently omitting addresses. See `docs/FARMER_CARD_PARCEL_ADDRESSES.md` for verification and deployment status.

CALABARZON reference coverage was deployed to Hostinger through GitHub commit `496b706` on September 22: 142 municipality/city geofences across Batangas, Cavite, Laguna, Quezon, Rizal and the separate Lucena City scope. Run the explicit transaction-backed `CalabarzonBoundarySeeder` only after a verified backup; it preserves existing workspaces, styles and operational data and stops on conflicts. The explicit `region-access:configure --owner=<id> --region=region4a` command links the five provinces and separate Lucena City scope without changing other regions or issuing accounts. Source attribution, water-inclusive Cavinti and Noveleta area conventions, validation and verified deployment are documented in [docs/CALABARZON_BOUNDARY_SOURCES.md](docs/CALABARZON_BOUNDARY_SOURCES.md).

Three inactive CALABARZON provincial Super Admin accounts were prepared for Cavite, Batangas and Laguna using the official office addresses `agriculture.cavite@yahoo.com`, `agri@batangas.gov.ph` and `faesopaglaguna@gmail.com`. Each requires a password and activation by an authorized owner; no invitation email was sent.
