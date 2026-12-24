{{-- resources/views/auth/login.blade.php --}}
@php
  $farmerSignIn = $farmerSignIn ?? false;
  $lguSignIn = !$farmerSignIn && isset($lguWebsite);
  $officeSignInUrl = $lguSignIn
    ? \App\Modules\LocalGovernment\Application\LguWebsiteAddress::centralUrl('lgu.login', ['slug' => $lguWebsite->slug])
    : route('login');
  $loginAction = $lguSignIn
    ? \App\Modules\LocalGovernment\Application\LguWebsiteAddress::centralUrl('lgu.login.attempt', ['slug' => $lguWebsite->slug])
    : route($farmerSignIn ? 'farmer-portal.login.attempt' : 'login.attempt');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
  >
  <meta
    name="csrf-token"
    content="{{ csrf_token() }}"
  >

  <title>{{ $lguSignIn ? $lguWebsite->municipality->name.' office sign in' : ($farmerSignIn ? 'Farmer sign in' : 'Office sign in') }} | AgriLGU</title>
  <meta name="robots" content="noindex, nofollow">

  @include('partials.design-tokens')
  <style>
    :root {
      --bg-green: #f6fff4;
      --bg-yellow: #fffbe6;
      --card: #ffffff;
      --text: #0f172a;
      --muted: #64748b;
      --border: #e5e7eb;

      --green: #166534;
      --green-dark: #14532d;
      --green-bright: #22c55e;
      --green-soft: #dcfce7;

      --yellow: #facc15;
      --yellow-dark: #eab308;
      --yellow-soft: #fde68a;

      --danger-bg: #fef2f2;
      --danger-text: #991b1b;
      --danger-border: #fecaca;

      --focus: rgba(34, 197, 94, 0.20);
      --shadow: 0 24px 60px rgba(15, 23, 42, 0.14);
      --shadow-soft: 0 12px 30px rgba(15, 23, 42, 0.08);
      --radius: 24px;
    }

    * {
      box-sizing: border-box;
    }

    html {
      min-height: 100%;
    }

    body {
      min-height: 100vh;
      margin: 0;
      color: var(--text);
      background:
        radial-gradient(
          900px 480px at 10% 5%,
          rgba(253, 230, 138, 0.78) 0%,
          transparent 57%
        ),
        radial-gradient(
          900px 480px at 88% 18%,
          rgba(34, 197, 94, 0.20) 0%,
          transparent 58%
        ),
        linear-gradient(
          135deg,
          var(--bg-green),
          var(--bg-yellow)
        );
    }

    button,
    input {
      font: inherit;
    }

    .page {
      position: relative;
      min-height: 100vh;
      display: grid;
      place-items: center;
      overflow: hidden;
      padding: 32px 20px;
    }

    .page::before,
    .page::after {
      content: "";
      position: fixed;
      z-index: 0;
      border-radius: 999px;
      pointer-events: none;
    }

    .page::before {
      width: 320px;
      height: 320px;
      top: -130px;
      right: -110px;
      background: rgba(34, 197, 94, 0.11);
    }

    .page::after {
      width: 280px;
      height: 280px;
      bottom: -130px;
      left: -90px;
      background: rgba(250, 204, 21, 0.15);
    }

    .login-shell {
      position: relative;
      z-index: 1;
      width: 100%;
      max-width: 470px;
    }

    .login-card {
      position: relative;
      overflow: hidden;
      border: 1px solid rgba(226, 232, 240, 0.95);
      border-radius: var(--radius);
      background: rgba(255, 255, 255, 0.96);
      box-shadow: var(--shadow);
      backdrop-filter: blur(12px);
    }

    .login-card::before {
      content: "";
      display: block;
      height: 8px;
      background: linear-gradient(
        90deg,
        var(--green-bright),
        var(--yellow)
      );
    }

    .login-header {
      padding: 28px 28px 12px;
      text-align: center;
    }

    .logo-wrap {
      width: 92px;
      height: 92px;
      display: grid;
      place-items: center;
      margin: 2px auto 18px;
      border: 1px solid rgba(22, 101, 52, 0.14);
      border-radius: 28px;
      background:
        radial-gradient(
          circle at top left,
          rgba(250, 204, 21, 0.16),
          transparent 48%
        ),
        #ffffff;
      box-shadow:
        0 16px 32px rgba(22, 101, 52, 0.12),
        inset 0 0 0 6px rgba(34, 197, 94, 0.04);
    }

    .logo-img {
      width: 70px;
      height: 70px;
      display: block;
      object-fit: contain;
    }

    .office-badge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      margin-bottom: 12px;
      padding: 7px 11px;
      border: 1px solid rgba(34, 197, 94, 0.22);
      border-radius: 999px;
      background: rgba(34, 197, 94, 0.09);
      color: var(--green);
      font-size: 11px;
      font-weight: 900;
      letter-spacing: 0.4px;
      text-transform: uppercase;
    }

    .office-badge-dot {
      width: 8px;
      height: 8px;
      border-radius: 999px;
      background: var(--green-bright);
      box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.13);
    }

    .login-title {
      margin: 0;
      color: #0b1220;
      font-size: 24px;
      font-weight: 900;
      line-height: 1.18;
      letter-spacing: -0.4px;
    }

    .login-subtitle {
      max-width: 350px;
      margin: 9px auto 0;
      color: var(--muted);
      font-size: 13px;
      line-height: 1.55;
    }

    .login-form {
      padding: 16px 28px 28px;
    }

    .error-box {
      margin-bottom: 16px;
      padding: 12px 14px;
      border: 1px solid var(--danger-border);
      border-radius: 15px;
      background: var(--danger-bg);
      color: var(--danger-text);
      font-size: 13px;
      line-height: 1.5;
    }

    .error-box strong {
      display: block;
      font-weight: 900;
    }

    .error-box ul {
      margin: 7px 0 0 18px;
      padding: 0;
    }

    .field {
      margin-top: 15px;
    }

    .field:first-of-type {
      margin-top: 0;
    }

    .field-label {
      display: block;
      margin-bottom: 7px;
      color: #334155;
      font-size: 13px;
      font-weight: 900;
    }

    .input-wrap {
      position: relative;
    }

    .input-icon {
      position: absolute;
      top: 50%;
      left: 14px;
      width: 19px;
      height: 19px;
      transform: translateY(-50%);
      color: #94a3b8;
      pointer-events: none;
    }

    .input-icon svg {
      width: 100%;
      height: 100%;
      fill: none;
      stroke: currentColor;
      stroke-width: 2;
      stroke-linecap: round;
      stroke-linejoin: round;
    }

    .input {
      width: 100%;
      min-height: 49px;
      padding: 12px 14px 12px 43px;
      border: 1px solid var(--border);
      border-radius: 15px;
      outline: none;
      background: #ffffff;
      color: var(--text);
      font-size: 14px;
      font-weight: 500;
      transition:
        border-color 0.15s ease,
        box-shadow 0.15s ease,
        background 0.15s ease;
    }

    .input::placeholder {
      color: #94a3b8;
      font-weight: 400;
    }

    .input:hover {
      border-color: #cbd5e1;
    }

    .input:focus {
      border-color: rgba(34, 197, 94, 0.72);
      box-shadow: 0 0 0 4px var(--focus);
      background: #ffffff;
    }

    .password-input {
      padding-right: 76px;
    }

    .password-toggle {
      position: absolute;
      top: 50%;
      right: 8px;
      transform: translateY(-50%);
      min-width: 57px;
      padding: 7px 9px;
      border: 1px solid var(--border);
      border-radius: 11px;
      background: #f8fafc;
      color: #334155;
      font-size: 11px;
      font-weight: 900;
      cursor: pointer;
      transition:
        background 0.15s ease,
        border-color 0.15s ease;
    }

    .password-toggle:hover {
      border-color: #cbd5e1;
      background: #f1f5f9;
    }

    .password-toggle:focus {
      outline: none;
      border-color: rgba(34, 197, 94, 0.65);
      box-shadow: 0 0 0 3px var(--focus);
    }

    .form-options {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      margin-top: 15px;
    }

    .remember {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      margin: 0;
      color: #475569;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      user-select: none;
    }

    .remember input {
      width: 17px;
      height: 17px;
      margin: 0;
      accent-color: var(--green-bright);
      cursor: pointer;
    }

    .login-button {
      width: 100%;
      min-height: 49px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 9px;
      margin-top: 19px;
      padding: 12px 16px;
      border: 0;
      border-radius: 15px;
      background: linear-gradient(
        135deg,
        var(--yellow),
        #fbbf24
      );
      color: #1e293b;
      box-shadow: 0 14px 26px rgba(250, 204, 21, 0.23);
      font-size: 14px;
      font-weight: 900;
      cursor: pointer;
      transition:
        transform 0.12s ease,
        filter 0.15s ease,
        box-shadow 0.15s ease;
    }

    .login-button:hover {
      filter: brightness(0.98);
      transform: translateY(-1px);
      box-shadow: 0 17px 30px rgba(250, 204, 21, 0.28);
    }

    .login-button:active {
      transform: translateY(1px);
    }

    .login-button:focus {
      outline: none;
      box-shadow:
        0 0 0 4px rgba(250, 204, 21, 0.22),
        0 14px 26px rgba(250, 204, 21, 0.23);
    }

    .button-icon {
      width: 18px;
      height: 18px;
      fill: none;
      stroke: currentColor;
      stroke-width: 2;
      stroke-linecap: round;
      stroke-linejoin: round;
    }

    .login-footer {
      padding: 15px 22px 19px;
      border-top: 1px solid var(--border);
      background: linear-gradient(
        180deg,
        #ffffff,
        #f8fafc
      );
      color: var(--muted);
      text-align: center;
      font-size: 12px;
      line-height: 1.5;
    }

    .login-footer strong {
      color: #475569;
      font-weight: 900;
    }

    @media (max-width: 520px) {
      .page {
        padding: 18px 13px;
      }

      .login-header {
        padding: 23px 18px 10px;
      }

      .login-form {
        padding: 14px 18px 23px;
      }

      .login-title {
        font-size: 21px;
      }

      .logo-wrap {
        width: 82px;
        height: 82px;
        border-radius: 24px;
      }

      .logo-img {
        width: 62px;
        height: 62px;
      }

      .login-footer {
        padding: 13px 18px 16px;
      }
    }

    @media (prefers-reduced-motion: reduce) {
      *,
      *::before,
      *::after {
        scroll-behavior: auto !important;
        transition: none !important;
        animation: none !important;
      }
    }
    :root {
      --text: var(--ui-text); --muted: var(--ui-text-muted); --border: var(--ui-control-border);
      --green: var(--ui-primary); --green-dark: var(--ui-primary-hover); --green-bright: var(--ui-primary);
      --radius: var(--ui-radius-panel); --shadow: 0 4px 24px rgba(32,54,44,.07);
    }
    body { background: var(--ui-page-background); font-size: 14px; line-height: 1.5; }
    .page::before, .page::after, .office-badge-dot { display: none; }
    .login-card { background: var(--ui-surface); backdrop-filter: none; border-color: var(--ui-border); }
    .login-card::before { height: 5px; background: var(--ui-brand-stripe); }
    .logo-wrap { background: var(--ui-surface); border: 0; box-shadow: none; border-radius: 12px; width: 80px; height: 80px; margin-bottom: 12px; }
    .office-badge { font-size: 12px; font-weight: 500; text-transform: none; letter-spacing: 0; color: var(--ui-on-accent); background: var(--ui-accent-soft); border: 0; }
    .login-title { color: var(--ui-text); font-weight: 700; line-height: 1.3; letter-spacing: 0; }
    .login-subtitle, .error-box, .field-label, .remember { font-size: 14px; }
    .field-label, .remember { color: var(--ui-text); font-weight: 500; }
    .remember { min-height: 44px; }
    .input { min-height: 48px; font-size: 16px; font-weight: 400; border-radius: 8px; }
    .input::placeholder { color: var(--ui-text-muted); }
    .input:focus, .password-toggle:focus, .login-button:focus { border-color: var(--ui-focus); outline: 3px solid var(--ui-focus); outline-offset: 3px; box-shadow: none; }
    .password-toggle { min-height: 44px; right: 2px; font-size: 12px; font-weight: 500; border: 0; border-radius: 8px; }
    .login-button { min-height: 48px; border-radius: 8px; background: var(--ui-primary); color: white; font-weight: 500; box-shadow: none; }
    .login-button:hover { background: var(--ui-primary-hover); transform: none; box-shadow: none; }
    .login-button:disabled { cursor: wait; opacity: .7; }
    .error-box { border-radius: 8px; }
    .error-box strong, .login-footer strong { font-weight: 700; }
    .login-footer { background: var(--ui-surface-subtle); border-color: var(--ui-border); }
  </style>
  <link rel="stylesheet" href="{{ asset('css/login-layout.css') }}?v={{ filemtime(public_path('css/login-layout.css')) }}">
  <script src="{{ asset('js/login-slideshow.js') }}?v={{ filemtime(public_path('js/login-slideshow.js')) }}" defer></script>
  @include('partials.branding-head')
