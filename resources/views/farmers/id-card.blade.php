@extends('layouts.app')

@section('title', 'Farmer Registry Card')

@section('content')
@include('partials.operations-ui-styles')
@php
  $fullName = trim(collect([
      $farmer->first_name,
      $farmer->middle_name,
      $farmer->last_name,
      $farmer->ext_name,
  ])->filter()->implode(' '));
  $initials = mb_strtoupper(
      mb_substr($farmer->first_name ?: 'F', 0, 1)
      .mb_substr($farmer->last_name ?: 'R', 0, 1)
  );
  $photoUrl = $farmer->profile_photo_path
      ? route('farmers.photo', $farmer)
      : null;
  $municipalityName = optional($farmer->municipality)->name
      ?: $farmer->farm_municipality
      ?: 'Municipality not recorded';
  $provinceName = optional($farmer->municipality)->province
      ?: $farmer->farm_province
      ?: 'Tarlac';
  if ($cardIssuer['configured'] && $cardIssuer['province']) {
      $provinceName = $cardIssuer['province'];
  }
  $sectorTags = collect([
      $farmer->is_arb ? 'ARB' : null,
      $farmer->is_4ps ? '4Ps' : null,
      $farmer->is_ip ? 'IP' : null,
      $farmer->is_pwd ? 'PWD' : null,
      $farmer->is_sc ? 'Senior Citizen' : null,
      $farmer->is_ofw ? 'OFW' : null,
  ])->filter()->values();
  $plotCount = $farmer->farmPlots->count();
  $cardFarmLocation = $cardFarmLocation ?? 'Parcel address not recorded';
  // Never today's date: a record without a timestamp says so.
  $cardRegistered = $farmer->created_at?->format('M d, Y') ?? 'Not recorded';
  $cardArea = $farmer->farm_area_ha !== null ? number_format((float) $farmer->farm_area_ha, 2).' hectares' : 'Not recorded';
  $issuerSummary = collect([$cardIssuer['office_name'], $cardIssuer['location'], $cardIssuer['office_address']])->filter()->unique()->implode(' · ');
  $issuerContact = collect([$cardIssuer['phone'], $cardIssuer['email'], $cardIssuer['website_url']])->filter()->implode(' · ');
  $issuerContact = $issuerContact ?: 'Visit the issuing agriculture office for assistance.';
  // One sentence per line on the card, so the page and the download always break at the same place.
  $cardHelpLines = ['If found, return to the issuing office.', 'Report a lost card or request record corrections there.'];
  // 24x24 stroke icons. The same path data is drawn inline on the printed card and
  // through Path2D on the canvas export, so both renderings show identical icons.
  $cardIcons = [
      'phone' => 'M8 2h8a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zM11 18h2',
      'pin' => 'M12 22s7-6.4 7-12a7 7 0 1 0-14 0c0 5.6 7 12 7 12zM12 12.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z',
      'sprout' => 'M12 21v-9M12 12c0-4.2 3-7 8-7 0 5-3 7.6-8 7zM12 14.5c0-3.4-2.4-6-7-6 0 4 2.8 6.3 7 6z',
      'people' => 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21c0-4 3-7 7-7s7 3 7 7M16 3.6a4 4 0 0 1 0 7.3M22 21c0-3.1-1.9-5.6-4.6-6.5',
  ];
  $cardIcon = fn (string $name): string => '<svg class="farmer-card-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="'.$cardIcons[$name].'"/></svg>';
@endphp

