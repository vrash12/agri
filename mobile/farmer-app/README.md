# AgriLGU Farmer — Expo app

Expo SDK 58, React Native, TypeScript and Expo Router. One app runs on Android, iOS and Expo web. After farmer sign-in it opens **My dashboard**. The bottom navigation has **Home**, **My farm**, a raised **Services** button, **Records** and **Profile**. Services opens working shortcuts to farm parcels, assistance, harvests and the profile. It shares the existing Laravel backend and farmer account scope.

## Start

Use Node 24 LTS and npm. From this directory:

```sh
npm ci
npm start
```

Scan the QR code with an Expo Go version supporting SDK 58, or use `npm run web` for the browser preview. Choose **Preview sample dashboard**. Expo web uses the same React Native screens, with a centered app-width layout on wide screens. All sample records are fictional; no account/database/server or paid build is needed.

## Connect a farmer account

1. Deploy the companion Laravel API through the normal release process; production has **not** been changed by this setup.
2. Verify the existing farmer portal tables and `personal_access_tokens.expires_at` column. No new migration is required; do not reseed existing databases.
3. Set backend `FARMER_MOBILE_ENABLED=true` in its private environment and rebuild its configuration cache. Default is false.
4. Copy `.env.example` to `.env.local`, set `EXPO_PUBLIC_API_URL=https://agri-lgu.online/api/farmer-mobile`, and restart Metro.
5. Use an existing activated farmer portal account. Staff credentials are unsupported. Activation/reset remains with the existing office/web workflow.

Public Expo configuration is bundled into the app. Never put passwords or provider API keys in it. Shipped builds require HTTPS. Development only permits HTTP for loopback/private LAN hosts. For phone testing use your computer's LAN address; an Android emulator may use `10.0.2.2`. Test against synthetic records.

## Scope and privacy

Dashboard figures cover your own saved parcels, assistance and harvest records. Parcel crops use the current year. Pages contain up to 15 records. Quantities retain their original units and unknown values remain unknown. Profile/registry reference is not an issued ID or national government ID.

The first version is read-only. Native maps, editing, uploads, AI chat, notifications, offline records and account activation are not implemented here. Existing web features are unchanged.

The interface includes original illustrative farm/harvest images, the existing AgriLGU wordmark, Inter typography, colored summary tiles, an area-coverage bar, expandable crop details, native pull-to-refresh, button press feedback and tab/card fades. Animations respect the system reduced-motion setting and stop on unmount; no continuous decorative animation runs. See [artwork and exact prompts](assets/ARTWORK.md). Illustrations are not evidence of the signed-in farmer's actual fields.

Native SecureStore keeps only the bearer token. Web sessions stay in memory. No password or private record is persisted by the app. Logout clears private screens, invalidates pending requests and attempts server revocation. Sessions expire after eight hours at most or the backend idle limit (15 minutes by default). Staff reset/deactivation, moved farmer records and inactive offices revoke access on subsequent requests.

## Verify

```sh
npm run typecheck
npm run lint
npm test
npx expo install --check
npx expo-doctor
npx expo export --platform all
```

Lint uses ESLint directly with Expo's flat configuration: SDK 58's `expo lint` wrapper failed to recognize installed ESLint 9 on this Windows environment. Browser navigation, keyboard crop disclosure, selected/expanded labels, record filters and preview exit/re-entry were checked, including a measured 320px layout. Native export produces JavaScript/assets, not an installed application. Physical Android/iOS, SecureStore, background privacy and TalkBack/VoiceOver acceptance remain required. No EAS build, signed binary, store submission or paid service has been started.

See [API and release notes](../../docs/FARMER_MOBILE_APP.md).