</head>

<body>
  <main class="page">
    <div class="login-shell">
      <section
        class="login-card"
        aria-labelledby="login-title"
      >
        <header class="login-header">
          @unless($lguSignIn)
            <a class="agrilgu-login" href="{{ route('welcome') }}" aria-label="AgriLGU home">
              <x-brand />
            </a>
          @endunless

          @if($lguSignIn)
            <div class="login-lgu-identity">
              @if($lguLogoUrl)<img src="{{ $lguLogoUrl }}" alt="{{ $lguWebsite->municipality->name }} LGU logo" width="64" height="64" decoding="async">@endif
              <div><strong>{{ $lguWebsite->municipality->name }}</strong><span>{{ $lguWebsite->municipality->supervisingProvince->name }}</span></div>
            </div>
          @endif

          @if($lguSignIn)
            <div class="office-badge">{{ $lguWebsite->municipality->profile->office_name }}</div>
          @endif

          <h1
            class="login-title"
            id="login-title"
          >
            {{ $farmerSignIn ? 'Farmer sign in' : 'Office sign in' }}
          </h1>

          <p class="login-subtitle">
            {{ $lguSignIn ? 'For this LGU’s authorized municipal head and staff. Sign in with your existing office account.' : ($farmerSignIn ? 'View your profile, farm parcels, and assistance history.' : 'For Regional Heads and authorized agriculture office staff.') }}
          </p>
        </header>

        <nav class="login-audience" aria-label="Choose sign-in account">
          <a href="{{ $officeSignInUrl }}" @if(!$farmerSignIn) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 21V9l8-5 8 5v12"></path><path d="M2.5 21h19M9 21v-6h6v6M9 11h.01M15 11h.01"></path></svg>
            Office sign in
          </a>
          <a href="{{ route('farmer-portal.login') }}" @if($farmerSignIn) aria-current="page" @endif>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21v-9M12 14c-5 0-7.500-2.500-7.500-7.500C9.500 6.500 12 9 12 14Z"></path><path d="M12 11c0-4.500 2.500-7 7.500-7 0 5-2.500 7.500-7.500 7.500"></path></svg>
            Farmer sign in
          </a>
        </nav>

        <form
          method="POST"
          action="{{ $loginAction }}"
          class="login-form"
        >
          @csrf
          @if($lguSignIn)<p class="login-help login-lgu-help">After signing in, you will continue to the secure central dashboard for your LGU.</p>@endif

          @if(session('success') || session('status'))
            <div class="login-status" role="status">{{ session('success') ?: session('status') }}</div>
          @endif

          @if(session('error') && !request()->boolean('timeout'))
            <div class="error-box" role="alert">{{ session('error') }}</div>
          @endif

          @if(request()->boolean('timeout'))
            <div
              class="error-box"
              role="alert"
            >
              <strong>Session ended</strong>
              <ul>
                <li>{{ session('error', 'Your session ended after '.max(1, (int) config('session.idle_timeout', 15)).' minutes of inactivity. Please sign in again.') }}</li>
              </ul>
            </div>
          @endif

          @if($errors->any())
            <div
              class="error-box"
              role="alert"
            >
              <strong>Unable to sign in</strong>

              <ul>
                @foreach($errors->all() as $error)
                  <li>{{ $error }}</li>
                @endforeach
              </ul>
            </div>
          @endif

          <div class="field">
            <label
              class="field-label"
              for="{{ $farmerSignIn ? 'login_id' : 'email' }}"
            >
              {{ $farmerSignIn ? 'AgriLGU ID or RSBSA number' : 'Email address' }}
            </label>

            <div class="input-wrap">
              <span
                class="input-icon"
                aria-hidden="true"
              >
                <svg viewBox="0 0 24 24">
                  @if($farmerSignIn)
                    <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                    <circle cx="8.5" cy="11" r="2"></circle>
                    <path d="M5.500 16c.6-1.400 1.700-2 3-2s2.400.6 3 2M14.500 10h3.500M14.500 14h3.500"></path>
                  @else
                    <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                    <path d="m3.500 7 8.500 6 8.500-6"></path>
                  @endif
                </svg>
              </span>

              <input
                class="input"
                id="{{ $farmerSignIn ? 'login_id' : 'email' }}"
                name="{{ $farmerSignIn ? 'login_id' : 'email' }}"
                type="{{ $farmerSignIn ? 'text' : 'email' }}"
                value="{{ old($farmerSignIn ? 'login_id' : 'email') }}"
                autocomplete="{{ $farmerSignIn ? 'username' : 'email' }}"
                placeholder="{{ $farmerSignIn ? 'AGRI-F-000123' : 'name@agriculture.gov.ph' }}"
                maxlength="{{ $farmerSignIn ? 100 : 255 }}"
                autocapitalize="none"
                spellcheck="false"
                required
                autofocus
              >
            </div>
          </div>

          <div class="field">
            <label
              class="field-label"
              for="password"
            >
              Password
            </label>

            <div class="input-wrap">
              <span
                class="input-icon"
                aria-hidden="true"
              >
                <svg viewBox="0 0 24 24">
                  <rect
                    x="5"
                    y="10"
                    width="14"
                    height="10"
                    rx="2"
                  ></rect>
                  <path d="M8 10V7a4 4 0 0 1 8 0v3"></path>
                </svg>
              </span>

              <input
                class="input password-input"
                id="password"
                name="password"
                type="password"
                autocomplete="current-password"
                placeholder="Enter your password"
                required
              >

              <button
                class="password-toggle"
                type="button"
                id="passwordToggle"
                aria-controls="password"
                aria-label="Show password"
                onclick="togglePassword(this)"
              >
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12Z"></path><circle cx="12" cy="12" r="2.800"></circle><path class="password-toggle-slash" d="m4 4 16 16"></path></svg>
                <span data-password-toggle-label>Show</span>
              </button>
            </div>
            <p class="login-caps-hint" id="capsLockHint" role="status" hidden>Caps Lock is on.</p>
          </div>

          @if(!$farmerSignIn)
          <div class="form-options">
            <label class="remember">
              <input
                type="checkbox"
                name="remember"
                value="1"
                @checked(old('remember'))
              >
              <span>Remember me</span>
            </label>
          </div>
          @endif

        @if(!$farmerSignIn)
        <aside class="login-confidentiality" aria-labelledby="login-confidentiality-title">
          <h2 id="login-confidentiality-title">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 5 6v5c0 4.700 2.800 8.200 7 10 4.200-1.800 7-5.300 7-10V6l-7-3Z"></path><path d="m9 11.800 2.200 2.200L15.200 10"></path></svg>
            Confidentiality &amp; testing notice
          </h2>
          <p>Access is provided to authorized participants solely for testing and validation. Keep nonpublic system information, records, credentials and materials confidential.</p>
          <p>Do not share screenshots or confidential materials, or use confidential code, designs or documentation to copy or reproduce AgriLGU, without the system owner's prior written permission. Access grants no permission to reuse these materials.</p>
          <div class="field login-confidentiality-confirmation">
            <label class="login-confidentiality-ack" for="confidentiality_acknowledged">
              <input
                type="checkbox"
                id="confidentiality_acknowledged"
                name="confidentiality_acknowledged"
                value="1"
                required
                @checked((string) old('confidentiality_acknowledged') === '1')
                aria-describedby="login-confidentiality-title @error('confidentiality_acknowledged') confidentiality-ack-error @enderror"
                @error('confidentiality_acknowledged') aria-invalid="true" @enderror
              >
              <span>I have read and understood the confidentiality and testing notice.</span>
            </label>
            @error('confidentiality_acknowledged')
              <p class="form-field-error" id="confidentiality-ack-error" role="alert">{{ $message }}</p>
            @enderror
          </div>
        </aside>
        @endif

          <button
            class="login-button"
            type="submit"
          >
            <span>Sign In</span>
            <svg
              class="button-icon"
              viewBox="0 0 24 24"
              aria-hidden="true"
            >
              <path d="M5 12h14"></path>
              <path d="m13 6 6 6-6 6"></path>
            </svg>
          </button>

        @if($farmerSignIn)
          <p class="login-help">Need help with your ID or password? Contact your city or municipal agriculture office.</p>
        @endif
        </form>

        @if($lguSignIn)
          <nav class="login-lgu-links" aria-label="Other sign-in options">
            <a href="{{ \App\Modules\LocalGovernment\Application\LguWebsiteAddress::publicUrl($lguWebsite) }}">Back to {{ $lguWebsite->municipality->name }} website</a>
            <a href="{{ \App\Modules\LocalGovernment\Application\LguWebsiteAddress::centralUrl('login') }}">Provincial, regional &amp; system sign in</a>
          </nav>
        @endif

        <footer class="login-footer">
          © {{ date('Y') }}
          <strong>AgriLGU</strong><br>
          LGU Agriculture Information and GIS Management System<br>
          <a href="{{ asset('photo-credits.html') }}">Image sources</a>
        </footer>
      </section>

      <section class="login-scenes" aria-label="Scenes of Philippine agriculture" aria-roledescription="carousel" data-login-slideshow>
        <p class="login-scenes-eyebrow">Our farming communities</p>
        <div class="login-scenes-frame">
          <div class="login-scenes-slides" id="login-scenes-slides">
            <figure class="login-scene" data-slide role="group" aria-roledescription="slide" aria-label="1 of 8">
              <div class="login-scene-media">
                <img src="{{ asset('images/login/rice-planting.jpg') }}" width="1280" height="853" alt="Farmers planting rice in the green terraces of Happao, Ifugao" fetchpriority="high" decoding="async">
                <p class="login-scene-fallback" data-image-fallback hidden>Rice planting in the Happao terraces</p>
              </div>
              <figcaption class="login-scene-caption"><h2>Every season begins with our farmers.</h2><p>Rice planting · Happao, Ifugao</p></figcaption>
            </figure>
            <figure class="login-scene" data-slide role="group" aria-roledescription="slide" aria-label="2 of 8" hidden>
              <div class="login-scene-media">
                <img src="{{ asset('images/welcome/rice-fields.jpg') }}" width="1280" height="960" alt="Golden rice fields under a blue sky in Murcia, Negros Occidental" loading="lazy" decoding="async">
                <p class="login-scene-fallback" data-image-fallback hidden>Rice fields in Murcia, Negros Occidental</p>
              </div>
              <figcaption class="login-scene-caption"><h2>Looking after the land that feeds us.</h2><p>Rice fields · Murcia, Negros Occidental</p></figcaption>
            </figure>
            <figure class="login-scene" data-slide role="group" aria-roledescription="slide" aria-label="3 of 8" hidden>
              <div class="login-scene-media">
                <img src="{{ asset('images/login/farm-machinery.jpg') }}" width="1280" height="960" alt="A blue farm tractor with a tillage attachment in Camiling, Tarlac" loading="lazy" decoding="async">
                <p class="login-scene-fallback" data-image-fallback hidden>Farm machinery in Camiling, Tarlac</p>
              </div>
              <figcaption class="login-scene-caption"><h2>Tools for the work ahead.</h2><p>Farm machinery · Camiling, Tarlac</p></figcaption>
            </figure>
            <figure class="login-scene" data-slide role="group" aria-roledescription="slide" aria-label="4 of 8" hidden>
              <div class="login-scene-media">
                <img src="{{ asset('images/login/carabao.jpg') }}" width="728" height="546" alt="A carabao standing in water in Dumaguete" loading="lazy" decoding="async">
                <p class="login-scene-fallback" data-image-fallback hidden>A carabao standing in water in Dumaguete</p>
              </div>
              <figcaption class="login-scene-caption"><h2>Caring for livestock and livelihoods.</h2><p>Livestock · Dumaguete, Negros Oriental</p></figcaption>
            </figure>
            <figure class="login-scene" data-slide role="group" aria-roledescription="slide" aria-label="5 of 8" hidden>
              <div class="login-scene-media">
                <img src="{{ asset('images/login/fishing-boat.jpg') }}" width="1280" height="756" alt="A blue fishing boat on the shore in the Philippines" loading="lazy" decoding="async">
                <p class="login-scene-fallback" data-image-fallback hidden>A blue fishing boat on the shore in the Philippines</p>
              </div>
              <figcaption class="login-scene-caption"><h2>Supporting our fishing communities.</h2><p>Fisheries · Philippines</p></figcaption>
            </figure>
            <figure class="login-scene" data-slide role="group" aria-roledescription="slide" aria-label="6 of 8" hidden>
              <div class="login-scene-media">
                <img src="{{ asset('images/login/rice-harvest.jpg') }}" width="1280" height="960" alt="Bundles of harvested rice panicles in Baliuag" loading="lazy" decoding="async">
                <p class="login-scene-fallback" data-image-fallback hidden>Bundles of harvested rice panicles in Baliuag</p>
              </div>
              <figcaption class="login-scene-caption"><h2>From the field to the harvest.</h2><p>Rice harvest · Baliuag, Bulacan</p></figcaption>
            </figure>
            <figure class="login-scene" data-slide role="group" aria-roledescription="slide" aria-label="7 of 8" hidden>
              <div class="login-scene-media">
                <img src="{{ asset('images/login/vegetable-harvest.jpg') }}" width="1280" height="960" alt="Farm workers harvesting vegetables in Pulilan" loading="lazy" decoding="async">
                <p class="login-scene-fallback" data-image-fallback hidden>Farm workers harvesting vegetables in Pulilan</p>
              </div>
              <figcaption class="login-scene-caption"><h2>Growing food for our communities.</h2><p>Vegetable harvest · Pulilan, Bulacan</p></figcaption>
            </figure>
            <figure class="login-scene" data-slide role="group" aria-roledescription="slide" aria-label="8 of 8" hidden>
              <div class="login-scene-media">
                <img src="{{ asset('images/login/rice-drying.jpg') }}" width="1280" height="960" alt="Rice grains drying in Basey, Samar" loading="lazy" decoding="async">
                <p class="login-scene-fallback" data-image-fallback hidden>Rice grains drying in Basey, Samar</p>
              </div>
              <figcaption class="login-scene-caption"><h2>Care for every stage of the season.</h2><p>Rice drying · Basey, Samar</p></figcaption>
            </figure>
          </div>
        </div>
      </section>
    </div>
  </main>

  <script>
    function togglePassword(button) {
      const passwordInput = document.getElementById('password');

      if (!passwordInput || !button) {
        return;
      }

      const shouldShow = passwordInput.type === 'password';

      passwordInput.type = shouldShow
        ? 'text'
        : 'password';

      button.classList.toggle('is-visible', shouldShow);
      button.querySelector('[data-password-toggle-label]').textContent = shouldShow
        ? 'Hide'
        : 'Show';

      button.setAttribute(
        'aria-label',
        shouldShow
          ? 'Hide password'
          : 'Show password'
      );
    }
  </script>
  @include('partials.form-feedback')
  <script>
    document.querySelector('.login-form').addEventListener('submit', event => {
      const button = event.currentTarget.querySelector('.login-button');
      if (button.disabled) { event.preventDefault(); return; }
      button.disabled = true;
      button.querySelector('span').textContent = 'Signing in…';
    });
    const passwordField = document.getElementById('password');
    const capsHint = document.getElementById('capsLockHint');
    ['keydown', 'keyup'].forEach(type => passwordField.addEventListener(type, event => {
      if (typeof event.getModifierState === 'function') capsHint.hidden = !event.getModifierState('CapsLock');
    }));
    passwordField.addEventListener('blur', () => { capsHint.hidden = true; });
    window.addEventListener('pageshow', () => {
      const button = document.querySelector('.login-button');
      button.disabled = false;
      button.querySelector('span').textContent = 'Sign In';
    });
  </script>
</body>
</html>