<div class="module-page farmer-card-page">
  @if(session('success'))<div class="module-alert">{{ session('success') }}</div>@endif

  <header class="module-header farmer-card-screen-only">
    <div>
      <div class="module-eyebrow">Farmer registry card</div>
      <h1>{{ $fullName ?: 'Farmer' }}</h1>
      <p>{{ $farmer->agri_gov_id }} · Show it on screen, print both sides, or save each side as a picture.</p>
    </div>
    <div class="module-actions" aria-label="Card actions">
      <a class="module-button" href="{{ route('farmers.records', $farmer) }}">Farmer record</a>
      <details class="module-header-menu">
        <summary class="module-button">Save or edit</summary>
        <div class="module-action-menu-list">
          <button type="button" id="downloadFarmerCardFront">Download front</button>
          <button type="button" id="downloadFarmerCardBack">Download back</button>
          @if(auth()->user()->canManageOperationalData())<a href="{{ route('farmers.edit', $farmer) }}">Edit profile</a>@endif
          <a href="{{ route('farmers.index') }}">Back to registry</a>
        </div>
      </details>
      <button class="module-button" type="button" id="printFarmerCard">Print both sides</button>
      <button class="module-button module-button-primary" type="button" id="openFarmerDigitalId">Present ID</button>
    </div>
  </header>
  <div class="module-alert farmer-card-screen-only" id="farmerCardLayoutNotice" role="status" hidden>Some card text exceeds its space. Review the complete details on this page and in the farmer profile before printing or downloading.</div>

  @unless($photoUrl)
    <div class="farmer-card-notice farmer-card-screen-only">
      <span>Photo needed</span>
      <p>
        This card currently uses the farmer's initials.
        @if(auth()->user()->canManageOperationalData())
          Add a clear portrait photo from <a href="{{ route('farmers.edit', $farmer) }}">Edit profile</a> before final printing.
        @else
          An authorized agriculture staff member can upload the profile picture.
        @endif
      </p>
    </div>
  @endunless

  <section class="farmer-card-workspace">
    <div class="farmer-card-grid">
      <article>
        <div class="farmer-card-side-label farmer-card-screen-only"><strong>Front</strong><span>Identity and registry details</span></div>
        <div class="farmer-id-card farmer-id-card-front" id="farmerIdCardFront">
          <div @class(['farmer-card-header-brand', 'has-lgu-profile' => $cardIssuer['configured']])>
            <img class="farmer-card-agriculture-mark" src="{{ asset('images/branding/eagrilgu-mark-v1.png') }}?v=20261021-sharp-mark" alt="Agriculture mark" width="1254" height="1254" decoding="async">
            <div>
              <strong data-card-fit="2.18" data-card-min="1.38">{{ mb_strtoupper($cardIssuer['office_name']) }}</strong>
              <b>FARMER REGISTRY CARD</b>
              <span data-card-fit="1.88" data-card-min="1.3">{{ mb_strtoupper($cardIssuer['configured'] ? $cardIssuer['location'].' · '.$provinceName : $provinceName) }}</span>
            </div>
            <img @class(['farmer-card-da-logo', 'farmer-card-lgu-logo' => $cardIssuer['configured']]) src="{{ $cardIssuer['logo_url'] }}" alt="{{ $cardIssuer['logo_alt'] }}">
          </div>

          <div class="farmer-card-photo">
            @if($photoUrl)
              <img src="{{ $photoUrl }}" alt="{{ $fullName }}">
            @else
              <span>{{ $initials }}</span><small>Photo not recorded</small>
            @endif
          </div>
          <div class="farmer-card-front-details">
            <div class="farmer-card-field farmer-card-field-name"><span>Full name</span><strong data-card-fit="3.76" data-card-min="2.37" data-card-lines="2">{{ mb_strtoupper($fullName ?: 'NAME NOT RECORDED') }}</strong></div>
            <div class="farmer-card-field farmer-card-field-id"><span>Registry ID <em>· system-generated</em></span><strong class="farmer-card-code" data-card-fit="3.16" data-card-min="2">{{ $farmer->agri_gov_id }}</strong></div>
            <div class="farmer-card-field farmer-card-field-rsbsa"><span>RSBSA number</span><strong @class(['is-missing' => blank($farmer->rsbsa_no)]) data-card-fit="2.4" data-card-min="1.38">{{ $farmer->rsbsa_no ?: 'Not recorded' }}</strong></div>
            <div class="farmer-card-field farmer-card-field-ffrs"><span>FFRS number</span><strong @class(['is-missing' => blank($farmer->ffrs)]) data-card-fit="2.4" data-card-min="1.38">{{ $farmer->ffrs ?: 'Not recorded' }}</strong></div>
            <div class="farmer-card-field farmer-card-field-municipality"><span>Registry municipality</span><strong data-card-fit="2.2" data-card-min="1.38">{{ mb_strtoupper($municipalityName) }}</strong></div>
            <div class="farmer-card-field farmer-card-field-area"><span>Declared farm area</span><strong @class(['is-missing' => $farmer->farm_area_ha === null]) data-card-fit="2.2" data-card-min="1.38">{{ $cardArea }}</strong></div>
            <div class="farmer-card-field farmer-card-field-parcels"><span>Mapped parcels</span><strong data-card-fit="2.2" data-card-min="1.38">{{ $plotCount }} {{ Str::plural('parcel', $plotCount) }}</strong></div>
          </div>

          <div class="farmer-card-front-footer">
            <b>{!! $cardIcon('sprout') !!}Registered farmer</b>
            <span class="farmer-card-front-date"><small>Date registered</small><strong>{{ $cardRegistered }}</strong></span>
          </div>
        </div>
      </article>

      <article>
        <div class="farmer-card-side-label farmer-card-screen-only"><strong>Back</strong><span>Farm details and scannable land map</span></div>
        <div class="farmer-id-card farmer-id-card-back" id="farmerIdCardBack">
          <header class="farmer-card-issuer-header">
            {{-- The issuing office's logo (the LGU's own once uploaded in LGU settings), as on the front. --}}
            <span class="farmer-card-issuer-seal"><img src="{{ $cardIssuer['logo_url'] }}" alt="{{ $cardIssuer['logo_alt'] }}"></span>
            <div><span class="farmer-card-office-label">Issuing agriculture office</span><div class="farmer-card-issuer-info">{{ $issuerSummary }}</div></div>
            <div><span class="farmer-card-office-label">Help &amp; record updates</span><div class="farmer-card-issuer-info">{{ $issuerContact }}</div></div>
          </header>
          <div class="farmer-card-back-body">
            <section class="farmer-card-back-contact"><span>{!! $cardIcon('phone') !!}Contact number</span><strong @class(['is-missing' => blank($farmer->contact_number)]) data-card-fit="2.47" data-card-min="1.38">{{ $farmer->contact_number ?: 'Not recorded' }}</strong></section>
            <section class="farmer-card-parcel-address"><span>{!! $cardIcon('pin') !!}Farm location · Parcel address</span><strong>{{ mb_strlen($cardFarmLocation) <= 120 ? $cardFarmLocation : 'Full parcel address list attached.' }}</strong></section>
            <section class="farmer-card-back-ecosystem"><span>{!! $cardIcon('sprout') !!}Ecosystem</span><strong @class(['is-missing' => blank($farmer->ecosystem)]) data-card-fit="2.47" data-card-min="1.38">{{ $farmer->ecosystem ?: 'Not recorded' }}</strong></section>
            <section class="farmer-card-back-sectors"><span>{!! $cardIcon('people') !!}Sector classifications</span><div class="farmer-card-sector-list">@forelse($sectorTags as $tag)<b>{{ $tag }}</b>@empty<small>None recorded</small>@endforelse</div></section>
            <div class="farmer-card-qr-card">
              <a href="{{ $scanUrl }}" target="_blank" rel="noopener" title="Open interactive land map">
                <img src="{{ $qrDataUri }}" alt="QR code for {{ $fullName }}'s interactive land map">
              </a>
              <strong>Scan to view the land map</strong>
            </div>
            <strong class="farmer-card-back-serial" data-card-fit="1.98" data-card-min="1.38">{{ $farmer->agri_gov_id }}</strong>
          </div>
          <p class="farmer-card-help">@foreach($cardHelpLines as $helpLine)<span data-card-fit="1.48" data-card-min="1.28">{{ $helpLine }}</span>@endforeach</p>
          {{-- The cardholder signs in ink after printing. The office signatory's stored signature is placed
               above its line when the LGU has uploaded one; otherwise that line is also signed in ink. --}}
          <footer @class(['has-signatory' => $cardSignatory])>
            <div class="farmer-card-signature farmer-card-holder-signature">
              @if($fullName)<strong>{{ mb_strtoupper($fullName) }}</strong>@endif
              <small>Cardholder's signature</small>
            </div>
            <div class="farmer-card-back-notes">
              <p>Local agriculture registry card — not a substitute for a Philippine national government ID.</p>
            </div>
            @if($cardSignatory)
              <div class="farmer-card-signature farmer-card-signatory">
                @if(!empty($cardSignatory['signature_url']))<img class="farmer-card-signature-image" src="{{ $cardSignatory['signature_url'] }}" alt="Signature of {{ $cardSignatory['name'] }}" decoding="sync">@endif
                <strong>{{ mb_strtoupper($cardSignatory['name']) }}</strong>
                <small>{{ $cardSignatory['title'] }}</small>
              </div>
            @endif
          </footer>
        </div>
      </article>
    </div>

    <p class="farmer-card-print-guide" aria-hidden="true"><span class="farmer-card-print-ruler"></span>This line is 50 mm long when printed at 100%. Cut along the grey outlines. @if(!empty($cardSignatory['signature_url']))The cardholder signs above the left line before laminating.@else Sign above both lines before laminating.@endif</p>

    <dl class="farmer-card-details">
      <div><dt>Parcel addresses</dt><dd>{{ $cardFarmLocation }}</dd></div>
      @if($cardIssuer['configured'])<div><dt>Issuing LGU · {{ $cardIssuer['location'] }}</dt><dd>{{ $cardIssuer['office_name'] }}@if($cardIssuer['office_address']) · {{ $cardIssuer['office_address'] }}@endif</dd><dd>{{ collect([$cardIssuer['phone'], $cardIssuer['email'], $cardIssuer['website_url']])->filter()->implode(' · ') }}</dd></div>@endif
      <div class="farmer-card-screen-only"><dt>Printed size</dt><dd>CR80 · 85.6 × 54 mm. Print at 100% or “Actual size”, check the 50 mm line on the sheet, and cut along the grey outlines. Sign above both lines before laminating.</dd></div>
    </dl>
  </section>

  <dialog class="farmer-digital-dialog farmer-card-screen-only" id="farmerDigitalIdDialog" aria-labelledby="farmerDigitalIdTitle">
    <div class="farmer-digital-shell">
      <header class="farmer-digital-header">
        <div>
          <span class="farmer-digital-kicker">Farmer registry card · {{ $farmer->agri_gov_id }}</span>
          <h2 id="farmerDigitalIdTitle">{{ $fullName ?: 'Farmer' }}</h2>
        </div>
        <button class="farmer-digital-icon-button" type="button" data-close-digital-id aria-label="Close card view">&times;</button>
      </header>

      <div class="farmer-digital-stage">
        <div class="farmer-digital-side-switch" role="group" aria-label="Choose card side">
          <button type="button" class="is-active" data-digital-side="front" aria-pressed="true">Front</button>
          <button type="button" data-digital-side="back" aria-pressed="false">Back &amp; QR</button>
        </div>
        <span class="sr-only" id="farmerDigitalSideStatus" role="status">Showing the front</span>
        <div class="farmer-digital-card-turn" id="farmerDigitalCardTurn">
          <div class="farmer-digital-card-frame" id="farmerDigitalCardFrame">
            <div class="farmer-digital-loading" id="farmerDigitalLoading">Preparing card…</div>
            <img id="farmerDigitalCardImage" alt="Front of {{ $fullName }}'s farmer registry card">
          </div>
        </div>
        <p class="farmer-digital-hint">Tap the card or use Front / Back to turn it over.</p>
        <button type="button" class="module-button farmer-digital-rotate" id="farmerDigitalRotate" aria-pressed="false">Rotate card</button>
      </div>

      <footer class="farmer-digital-actions">
        <button class="module-button" type="button" id="farmerDigitalEnlargeQr">Enlarge QR</button>
        <button class="module-button" type="button" id="farmerDigitalDownload">Download front</button>
        <button class="module-button module-button-primary" type="button" data-close-digital-id>Done</button>
      </footer>
    </div>
  </dialog>

  <dialog class="farmer-qr-dialog farmer-card-screen-only" id="farmerQrDialog" aria-labelledby="farmerQrTitle">
    <div class="farmer-qr-shell">
      <header>
        <div>
          <span>Read-only land map</span>
          <h2 id="farmerQrTitle">Scan land map</h2>
        </div>
        <button class="farmer-digital-icon-button" type="button" data-close-qr aria-label="Close enlarged QR code">&times;</button>
      </header>
      <div class="farmer-qr-image-wrap">
        <img src="{{ $qrDataUri }}" alt="Enlarged QR code for {{ $fullName }}'s interactive land map">
      </div>
      <strong>{{ $farmer->agri_gov_id }}</strong>
      <p>Scanning opens a read-only map with {{ $plotCount }} mapped {{ Str::plural('parcel', $plotCount) }}. Personal and assistance records remain private.</p>
      <div class="farmer-qr-actions">
        <button class="module-button" type="button" data-close-qr>Back to card</button>
        <a class="module-button module-button-primary" href="{{ $scanUrl }}" target="_blank" rel="noopener">Open land map</a>
      </div>
    </div>
  </dialog>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('css/farmer-id-workspace.css') }}?v={{ filemtime(public_path('css/farmer-id-workspace.css')) }}">
<link rel="stylesheet" href="{{ asset('css/farmer-id-card.css') }}?v={{ filemtime(public_path('css/farmer-id-card.css')) }}">
@endpush

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    const cardData = {
      farmerId: @json($farmer->agri_gov_id),
      fullName: @json(mb_strtoupper($fullName ?: 'NAME NOT RECORDED')),
      rsbsa: @json($farmer->rsbsa_no ?: 'Not recorded'),
      ffrs: @json($farmer->ffrs ?: 'Not recorded'),
      municipality: @json(mb_strtoupper($municipalityName)),
      province: @json(mb_strtoupper($provinceName)),
      farmLocation: @json($cardFarmLocation),
      contact: @json($farmer->contact_number ?: 'Not recorded'),
      area: @json($cardArea),
      ecosystem: @json($farmer->ecosystem ?: 'Not recorded'),
      sectors: @json($sectorTags),
      issued: @json($cardRegistered),
      initials: @json($initials),
      photoUrl: @json($photoUrl),
      daLogo: @json($cardIssuer['logo_url']),
      issuer: @json($cardIssuer),
      issuerSummary: @json($issuerSummary),
      issuerContact: @json($issuerContact),
      helpLines: @json($cardHelpLines),
      background: @json(asset('images/branding/farmer-card-background.svg').'?v=20261222-cr80-safe'),
      frontArt: @json(asset('images/branding/farmer-card-front-art.svg').'?v=20261222-cr80-safe'),
      backArt: @json(asset('images/branding/farmer-card-back-art.svg').'?v=20261222-cr80-safe'),
      agricultureMark: @json(asset('images/branding/eagrilgu-mark-v1.png').'?v=20261021-sharp-mark'),
      icons: @json($cardIcons),
      signatory: @json($cardSignatory ? ['name' => mb_strtoupper($cardSignatory['name']), 'title' => $cardSignatory['title'], 'signature' => $cardSignatory['signature_url'] ?? null] : null),
      holderName: @json($fullName ? mb_strtoupper($fullName) : null),
      scanUrl: @json($scanUrl),
      qrDataUri: @json($qrDataUri),
      plotCount: @json($plotCount),
    };

    function loadImage(url) {
      return new Promise(resolve => {
        if (!url) return resolve(null);
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = () => resolve(null);
        image.src = url;
      });
    }

    function roundRect(ctx, x, y, width, height, radius, fill, stroke) {
      ctx.beginPath();
      ctx.roundRect(x, y, width, height, radius);
      if (fill) { ctx.fillStyle = fill; ctx.fill(); }
      if (stroke) { ctx.strokeStyle = stroke; ctx.lineWidth = 2; ctx.stroke(); }
    }

    function coverImage(ctx, image, x, y, width, height) {
      const scale = Math.max(width / image.width, height / image.height);
      const sourceWidth = width / scale;
      const sourceHeight = height / scale;
      const sourceX = (image.width - sourceWidth) / 2;
      const sourceY = (image.height - sourceHeight) / 2;
      ctx.drawImage(image, sourceX, sourceY, sourceWidth, sourceHeight, x, y, width, height);
    }

    // Draw only after the page font is ready, or the download would fall back to Arial.
    function cardFont() {
      return document.fonts?.load
        ? Promise.all([500, 600, 700, 800].map(weight => document.fonts.load(`${weight} 24px Inter`))).catch(() => null)
        : Promise.resolve();
    }

    function fittedText(ctx, text, x, y, maxWidth, startSize, weight, color, family, minimumSize) {
      let size = startSize;
      family = family || 'Inter, Arial, sans-serif';
      const minimum = Math.min(startSize, minimumSize || 14);
      while (size >= minimum) {
        ctx.font = `${weight || 700} ${size}px ${family}`;
        if (ctx.measureText(String(text)).width <= maxWidth) break;
        size -= 1;
      }
      if (size < minimum) throw new Error('Some card text exceeds its space. Review the complete details before printing or downloading.');
      ctx.fillStyle = color || '#102f20';
      // y may depend on the size that fitted, as a CSS line box does.
      ctx.fillText(String(text), x, typeof y === 'function' ? y(size) : y);
    }

    // Keep the original standalone mark proportional in screen, print and export.
    function drawAgricultureMark(ctx, wordmark, x, y, width, height) {
      ctx.imageSmoothingEnabled = true;
      ctx.imageSmoothingQuality = 'high';
      const scale = Math.min(width / wordmark.width, height / wordmark.height);
      const w = wordmark.width * scale, h = wordmark.height * scale;
      ctx.drawImage(wordmark, x + (width - w) / 2, y + (height - h) / 2, w, h);
    }

    function drawCardHeading(ctx) {
      ctx.save();
      ctx.textAlign = 'center';
      fittedText(ctx, cardData.issuer.office_name.toUpperCase(), 505.5, 59.6, 649, 22, 700, '#1d4a33');
      fittedText(ctx, 'FARMER REGISTRY CARD', 505.5, 96.7, 649, 30, 800, '#1d4a33');
      fittedText(ctx, cardData.issuer.configured ? cardData.municipality+' · '+cardData.province : cardData.province, 505.5, 125.1, 649, 19, 600, '#163322');
      ctx.restore();
    }

    function drawIcon(ctx, name, x, y, size, color, width) {
      if (!cardData.icons[name] || typeof Path2D === 'undefined') return;
      ctx.save();
      ctx.translate(x, y);
      ctx.scale(size / 24, size / 24);
      ctx.strokeStyle = color; ctx.lineWidth = width || 2.2; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
      ctx.stroke(new Path2D(cardData.icons[name]));
      ctx.restore();
    }

    // Positions are the top edge of a field, as in farmer-id-card.css.
    function label(ctx, text, x, top, icon) {
      let baseline = top + 16.4;
      if (icon) { drawIcon(ctx, icon, x, top, 22, '#1d5539', 2.5); x += 30; baseline = top + 17.2; }
      ctx.fillStyle = '#163322';
      ctx.font = '600 17px Inter, Arial, sans-serif';
      ctx.fillText(text, x, baseline);
    }

    function field(ctx, text, value, x, top, maxWidth, valueSize, icon) {
      label(ctx, text, x, top, icon);
      // A placeholder is drawn lighter than a recorded value.
      const missing = value === 'Not recorded';
      fittedText(ctx, value, x, size => top + (icon ? 27 : 25.4) + size * .964, maxWidth, valueSize, missing ? 500 : 700, missing ? '#163322' : '#0f2c1c');
    }

    function wrapText(ctx, text, maxWidth) {
      const lines = [''];
      for (const word of String(text).split(/\s+/)) {
        const current = lines[lines.length - 1];
        const next = current ? current + ' ' + word : word;
        if (!current || ctx.measureText(next).width <= maxWidth) lines[lines.length - 1] = next;
        else lines.push(word);
      }
      return lines;
    }

    // A line to sign above, with the printed name and caption centred beneath it.
    // Returns the baseline for the caption, which follows the name's last line.
    function signatureName(ctx, name, middle, width) {
      for (let size = 16; size >= 12; size--) {
        ctx.font = `700 ${size}px Inter, Arial, sans-serif`;
        const lines = wrapText(ctx, name, width);
        if (lines.length <= 2 && lines.every(line => ctx.measureText(line).width <= width) && lines.length * size * 1.12 <= 32) {
          ctx.fillStyle = '#102f20';
          lines.forEach((line, index) => ctx.fillText(line, middle, 555 + size * .924 + index * size * 1.12));
          return 571 + lines.length * size * 1.12;
        }
      }
      throw new Error('The complete signature name exceeds the card space. Review the full name before printing or downloading.');
    }

    function signatureLine(ctx, left, right, name, caption) {
      const middle = (left + right) / 2;
      ctx.strokeStyle = '#0f2c1c'; ctx.lineWidth = 2;
      ctx.beginPath(); ctx.moveTo(left, 551); ctx.lineTo(right, 551); ctx.stroke();
      ctx.textAlign = 'center';
      const captionY = name ? signatureName(ctx, name, middle, right - left - 8) : 571;
      fittedText(ctx, caption, middle, captionY, right - left, 15, 600, '#163322', null, 11);
      ctx.textAlign = 'left';
    }

    // The signatory's stored signature, fitted whole into the space above its line and resting
    // just through it as a pen would. Multiply lets a white scan ground vanish into the card.
    function signatureImage(ctx, image, left, right) {
      const box = { x: left + 4, y: 500, width: right - left - 8, height: 59 };
      const scale = Math.min(box.width / image.naturalWidth, box.height / image.naturalHeight);
      const width = image.naturalWidth * scale, height = image.naturalHeight * scale;
      ctx.save(); ctx.globalCompositeOperation = 'multiply'; ctx.imageSmoothingQuality = 'high';
      ctx.drawImage(image, box.x + (box.width - width) / 2, box.y + box.height - height, width, height);
      ctx.restore();
    }

    // Classification pills matching the printed card; false when they need more
    // than one row, so the caller can fall back to a single fitted line.
    function sectorChips(ctx, tags, x, y, maxWidth) {
      ctx.font = '700 16px Inter, Arial, sans-serif';
      const widths = tags.map(tag => ctx.measureText(tag).width + 24);
      if (!tags.length || widths.reduce((sum, width) => sum + width, 0) + (tags.length - 1) * 8 > maxWidth) return false;
      tags.forEach((tag, index) => {
        roundRect(ctx, x, y, widths[index], 30, 15, '#1d5539');
        ctx.fillStyle = '#ffffff'; ctx.fillText(tag, x + 12, y + 20.8);
        x += widths[index] + 8;
      });
      return true;
    }

    // Wrap the complete name into two lines; never squeeze or ellipsize identity text.
    function identityText(ctx, text, x, y, width, height) {
      const value = String(text);
      // Most names fit one line: set those larger, on a fixed baseline 47.6 px below the box top.
      for (let size = 46; size >= 38; size--) {
        ctx.font = `800 ${size}px Inter, Arial, sans-serif`;
        if (ctx.measureText(value).width <= width) {
          ctx.fillStyle = '#102f20';
          ctx.fillText(value, x, y + 47.6);
          return;
        }
      }
      for (let size = 38; size >= 24; size--) {
        ctx.font = `800 ${size}px Inter, Arial, sans-serif`;
        const lines = [''];
        for (const word of value.split(/\s+/)) {
          const last = lines.length - 1;
          const next = lines[last] ? lines[last] + ' ' + word : word;
          if (ctx.measureText(next).width <= width) { lines[last] = next; continue; }
          if (lines[last]) lines.push('');
          for (const character of word) {
            const index = lines.length - 1;
            if (lines[index] && ctx.measureText(lines[index] + character).width > width) lines.push(character);
            else lines[index] += character;
          }
        }
        if (lines.length <= 2 && lines.length * size * 1.12 <= height && lines.every(line => ctx.measureText(line).width <= width)) {
          ctx.fillStyle = '#102f20';
          lines.forEach((line, index) => ctx.fillText(line, x, y + size * .924 + index * size * 1.12));
          return;
        }
      }
      throw new Error('The complete farmer name exceeds the card space. Review the name in the farmer profile before printing or downloading.');
    }

    function addressText(ctx, text, x, y, width, height) {
      let lines = [], size = 22;
      for (; size >= 14; size--) {
        ctx.font = '600 ' + size + 'px Inter, Arial, sans-serif';
        lines = [''];
        for (const word of String(text).split(/\s+/)) {
          const index = lines.length - 1;
          const next = lines[index] ? lines[index] + ' ' + word : word;
          if (ctx.measureText(next).width <= width) {
            lines[index] = next;
            continue;
          }
          if (lines[index]) lines.push('');
          for (const character of word) {
            const last = lines.length - 1;
            if (lines[last] && ctx.measureText(lines[last] + character).width > width) lines.push(character);
            else lines[last] += character;
          }
        }
        if (lines.length * size * 1.25 <= height && lines.every(line => ctx.measureText(line).width <= width)) break;
      }
      if (size < 14) throw new Error('The complete parcel addresses exceed the card space. Refer to the full address list on this page.');
      ctx.fillStyle = '#102f20';
      // y is the top of the text box; the first baseline follows the size that fitted.
      lines.forEach((line, index) => ctx.fillText(line, x, y + size * .989 + index * size * 1.25));
    }

    function issuerText(ctx, text, x, y, width, height, color) {
      if (!text) return;
      for (let size = 16; size >= 14; size--) {
        ctx.font = `600 ${size}px Inter, Arial, sans-serif`;
        const lines = [''];
        for (const character of text) {
          const last = lines.length - 1;
          if (ctx.measureText(lines[last] + character).width > width) {
            const boundary = lines[last].lastIndexOf(' ');
            if (boundary > 0) {
              const remainder = lines[last].slice(boundary + 1);
              lines[last] = lines[last].slice(0, boundary + 1);
              lines.push(remainder + character);
            } else lines.push(character);
          } else lines[last] += character;
        }
        if (lines.length * size * 1.25 <= height) {
          ctx.fillStyle = color || '#102f20';
          lines.forEach((line, index) => ctx.fillText(line, x, y + size * .989 + index * size * 1.25));
          return;
        }
      }
      throw new Error('The LGU office details exceed the card space. Shorten the details in Settings before downloading or printing.');
    }

    // The full issuer details remain on the printed sheet if card text is too long.
    function fitIssuerInfo() {
      document.querySelectorAll('.farmer-card-issuer-info').forEach(element => {
        if (!element.dataset.fullText) element.dataset.fullText = element.textContent;
        element.textContent = element.dataset.fullText;
        for (let size = 1.6; size >= 1.39; size -= .05) {
          element.style.fontSize = size + 'cqw';
          if (element.scrollHeight <= element.clientHeight + 1) return;
        }
        element.textContent = 'Full office details attached.';
        element.style.fontSize = '1.6cqw';
      });
    }
    const printedAddress = document.querySelector('.farmer-card-parcel-address>strong');
    // The cards are laid out at 1011 x 638 and scaled to their column, so text is measured at the
    // same size as print and the download whatever the window width.
    function scaleCards() {
      document.querySelectorAll('.farmer-id-card').forEach(card => {
        const width = card.parentElement.clientWidth;
        if (!width) return;
        card.style.setProperty('--card-scale', width / 1011);
        card.classList.add('is-scaled');
      });
    }
    const cardUnit = element => (element.closest('.farmer-id-card')?.clientWidth || 1011) / 1011;
    // Rendered lines, counted from their boxes: a height test alone lets a third line through.
    const lineCount = element => {
      const range = document.createRange();
      range.selectNodeContents(element);
      return new Set(Array.from(range.getClientRects(), rect => Math.round(rect.top))).size;
    };
    function fitCardValues() {
      let overflow = false;
      document.querySelectorAll('.farmer-card-signature strong, .farmer-card-signatory small').forEach(element => {
        element.dataset.cardFit = element.tagName === 'STRONG' ? '1.6' : '1.48';
        element.dataset.cardMin = element.tagName === 'STRONG' ? '1.18' : '1.08';
        if (element.tagName === 'STRONG') element.dataset.cardLines = '2';
      });
      // Same rule as identityText(): a name that fits one line is set at 46 to 38 px.
      const nameValue = document.querySelector('.farmer-card-field-name>strong');
      if (nameValue && nameValue.clientWidth) {
        nameValue.classList.add('is-one-line');
        let fits = false;
        for (let size = 46; size >= 38 && !fits; size--) {
          nameValue.style.fontSize = (size * 100 / 1011) + 'cqw';
          fits = nameValue.scrollWidth <= nameValue.clientWidth + 1;
        }
        if (!fits) nameValue.classList.remove('is-one-line');
      }
      document.querySelectorAll('[data-card-fit]').forEach(element => {
        if (element.classList.contains('is-one-line')) return;
        const start = Number(element.dataset.cardFit), minimum = Number(element.dataset.cardMin);
        for (let size = start; size >= minimum; size = Math.round((size - .05) * 100) / 100) {
          element.style.fontSize = size + 'cqw';
          // Signature names follow signatureName(): two lines within 32 px plus the 5 px accent padding.
          const roomy = element.closest('.farmer-card-signature') ? element.scrollHeight <= 37 * cardUnit(element) + .5 : element.scrollHeight <= element.clientHeight + 1;
          if (element.scrollWidth <= element.clientWidth + 1 && (!element.dataset.cardLines || (roomy && lineCount(element) <= Number(element.dataset.cardLines)))) return;
        }
        overflow = true;
      });
      document.getElementById('farmerCardLayoutNotice').hidden = !overflow;
    }
    scaleCards();
    fitCardValues();
    window.addEventListener('beforeprint', fitCardValues);
    // Inter can arrive after the first fit; every fitted block is measured again then.
    document.fonts?.ready.then(() => { fitCardValues(); fitIssuerInfo(); fitPrintedAddress(); });
    if (typeof ResizeObserver !== 'undefined') {
      const cardResize = new ResizeObserver(() => { scaleCards(); fitCardValues(); });
      document.querySelectorAll('.farmer-id-card').forEach(card => cardResize.observe(card.parentElement));
    }
    fitIssuerInfo();
    window.addEventListener('beforeprint', fitIssuerInfo);
    if (typeof ResizeObserver !== 'undefined') {
      const issuerHeader = document.querySelector('.farmer-card-issuer-header');
      if (issuerHeader) new ResizeObserver(fitIssuerInfo).observe(issuerHeader);
    }
    function fitPrintedAddress() {
      if (!printedAddress || !printedAddress.clientWidth) return;
      printedAddress.textContent = cardData.farmLocation;
      for (let size = 2.2; size >= 1.39; size -= .1) {
        printedAddress.style.fontSize = size + 'cqw';
        if (printedAddress.scrollHeight <= printedAddress.clientHeight + 1) return;
      }
      printedAddress.style.fontSize = '2.2cqw';
      printedAddress.textContent = 'Full parcel address list attached.';
    }
    fitPrintedAddress();
    if (typeof ResizeObserver !== 'undefined' && printedAddress) {
      new ResizeObserver(fitPrintedAddress).observe(printedAddress);
    }
    window.addEventListener('beforeprint', fitPrintedAddress);

    // The download draws the code square by square on whole pixels. Scaling the SVG instead left
    // each square 5.99 px wide and half a pixel off the grid, which blurred smaller copies.
    function drawQr(ctx, image, centreX, centreY, target) {
      try {
        const svg = atob(cardData.qrDataUri.split(',')[1]);
        const size = Number(svg.match(/viewBox="0 0 ([\d.]+)/)[1]);
        const block = Number(svg.match(/id="block" width="([\d.]+)"/)[1]);
        const cells = [...svg.matchAll(/<use x="([\d.]+)" y="([\d.]+)"/g)].map(match => [Number(match[1]), Number(match[2])]);
        const offset = Math.min(...cells.map(cell => cell[0]));
        const count = Math.round((Math.max(...cells.map(cell => cell[0])) - offset) / block) + 1;
        const module = Math.round(target * block / size);
        if (!cells.length || !(block > 0) || module < 4) throw new Error('unexpected QR image');
        // An even origin keeps the squares on whole pixels in a half-size copy too.
        const left = Math.round((centreX - count * module / 2) / 2) * 2, top = Math.round((centreY - count * module / 2) / 2) * 2;
        ctx.fillStyle = '#000000';
        cells.forEach(([x, y]) => ctx.fillRect(left + Math.round((x - offset) / block) * module, top + Math.round((y - offset) / block) * module, module, module));
      } catch (error) {
        ctx.save(); ctx.globalCompositeOperation = 'multiply'; ctx.imageSmoothingEnabled = false;
        ctx.drawImage(image, centreX - target / 2, centreY - target / 2, target, target); ctx.restore();
      }
    }

    async function renderFront() {
      await cardFont();
      const [photo, daLogo, background, frontArt, agricultureMark] = await Promise.all([
        loadImage(cardData.photoUrl), loadImage(cardData.daLogo), loadImage(cardData.background),
        loadImage(cardData.frontArt), loadImage(cardData.agricultureMark)
      ]);
      if (!daLogo || !background || !frontArt || !agricultureMark) throw new Error('The card artwork could not load. Reload this page before downloading the ID.');
      if (cardData.photoUrl && !photo) throw new Error('The farmer photo could not load. Reload this page before downloading or printing the ID.');
      const canvas = document.createElement('canvas');
      canvas.width = 1011; canvas.height = 638;
      const ctx = canvas.getContext('2d');
      ctx.beginPath(); ctx.roundRect(0, 0, 1011, 638, 37.5); ctx.clip();
      ctx.drawImage(background, 0, 0, 1011, 638);
      // The rule, separators and footer are shared with CSS and print.
      ctx.drawImage(frontArt, 0, 0, 1011, 638);
      // Multiply matches CSS: white image margins blend into the field artwork.
      ctx.save(); ctx.globalCompositeOperation = 'multiply';
      drawAgricultureMark(ctx, agricultureMark, 48, 26, 116, 116);
      // Contain the complete LGU seal instead of cropping non-square artwork.
      drawAgricultureMark(ctx, daLogo, 847, 26, 116, 116);
      ctx.restore();
      drawCardHeading(ctx);

      roundRect(ctx, 46, 186, 260, 346, 16, '#236344');
      roundRect(ctx, 48, 188, 256, 342, 14, '#ffffff');
      ctx.save(); ctx.beginPath(); ctx.roundRect(54, 194, 244, 330, 8); ctx.clip();
      if (photo) coverImage(ctx, photo, 54, 194, 244, 330);
      else {
        const shade = ctx.createLinearGradient(120, 188, 232, 530);
        shade.addColorStop(0, '#e6efd3'); shade.addColorStop(1, '#c6dbab');
        ctx.fillStyle = shade; ctx.fillRect(54, 194, 244, 330);
        ctx.textAlign = 'center';
        ctx.fillStyle = '#1d5539'; ctx.font = '700 84px Inter, Arial, sans-serif'; ctx.fillText(cardData.initials, 176, 374.5);
        ctx.fillStyle = '#163322'; ctx.font = '600 15px Inter, Arial, sans-serif'; ctx.fillText('Photo not recorded', 176, 412.5);
        ctx.textAlign = 'left';
      }
      ctx.restore();

      label(ctx, 'Full name', 336, 186);
      identityText(ctx, cardData.fullName, 336, 210.4, 627, 88);
      label(ctx, 'Registry ID ', 336, 304);
      const suffixX = 336 + ctx.measureText('Registry ID ').width;
      ctx.font = '500 17px Inter, Arial, sans-serif'; ctx.fillText('· system-generated', suffixX, 320.4);
      ctx.font = '700 32px Inter, Arial, sans-serif';
      const plate = Math.max(290, Math.min(627, ctx.measureText(cardData.farmerId).width + 36));
      roundRect(ctx, 336, 331, plate, 48, 9, '#1d5539');
      ctx.textAlign = 'center'; fittedText(ctx, cardData.farmerId, 336 + plate / 2, 366.6, 591, 32, 700, '#ffffff'); ctx.textAlign = 'left';
      field(ctx, 'RSBSA number', cardData.rsbsa, 336, 404, 290, 24);
      field(ctx, 'FFRS number', cardData.ffrs, 640, 404, 323, 24);
      field(ctx, 'Registry municipality', cardData.municipality, 336, 482, 290, 22);
      field(ctx, 'Declared farm area', cardData.area, 640, 482, 166, 22);
      field(ctx, 'Mapped parcels', cardData.plotCount+' parcel'+(cardData.plotCount === 1 ? '' : 's'), 826, 482, 137, 22);

      drawIcon(ctx, 'sprout', 48, 583, 26, '#f9e29a', 2.5);
      ctx.fillStyle = '#fff'; ctx.font = '700 19px Inter, Arial, sans-serif'; ctx.fillText('Registered farmer', 83, 603);
      ctx.textAlign = 'right'; ctx.font = '700 22px Inter, Arial, sans-serif'; ctx.fillText(cardData.issued, 963, 604);
      const dateWidth = ctx.measureText(cardData.issued).width;
      ctx.fillStyle = '#f9e29a'; ctx.font = '600 17px Inter, Arial, sans-serif'; ctx.fillText('Date registered', 963 - dateWidth - 10, 604);
      ctx.textAlign = 'left';
      return canvas;
    }

    async function renderBack() {
      await cardFont();
      const [qrImage, background, backArt, signature, issuerLogo] = await Promise.all([
        loadImage(cardData.qrDataUri), loadImage(cardData.background), loadImage(cardData.backArt), loadImage(cardData.signatory?.signature),
        loadImage(cardData.daLogo)
      ]);
      if (!qrImage || !background || !backArt || !issuerLogo) throw new Error('The card artwork or QR code could not load. Reload this page before downloading the ID.');
      if (cardData.signatory?.signature && !signature) throw new Error("The signatory's signature could not load. Reload this page before downloading or printing the ID.");
      const canvas = document.createElement('canvas');
      canvas.width = 1011; canvas.height = 638;
      const ctx = canvas.getContext('2d');
      ctx.beginPath(); ctx.roundRect(0, 0, 1011, 638, 37.5); ctx.clip();
      ctx.drawImage(background, 0, 0, 1011, 638);
      // The green office band, separators and base line are shared with CSS and print.
      ctx.drawImage(backArt, 0, 0, 1011, 638);
      ctx.fillStyle = '#f9e29a'; ctx.font = '600 17px Inter, Arial, sans-serif';
      ctx.fillText('Issuing agriculture office', 144, 44.4);
      ctx.fillText('Help & record updates', 626, 44.4);
      // The issuing office's logo on a cream tile, so a seal with a white ground reads on the green band.
      roundRect(ctx, 48, 24, 80, 80, 14, '#e6bf47');
      roundRect(ctx, 50, 26, 76, 76, 12, '#fbfaec');
      ctx.save(); ctx.globalCompositeOperation = 'multiply';
      drawAgricultureMark(ctx, issuerLogo, 55, 31, 66, 66);
      ctx.restore();
      issuerText(ctx, cardData.issuerSummary, 144, 52.4, 434, 62, '#ffffff');
      issuerText(ctx, cardData.issuerContact, 626, 52.4, 337, 62, '#ffffff');

      field(ctx, 'Contact number', cardData.contact, 48, 142, 472, 25, 'phone');
      label(ctx, 'Farm location · Parcel address', 48, 224, 'pin');
      addressText(ctx, cardData.farmLocation, 48, 251, 472, 84);
      field(ctx, 'Ecosystem', cardData.ecosystem, 48, 359, 472, 25, 'sprout');
      label(ctx, 'Sector classifications', 48, 441, 'people');
      if (!sectorChips(ctx, cardData.sectors, 48, 469, 472)) {
        const none = !cardData.sectors.length;
        fittedText(ctx, none ? 'None recorded' : cardData.sectors.join(' · '), 48, 491.3, 472, 20, none ? 500 : 600, none ? '#163322' : '#0f2c1c');
      }

      // A uniform cream quiet zone keeps the code scannable; its modules are never recolored.
      roundRect(ctx, 621.5, 139, 290, 290, 19, '#236344');
      roundRect(ctx, 624.5, 142, 284, 284, 16, '#fbfaec');
      drawQr(ctx, qrImage, 766.5, 284, 260);
      ctx.textAlign = 'center';
      ctx.fillStyle = '#0f2c1c'; ctx.font = '700 20px Inter, Arial, sans-serif'; ctx.fillText('Scan to view the land map', 766.5, 456.3);
      ctx.fillStyle = '#163322'; ctx.font = '600 15px Inter, Arial, sans-serif';
      cardData.helpLines.forEach((line, index) => fittedText(ctx, line, 766.5, 478.5 + index * 18, 393, 15, 600, '#163322', null, 13));
      ctx.textAlign = 'left';
      // The registry ID once more, reading bottom to top beside the code.
      ctx.save(); ctx.translate(937, 284); ctx.rotate(-Math.PI / 2); ctx.textAlign = 'center';
      fittedText(ctx, cardData.farmerId, 0, 7.3, 270, 20, 700, '#1d5539', null, 14);
      ctx.restore();

      // The cardholder signs in ink above the left line after printing. The office signatory is on
      // the right when one is configured, with the stored signature if the LGU uploaded one;
      // otherwise that line is signed in ink too. The notice sits between.
      signatureLine(ctx, 48, 326, cardData.holderName, "Cardholder's signature");
      if (cardData.signatory) signatureLine(ctx, 699, 963, cardData.signatory.name, cardData.signatory.title);
      if (signature) signatureImage(ctx, signature, 699, 963);
      const notesLeft = 350, notesRight = cardData.signatory ? 675 : 963, notesMid = (notesLeft + notesRight) / 2;
      ctx.font = '600 15px Inter, Arial, sans-serif';
      const notice = wrapText(ctx, 'Local agriculture registry card — not a substitute for a Philippine national government ID.', notesRight - notesLeft);
      ctx.textAlign = 'center'; ctx.fillStyle = '#0f2c1c';
      notice.forEach((line, index) => ctx.fillText(line, notesMid, 564 + index * 17));
      ctx.textAlign = 'left';
      return canvas;
    }

    function downloadCanvas(canvas, side) {
      canvas.toBlob(blob => {
        if (!blob) return;
        const link = document.createElement('a');
        const objectUrl = URL.createObjectURL(blob);
        link.href = objectUrl;
        link.download = cardData.farmerId + '_' + side + '.png';
        document.body.appendChild(link); link.click(); link.remove();
        setTimeout(() => URL.revokeObjectURL(objectUrl), 1500);
      }, 'image/png', 1);
    }

    const digitalDialog = document.getElementById('farmerDigitalIdDialog');
    const qrDialog = document.getElementById('farmerQrDialog');
    const digitalImage = document.getElementById('farmerDigitalCardImage');
    const digitalFrame = document.getElementById('farmerDigitalCardFrame');
    const digitalLoading = document.getElementById('farmerDigitalLoading');
    const digitalStatus = document.getElementById('farmerDigitalSideStatus');
    const digitalDownloadButton = document.getElementById('farmerDigitalDownload');
    const digitalPreviewCache = {};
    let digitalSide = 'front';
    let digitalRequest = 0;

    async function digitalPreview(side) {
      if (!digitalPreviewCache[side]) {
        digitalPreviewCache[side] = (side === 'back' ? renderBack() : renderFront())
          .then(canvas => canvas.toDataURL('image/png', 1))
          .catch(error => { delete digitalPreviewCache[side]; throw error; });
      }
      return digitalPreviewCache[side];
    }

    function updateDigitalControls(side) {
      document.querySelectorAll('[data-digital-side]').forEach(button => {
        const isActive = button.dataset.digitalSide === side;
        button.classList.toggle('is-active', isActive);
        button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
      });
      digitalStatus.textContent = side === 'front' ? 'Showing the front' : 'Showing the back with the QR code';
      digitalDownloadButton.textContent = side === 'front' ? 'Download front' : 'Download back';
      digitalImage.alt = `${side === 'front' ? 'Front' : 'Back'} of ${cardData.fullName}'s farmer registry card`;
    }

    async function showDigitalSide(side) {
      const request = ++digitalRequest;
      digitalSide = side === 'back' ? 'back' : 'front';
      updateDigitalControls(digitalSide);
      digitalFrame.classList.add('is-changing');
      digitalImage.classList.remove('is-ready');
      digitalLoading.hidden = false;
      digitalLoading.textContent = 'Preparing card…';
      digitalFrame.setAttribute('aria-busy', 'true');

      try {
        const preview = await digitalPreview(digitalSide);
        if (request !== digitalRequest) return;
        digitalImage.src = preview;
        digitalLoading.hidden = true;
        digitalFrame.setAttribute('aria-busy', 'false');
        requestAnimationFrame(() => {
          if (request !== digitalRequest) return;
          digitalFrame.classList.remove('is-changing');
          digitalImage.classList.add('is-ready');
        });
      } catch (error) {
        if (request !== digitalRequest) return;
        digitalLoading.hidden = false;
        digitalLoading.textContent = error.message || 'The digital card could not be prepared.';
        digitalFrame.classList.remove('is-changing');
        digitalFrame.setAttribute('aria-busy', 'false');
        console.error('Digital farmer ID preview failed.', error);
      }
    }

    function openDigitalId(side) {
      if (!digitalDialog || typeof digitalDialog.showModal !== 'function') return;
      if (!digitalDialog.open) digitalDialog.showModal();
      showDigitalSide(side || 'front');
    }

    document.getElementById('openFarmerDigitalId')?.addEventListener('click', () => openDigitalId('front'));
    document.querySelectorAll('[data-close-digital-id]').forEach(button => {
      button.addEventListener('click', () => digitalDialog.close());
    });
    document.querySelectorAll('[data-digital-side]').forEach(button => {
      button.addEventListener('click', () => showDigitalSide(button.dataset.digitalSide));
    });
    // Tapping the card turns it over, like a card in the hand. The buttons below do the same for keyboards.
    digitalFrame.addEventListener('click', () => showDigitalSide(digitalSide === 'front' ? 'back' : 'front'));
    digitalDownloadButton?.addEventListener('click', async event => {
      const button = event.currentTarget;
      const originalLabel = button.textContent;
      button.disabled = true;
      button.textContent = 'Preparing…';
      try {
        downloadCanvas(digitalSide === 'back' ? await renderBack() : await renderFront(), digitalSide);
      } catch (error) {
        alert(error.message);
      } finally {
        button.disabled = false;
        button.textContent = originalLabel;
      }
    });
    // Tall phones in portrait can turn the card sideways to show it about a quarter larger.
    const digitalTurn = document.getElementById('farmerDigitalCardTurn');
    const digitalRotate = document.getElementById('farmerDigitalRotate');
    function rotateDigitalCard(on) {
      digitalTurn.classList.toggle('is-rotated', on);
      digitalRotate.setAttribute('aria-pressed', on ? 'true' : 'false');
      digitalRotate.textContent = on ? 'Upright card' : 'Rotate card';
    }
    digitalRotate?.addEventListener('click', () => rotateDigitalCard(!digitalTurn.classList.contains('is-rotated')));
    digitalDialog?.addEventListener('close', () => rotateDigitalCard(false));
    document.getElementById('farmerDigitalEnlargeQr')?.addEventListener('click', () => {
      if (!qrDialog.open) qrDialog.showModal();
    });
    document.querySelectorAll('[data-close-qr]').forEach(button => {
      button.addEventListener('click', () => qrDialog.close());
    });
    [digitalDialog, qrDialog].forEach(dialog => {
      dialog?.addEventListener('click', event => {
        if (event.target === dialog) dialog.close();
      });
    });

    document.getElementById('printFarmerCard')?.addEventListener('click', async event => {
      const button = event.currentTarget; button.disabled = true;
      try { await Promise.all([renderFront(), renderBack()]); window.print(); }
      catch (error) { alert(error.message); }
      finally { button.disabled = false; }
    });
    document.getElementById('downloadFarmerCardFront')?.addEventListener('click', async event => {
      const button = event.currentTarget; button.disabled = true; button.textContent = 'Preparing…';
      try { downloadCanvas(await renderFront(), 'front'); } catch (error) { alert(error.message); } finally { button.disabled = false; button.textContent = 'Download front'; }
    });
    document.getElementById('downloadFarmerCardBack')?.addEventListener('click', async event => {
      const button = event.currentTarget; button.disabled = true; button.textContent = 'Preparing…';
      try { downloadCanvas(await renderBack(), 'back'); } catch (error) { alert(error.message); } finally { button.disabled = false; button.textContent = 'Download back'; }
    });
    window.__renderFarmerIdCard = side => side === 'back' ? renderBack() : renderFront();

    const requestedSide = new URLSearchParams(window.location.search).get('side');
    // Both sides are already on the page; open the full view only when a link asks for a side.
    if (requestedSide) requestAnimationFrame(() => openDigitalId(requestedSide === 'back' ? 'back' : 'front'));
  });
</script>
@endpush
