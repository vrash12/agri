{{-- resources/views/layouts/app.blade.php --}}
@php
  $showOfficeAssistant = config('assistant.enabled') && auth()->check() && auth()->user()->can('use', \App\Modules\Assistant\Application\OfficeAssistant::class);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'LGU Agriculture Information and GIS Management System') | AgriLGU</title>
  @auth
    <script src="{{ asset('js/session-history.js') }}?v={{ filemtime(public_path('js/session-history.js')) }}"></script>
  @endauth

  @include('partials.design-tokens')

  <!-- DataTables -->
  {!! \App\Support\Cdn::style('datatables_css') !!}

  <!-- Tom Select -->
  {!! \App\Support\Cdn::style('tom_select_css') !!}

  <style>
    :root{
      --bg1:#f6fff4;
      --bg2:#fffbe6;
      --card:#ffffff;
      --text:#0f172a;
      --muted:#64748b;
      --border:#e5e7eb;

      --green:#166534;
      --green2:#22c55e;
      --yellow:#facc15;
      --yellow2:#fde68a;

      --shadow: 0 14px 40px rgba(2,6,23,.10);
      --radius: 18px;

      --dangerBg:#fef2f2;
      --dangerText:#991b1b;
      --dangerBorder:#fecaca;

      --successBg:#ecfdf5;
      --successText:#065f46;
      --successBorder:#a7f3d0;

      --focus: rgba(34,197,94,.20);

      --sidebarW: 280px;
      --sidebarCollapsedW: 82px; /* compact ChatGPT-style icon rail */
      --navBtnSize: 44px;       /* button size */
    }

    *{ box-sizing: border-box; }
    body{
      margin:0;
      color: var(--text);
      background:
        radial-gradient(900px 450px at 15% 10%, var(--yellow2) 0%, transparent 55%),
        radial-gradient(900px 450px at 80% 20%, rgba(34,197,94,.18) 0%, transparent 55%),
        linear-gradient(135deg, var(--bg1), var(--bg2));
      min-height: 100vh;
    }

    /* =========================================================
       APP SHELL
       ========================================================= */
    .app-shell{
      display:flex;
      min-height: 100vh;
    }

    /* =========================================================
       SIDEBAR (normal)
       ========================================================= */
    .sidebar{
      width: var(--sidebarW);
      background: #fff;
      border-right: 1px solid var(--border);
      position: fixed;
      top: 0;
      left: 0;
      bottom: 0;
      z-index: 70;
      overflow: auto;
      transition: width .18s ease, transform .18s ease, background .18s ease, border-color .18s ease;
    }
    .sidebar::before{
      content:"";
      display:block;
      height: 6px;
      background: linear-gradient(90deg, var(--green2), var(--yellow));
    }
    .sidebar-inner{ padding: 14px 14px 18px; }

    /* =========================================================
       COLLAPSED = COMPACT ICON RAIL
       The sidebar remains visible, but labels and secondary text disappear.
       ========================================================= */
    body.nav-collapsed .sidebar{
      width: var(--sidebarCollapsedW);
      background: #fff;
      border-right-color: var(--border);
      overflow: visible;
    }
    body.nav-collapsed .sidebar::before{
      display:block;
      height:4px;
    }
    body.nav-collapsed .sidebar-inner{
      width: auto;
      min-height:100%;
      padding: 12px 10px 14px;
    }
    body.nav-collapsed .hide-when-collapsed{
      display:none !important;
    }

    /* =========================================================
       SIDEBAR TOP AREA
       ========================================================= */
    .sidebar-inner{
      display:flex;
      flex-direction:column;
      min-height:100%;
    }

    .sidebar-topbar{
      position: relative;
      margin-bottom: 12px;
      flex:0 0 auto;
    }

    .brand{
      display:flex;
      align-items:center;
      gap: 10px;
      min-height:58px;
      padding: 10px 54px 10px 10px;
      border: 1px solid var(--border);
      border-radius: 16px;
      background: #fff;
      box-shadow: 0 10px 26px rgba(2,6,23,.06);
      overflow: hidden;
    }
    .brand img{
      width: 34px;
      height: 34px;
      object-fit: contain;
      background:#fff;
      border: 1px solid rgba(0,0,0,.08);
      border-radius: 12px;
      padding: 3px;
      flex: 0 0 auto;
    }
    .brand-text{ min-width:0; }
    .brand-title{
      font-weight: 900;
      font-size: 12px;
      line-height: 1.2;
      white-space:normal;
      overflow:hidden;
      display:-webkit-box;
      -webkit-box-orient:vertical;
      -webkit-line-clamp:2;
    }
    .brand-sub{
      margin-top:3px;
      font-size: 10px;
      color: var(--muted);
      white-space:nowrap;
      overflow:hidden;
      text-overflow:ellipsis;
    }

    .rail-brand{
      display:none;
      width:52px;
      height:52px;
      margin:0 auto;
      padding:7px;
      border:0;
      border-radius:14px;
      background:transparent;
      cursor:pointer;
      transition:background .15s ease, transform .15s ease;
    }
    .rail-brand:hover{
      background:#f1f5f9;
      transform:translateY(-1px);
    }
    .rail-brand img{
      display:block;
      width:38px;
      height:38px;
      object-fit:contain;
      border-radius:12px;
      background:#fff;
      border:1px solid rgba(2,6,23,.08);
      padding:3px;
    }

    .nav-hide-btn{
      position:absolute;
      top: 7px;
      right: 7px;
      width: 42px;
      height: 42px;
      border-radius: 13px;
      border: 1px solid rgba(2,6,23,.10);
      background: #fff;
      display:flex;
      align-items:center;
      justify-content:center;
      cursor:pointer;
      color:#0b1220;
      box-shadow: 0 8px 20px rgba(2,6,23,.10);
      transition: transform .10s ease, background .12s ease, border-color .12s ease, box-shadow .12s ease;
      z-index: 200;
    }
    .nav-hide-btn:hover{
      background: #f8fafc;
      transform: translateY(-1px);
    }
    .nav-hide-btn:focus,
    .rail-brand:focus{
      outline: none;
      border-color: rgba(34,197,94,.65);
      box-shadow: 0 0 0 4px var(--focus);
    }
    .nav-hide-btn svg{
      width: 18px;
      height: 18px;
      stroke: currentColor;
      fill: none;
      stroke-width: 2;
      stroke-linecap: round;
      stroke-linejoin: round;
    }

    body.nav-collapsed .brand,
    body.nav-collapsed .nav-hide-btn{
      display:none;
    }
    body.nav-collapsed .rail-brand{
      display:flex;
      align-items:center;
      justify-content:center;
    }

    /* =========================================================
       NAV LINKS
       ========================================================= */
    .nav-section{ margin-top: 10px; }
    .nav-title{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:8px;
      font-size: 10px;
      font-weight: 900;
      color: var(--muted);
      padding: 7px 10px;
      text-transform: uppercase;
      letter-spacing: .08em;
    }
    .nav-title small{display:grid;place-items:center;min-width:20px;height:18px;padding:0 5px;border-radius:999px;color:#607067;background:#f0f4f1;font-size:8px;letter-spacing:0}
    .navlinks{
      display:flex;
      flex-direction: column;
      gap: 6px;
      padding: 0 2px;
    }

    .link{
      text-decoration:none;
      color:#0b1220;
      font-weight: 900;
      font-size: 12px;
      min-height:58px;
      padding: 8px 10px;
      border-radius: 14px;
      border: 1px solid var(--border);
      background: #fff;
      display:flex;
      align-items:center;
      justify-content:flex-start;
      white-space: nowrap;
      gap: 8px;
      position: relative;
      transition: transform .15s ease, background .15s ease, border-color .15s ease, box-shadow .15s ease;
      overflow: hidden;
    }
    .link:hover{
      border-color:#cbd9d0;
      background:#f8fbf9;
      transform: translateX(2px);
      box-shadow: 0 8px 20px rgba(2,6,23,.07);
    }
    .link:focus-visible{outline:none;border-color:#4d9a68;box-shadow:0 0 0 4px rgba(34,197,94,.14)}

    .nav-ico{
      width: 34px;
      height: 34px;
      border-radius: 12px;
      border: 1px solid rgba(2,6,23,.08);
      background: rgba(2,6,23,.03);
      display:flex;
      align-items:center;
      justify-content:center;
      flex: 0 0 auto;
      transition: transform .18s ease, background .18s ease, border-color .18s ease;
      color:#0b1220;
    }
    .nav-ico svg{
      width: 18px;
      height: 18px;
      stroke: currentColor;
      fill: none;
      stroke-width: 2;
      stroke-linecap: round;
      stroke-linejoin: round;
      opacity: .95;
    }

    .nav-copy{
      display:grid;
      flex: 1;
      min-width: 0;
      gap:2px;
    }
    .link .nav-text{
      display:block;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .nav-description{display:block;overflow:hidden;color:#77847c;font-size:9px;font-weight:650;line-height:1.2;text-overflow:ellipsis;white-space:nowrap}
    .nav-badge{flex:0 0 auto;padding:3px 5px;border-radius:999px;color:#17643a;background:#e7f4eb;font-size:7px;font-weight:950;letter-spacing:.03em;text-transform:uppercase}
    .nav-arrow{display:grid;place-items:center;flex:0 0 auto;width:14px;color:#98a39c;font-size:18px;font-weight:500;transition:transform .15s ease,color .15s ease}
    .nav-badge + .nav-arrow{display:none}
    .nav-count{flex:0 0 auto;min-width:20px;height:20px;padding:0 6px;border-radius:999px;display:inline-flex;align-items:center;justify-content:center;color:#fff;background:#c2410c;font-size:11px;font-weight:800;line-height:1}
    .nav-count[hidden]{display:none!important}
    .nav-count:not([hidden]) + .nav-arrow{display:none}
    body.nav-collapsed .link:has(.nav-count){position:relative}
    body.nav-collapsed .nav-count{position:absolute;top:1px;right:1px;min-width:16px;height:16px;padding:0 4px;font-size:9px}
    .farmer-message-toast{position:fixed;top:18px;right:18px;z-index:1400;display:flex;flex-wrap:wrap;align-items:center;gap:8px 12px;max-width:min(420px,calc(100vw - 36px));padding:12px 14px;border:1px solid #f3c9a8;border-radius:12px;background:#fff7ed;color:#7a2e0e;box-shadow:0 10px 28px rgba(20,40,27,.18);font-size:14px}
    .farmer-message-toast[hidden]{display:none}
    .farmer-message-toast a{color:#9a3412;font-weight:800}
    .farmer-message-toast button{margin-left:auto;border:0;background:transparent;color:#7a2e0e;font:inherit;font-weight:700;text-decoration:underline;cursor:pointer}
    .link:hover .nav-arrow{color:#17643a;transform:translateX(2px)}
    .nav-tooltip{display:none}
    .link::before{
      content:"";
      position:absolute;
      left: 0;
      top: 8px;
      bottom: 8px;
      width: 4px;
      border-radius: 999px;
      background: transparent;
      transition: background .18s ease, transform .18s ease;
      transform: scaleY(.35);
      transform-origin: center;
    }

    .link.is-active{
      border-color: rgba(34,197,94,.28);
      background: rgba(34,197,94,.12);
      color: var(--green);
      box-shadow: 0 14px 38px rgba(2,6,23,.10);
    }
    .link.is-active::before{
      background: linear-gradient(180deg, var(--green2), var(--yellow));
      transform: scaleY(1);
    }
    .link.is-active .nav-ico{
      background: rgba(34,197,94,.12);
      border-color: rgba(34,197,94,.28);
      transform: scale(1.04);
      animation: navPulse 1.6s ease-in-out infinite;
      color: var(--green);
    }
    @keyframes navPulse{
      0%, 100% { box-shadow: 0 0 0 0 rgba(34,197,94,.00); }
      50%      { box-shadow: 0 0 0 8px rgba(34,197,94,.10); }
    }


    .sidebar-content{
      display:flex;
      flex:1;
      min-height:0;
      flex-direction:column;
    }

    .sidebar-nav-scroll{
      flex:1;
      min-height:0;
      overflow-y:auto;
      overflow-x:visible;
      scrollbar-width:thin;
      scrollbar-color:#cbd5e1 transparent;
    }

    body.nav-collapsed .sidebar-content{
      align-items:stretch;
    }
    body.nav-collapsed .sidebar-nav-scroll{
      overflow-y:auto;
      overflow-x:visible;
    }
    body.nav-collapsed .nav-section{
      margin-top:8px;
    }
    body.nav-collapsed .nav-title,
    body.nav-collapsed .nav-copy,
    body.nav-collapsed .nav-badge,
    body.nav-collapsed .nav-arrow,
    body.nav-collapsed .user-meta,
    body.nav-collapsed .logout-text{
      display:none !important;
    }
    body.nav-collapsed .navlinks{
      gap:4px;
      padding:0;
    }
    body.nav-collapsed .link{
      width:52px;
      min-height:48px;
      margin:0 auto;
      padding:3px;
      justify-content:center;
      gap:0;
      overflow:visible;
      border-color:transparent;
      border-radius:13px;
      background:transparent;
      box-shadow:none;
    }
    body.nav-collapsed .link:hover{
      transform:none;
      background:#f1f5f9;
      border-color:transparent;
      box-shadow:none;
    }
    body.nav-collapsed .link::before{
      left:-7px;
      top:11px;
      bottom:11px;
      width:3px;
    }
    body.nav-collapsed .nav-ico{
      width:42px;
      height:42px;
      border:0;
      border-radius:12px;
      background:transparent;
    }
    body.nav-collapsed .link.is-active{
      border-color:transparent;
      background:#ecfdf5;
      color:var(--green);
      box-shadow:none;
    }
    body.nav-collapsed .link.is-active .nav-ico{
      border:0;
      background:transparent;
      transform:none;
      animation:none;
    }
    body.nav-collapsed .link:hover .nav-tooltip,
    body.nav-collapsed .link:focus-visible .nav-tooltip{
      position:absolute;z-index:500;left:58px;top:50%;display:block;width:max-content;
      max-width:210px;padding:7px 9px;transform:translateY(-50%);border:1px solid #d8e2db;
      border-radius:8px;color:#fff;background:#17211b;box-shadow:0 10px 25px rgba(2,6,23,.18);
      font-size:9px;font-weight:800;pointer-events:none;
    }

    @media (prefers-reduced-motion: reduce){
      .link, .nav-ico{ transition:none; }
      .link.is-active .nav-ico{ animation:none; }
      .link:hover{ transform:none; }
    }

    .userpill{
      display:flex;
      align-items:center;
      gap:10px;
      min-height:54px;
      padding:8px 10px;
      border-radius:15px;
      border:1px solid var(--border);
      background:#fff;
      margin-top:12px;
      overflow:hidden;
    }
    .user-avatar{
      width:36px;
      height:36px;
      display:flex;
      align-items:center;
      justify-content:center;
      flex:0 0 auto;
      border-radius:12px;
      color:#fff;
      background:linear-gradient(135deg, var(--green2), var(--green));
      font-size:13px;
      font-weight:900;
    }
    .user-meta{
      min-width:0;
      flex:1;
    }
    .user-name{
      overflow:hidden;
      text-overflow:ellipsis;
      white-space:nowrap;
      color:#0f172a;
      font-size:12px;
      font-weight:900;
    }
    .user-role{
      margin-top:3px;
      overflow:hidden;
      text-overflow:ellipsis;
      white-space:nowrap;
      color:var(--muted);
      font-size:10px;
      font-weight:700;
    }

    body.nav-collapsed .userpill{
      width:52px;
      min-height:48px;
      margin:10px auto 0;
      padding:6px;
      justify-content:center;
      border-color:transparent;
      background:transparent;
    }
    body.nav-collapsed .user-avatar{
      width:40px;
      height:40px;
    }

    .sidebar-footer{
      flex:0 0 auto;
      padding-top:8px;
    }

    .logout-btn{
      width:100%;
      min-height:44px;
      display:flex;
      align-items:center;
      justify-content:center;
      gap:9px;
      margin-top:8px;
      border:1px solid rgba(239,68,68,.20);
      background:#fff;
      color:#b91c1c;
      font-weight:900;
      padding:9px 12px;
      border-radius:13px;
      cursor:pointer;
      white-space:nowrap;
    }
    .logout-btn:hover{ background:#fef2f2; }
    .logout-icon{
      width:20px;
      height:20px;
      display:flex;
      align-items:center;
      justify-content:center;
      flex:0 0 auto;
    }
    .logout-icon svg{
      width:18px;
      height:18px;
      fill:none;
      stroke:currentColor;
      stroke-width:2;
      stroke-linecap:round;
      stroke-linejoin:round;
    }
    body.nav-collapsed .logout-btn{
      width:52px;
      height:48px;
      min-height:48px;
      margin:6px auto 0;
      padding:0;
      border-color:transparent;
      background:transparent;
    }
    body.nav-collapsed .logout-btn:hover{
      background:#fef2f2;
    }

    /* =========================================================
       MAIN
       ========================================================= */
    .main{
      flex: 1;
      margin-left: var(--sidebarW);
      min-width: 0;
      transition: margin-left .18s ease;
    }
    body.nav-collapsed .main{
      margin-left: var(--sidebarCollapsedW);
    }

.container{
  max-width: 2360px;
  margin: 0 auto;
  padding: 18px 10px 40px;
}
    /* MOBILE TOP BAR + DRAWER */
    .mobilebar{
      display:none;
      position: sticky;
      top: 0;
      z-index: 60;
      background: rgba(255,255,255,.85);
      backdrop-filter: blur(8px);
      border-bottom: 1px solid var(--border);
    }
    .mobilebar::before{
      content:"";
      display:block;
      height: 6px;
      background: linear-gradient(90deg, var(--green2), var(--yellow));
    }
    .mobilebar-inner{
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap: 10px;
      padding: 10px 12px;
      max-width: 1520px;
      margin: 0 auto;
    }
    .menu-btn{
      display:inline-flex;
      align-items:center;
      gap:8px;
      border: 1px solid var(--border);
      background:#fff;
      border-radius: 14px;
      padding: 10px 12px;
      cursor:pointer;
      font-weight: 900;
      font-size: 13px;
      color:#0b1220;
    }
    .menu-btn:focus{
      outline: none;
      border-color: rgba(34,197,94,.65);
      box-shadow: 0 0 0 4px var(--focus);
    }
    .mobilebar-title{
      font-weight: 900;
      font-size: 13px;
      color:#0b1220;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .overlay{
      display:none;
      position: fixed;
      inset: 0;
      background: rgba(2,6,23,.45);
      z-index: 69;
    }

    /* Responsive behavior */
    @media (max-width: 900px){
      /* Mobile always uses the full-width drawer. */
      body.nav-collapsed .sidebar{
        width:min(310px, calc(100vw - 32px));
        background:#fff;
        border-right-color: var(--border);
        overflow:auto;
      }
      body.nav-collapsed .sidebar::before{ display:block; }
      body.nav-collapsed .sidebar-inner{ padding:14px 14px 18px; width:auto; }
      body.nav-collapsed .brand{ display:flex; }
      body.nav-collapsed .nav-hide-btn{ display:flex; }
      body.nav-collapsed .rail-brand{ display:none; }
      body.nav-collapsed .nav-title,
      body.nav-collapsed .nav-text,
      body.nav-collapsed .user-meta,
      body.nav-collapsed .logout-text{ display:block !important; }
      body.nav-collapsed .link,
      body.nav-collapsed .userpill,
      body.nav-collapsed .logout-btn{
        width:auto;
        margin-left:0;
        margin-right:0;
      }
      body.nav-collapsed .link{
        min-height:48px;
        padding:8px 10px;
        justify-content:flex-start;
        gap:10px;
        border-color:var(--border);
        background:#fff;
      }
      body.nav-collapsed .nav-ico{
        width:34px;
        height:34px;
        border:1px solid rgba(2,6,23,.08);
        background:rgba(2,6,23,.03);
      }
      body.nav-collapsed .nav-copy{display:grid!important}
      body.nav-collapsed .nav-description{display:block!important}
      body.nav-collapsed .nav-badge{display:inline-flex!important}
      body.nav-collapsed .nav-arrow{display:grid!important}
      body.nav-collapsed .nav-tooltip{display:none!important}

      .sidebar{
        transform: translateX(-102%);
        transition: transform .18s ease;
        width:min(310px, calc(100vw - 32px));
      }
      body.sidebar-open .sidebar{ transform: translateX(0); }
      .overlay{ display:none; }
      body.sidebar-open .overlay{ display:block; }
      .main{ margin-left: 0; }
      .mobilebar{ display:block; }
    }

    /* Flash */
    .flash-success{
      margin: 14px 0;
      border: 1px solid var(--successBorder);
      background: var(--successBg);
      color: var(--successText);
      padding: 10px 12px;
      border-radius: 14px;
      font-weight: 500;
      font-size: 13px;
    }

    .flash-error{
      margin: 14px 0;
      border: 1px solid var(--dangerBorder);
      background: var(--dangerBg);
      color: var(--dangerText);
      padding: 10px 12px;
      border-radius: 14px;
      font-weight: 700;
      font-size: 13px;
    }

    .idle-session-warning{
      position: fixed;
      right: 20px;
      bottom: 20px;
      z-index: 120;
      width: min(360px, calc(100vw - 32px));
      padding: 14px 16px;
      border: 1px solid #fbbf24;
      border-radius: 16px;
      background: #fffbeb;
      color: #78350f;
      box-shadow: 0 18px 45px rgba(120,53,15,.18);
    }

    .idle-session-warning[hidden]{ display:none; }
    .idle-session-warning strong{
      display:block;
      margin-bottom:4px;
      font-size:14px;
    }
    .idle-session-warning span{
      display:block;
      font-size:12px;
      line-height:1.45;
    }

    /* ===== Core UI ===== */
    .card{
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      box-shadow: var(--shadow);
      overflow: hidden;
    }

    .card-header{
      padding: 16px;
      display:flex;
      align-items:flex-start;
      justify-content:space-between;
      gap: 14px;
      flex-wrap: wrap;
      border-bottom: 1px solid var(--border);
      background: #fff;
    }

    .h1{
      margin: 0;
      font-size: 22px;
      font-weight: 900;
      letter-spacing: -0.2px;
    }
    .p{
      margin: 6px 0 0;
      color: var(--muted);
      font-size: 13px;
      line-height: 1.45;
    }

    .grid{ display:grid; gap: 12px; }
    .grid-3{ grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .col-span-3{ grid-column: span 3 / span 3; }

    @media (max-width: 900px){
      .grid-3{ grid-template-columns: 1fr; }
      .col-span-3{ grid-column: span 1 / span 1; }
    }

    .btn{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      gap: 8px;
      padding: 10px 12px;
      border-radius: 12px;
      border: 1px solid rgba(34,197,94,.28);
      background: rgba(34,197,94,.12);
      color: var(--green);
      font-weight: 900;
      font-size: 13px;
      text-decoration: none;
      cursor: pointer;
      white-space: nowrap;
    }
    .btn:hover{ background: rgba(34,197,94,.18); }
    .btn-soft{
      border-color: rgba(2,6,23,.10);
      background: #f8fafc;
      color: #0b1220;
    }
    .btn-soft:hover{ background: #f1f5f9; }
    .btn-danger{
      border-color: rgba(239,68,68,.25);
      background: rgba(239,68,68,.10);
      color: #b91c1c;
    }
    .btn-danger:hover{ background: rgba(239,68,68,.14); }

    .input{
      width: 100%;
      padding: 10px 12px;
      border: 1px solid var(--border);
      border-radius: 12px;
      background: #fff;
      font-size: 13px;
      outline: none;
    }
    .input:focus{
      border-color: rgba(34,197,94,.65);
      box-shadow: 0 0 0 4px var(--focus);
    }

    select.input, textarea.input{
      width: 100%;
      padding: 10px 12px;
      border: 1px solid var(--border);
      border-radius: 12px;
      background: #fff;
      font-size: 13px;
      outline: none;
    }
    select.input:focus, textarea.input:focus{
      border-color: rgba(34,197,94,.65);
      box-shadow: 0 0 0 4px var(--focus);
    }

    /* ===== DataTables overrides ===== */
    .dataTables_wrapper{ font-size:13px; }
    .dataTables_wrapper .dataTables_filter input,
    .dataTables_wrapper .dataTables_length select{
      padding: 10px 12px;
      border: 1px solid var(--border);
      border-radius: 12px;
      outline: none;
    }
    .dataTables_wrapper .dataTables_filter input:focus,
    .dataTables_wrapper .dataTables_length select:focus{
      border-color: rgba(34,197,94,.65);
      box-shadow: 0 0 0 4px var(--focus);
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button{
      border: 1px solid var(--border) !important;
      border-radius: 12px !important;
      padding: 6px 10px !important;
      margin: 0 2px !important;
      background: #fff !important;
    }
    .dataTables_wrapper .dataTables_paginate .paginate_button.current{
      border-color: rgba(34,197,94,.28) !important;
      background: rgba(34,197,94,.12) !important;
      color: var(--green) !important;
      font-weight: 900;
    }
    table.dataTable thead th{
      background: #f8fafc;
      font-weight: 900;
      border-bottom: 1px solid var(--border);
    }
    table.dataTable tbody td{
      border-bottom: 1px solid var(--border);
    }

    /* ===== Tom Select theme ===== */
    .ts-wrapper{ width:100%; }
    /* The dropdown library copies the select's own classes onto its wrapper, which drew a second box. */
    .ts-wrapper.module-input,.ts-wrapper.input{ height:auto; min-height:0; padding:0; border:0; background:transparent; box-shadow:none; }
    .ts-wrapper.single.module-input .ts-control{ min-height:44px; padding-right:34px; border-color:var(--ui-control-border); border-radius:var(--ui-radius-control); font-size:16px; font-weight:400; }
    .ts-wrapper.single.module-input .ts-control::after{ content:""; position:absolute; top:50%; right:14px; width:7px; height:7px; margin-top:-6px; border:solid var(--ui-text-muted); border-width:0 1.8px 1.8px 0; transform:rotate(45deg); pointer-events:none; }
    .ts-wrapper.single .ts-control{
      border: 1px solid var(--border);
      border-radius: 12px;
      padding: 10px 12px;
      background: #fff;
      box-shadow: none;
      font-size: 13px;
    }
    .ts-wrapper.single.focus .ts-control{
      border-color: rgba(34,197,94,.65);
      box-shadow: 0 0 0 4px var(--focus);
    }
    .ts-dropdown{
      border: 1px solid var(--border);
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 14px 40px rgba(2,6,23,.10);
      font-size: 13px;
    }
    .ts-dropdown .option{ padding: 10px 12px; }
    .ts-dropdown .active{ background: rgba(34,197,94,.10); }
    .ts-control .item{ font-weight: 800; }

    /* Shared pagination used by every Laravel paginator. */
    .agri-pagination{display:flex!important;align-items:center;justify-content:flex-end;width:auto;max-width:100%;margin:0!important;color:#536159;font-size:13px}
    .agri-pagination svg{width:14px!important;height:14px!important;max-width:14px!important;max-height:14px!important;flex:0 0 auto!important;fill:none;stroke:currentColor;stroke-width:2.1;stroke-linecap:round;stroke-linejoin:round}
    .agri-pagination-desktop,.agri-pagination-simple{display:flex;align-items:center;justify-content:flex-end;gap:6px}
    .agri-pagination-mobile{display:none;align-items:center;justify-content:space-between;width:100%;gap:8px}
    .agri-page-list{display:flex;align-items:center;gap:4px}
    .agri-page-control,.agri-page-link,.agri-page-ellipsis{display:inline-flex;align-items:center;justify-content:center;min-width:36px;height:36px;padding:0 8px;border:1px solid #dce4de;border-radius:7px;color:#435047;background:#fff;font:inherit;font-weight:600;line-height:1;text-decoration:none;box-shadow:none!important;transition:border-color .15s ease,color .15s ease,background .15s ease}
    .agri-page-control-wide{gap:5px;padding-inline:10px}
    .agri-page-control:hover,.agri-page-link:hover{color:#17643a;border-color:#9eb5a6;background:#f7faf8}
    .agri-page-link.is-current{color:#fff;border-color:#17643a;background:#17643a;box-shadow:0 3px 8px rgba(23,100,58,.16)!important}
    .agri-page-control.is-disabled{color:#a0aaa3;border-color:#e7ece8;background:#f8faf8;cursor:not-allowed}
    .agri-page-ellipsis{min-width:22px;padding:0;border-color:transparent;color:#66736b;background:transparent}
    .agri-page-position{display:inline-flex;align-items:center;justify-content:center;min-height:32px;padding:0 10px;border:1px solid #e1e7e3;border-radius:7px;color:#66736b;background:#f8faf8;white-space:nowrap}
    .agri-page-position strong{margin:0 3px;color:#17211b}
    .app-list-footer{display:flex;align-items:center;justify-content:space-between;gap:14px;min-height:53px;padding:9px 14px;border-top:1px solid #dde5df;background:linear-gradient(180deg,#fff,#fbfcfb)}
    .app-list-range{display:flex;align-items:center;gap:8px;min-width:0;color:#68756d;font-size:9px;line-height:1.4}.app-list-range strong{color:#25342b;font-weight:900}.app-list-range-icon{width:27px;height:27px;display:grid;place-items:center;flex:0 0 auto;border:1px solid #dfe7e1;border-radius:7px;color:#17643a;background:#f4f8f5}.app-list-range-icon svg{width:14px;height:14px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}.app-list-complete{display:inline-flex;align-items:center;gap:6px;padding:6px 8px;border-radius:999px;color:#4f6255;background:#edf4ef;font-size:8px;font-weight:850;white-space:nowrap}.app-list-complete i{width:6px;height:6px;border-radius:50%;background:#3b9a5c}
    @media(max-width:620px){.agri-pagination{width:100%}.agri-pagination-desktop{display:none}.agri-pagination-mobile{display:flex}.agri-pagination-simple{width:100%;justify-content:space-between}.agri-page-control{min-width:48px;height:44px}.agri-page-position{min-height:44px}.agri-page-control-wide span{display:none}}
    @media(max-width:620px){.app-list-footer{align-items:stretch;flex-direction:column;padding:10px 12px}.app-list-range{justify-content:center}.app-list-complete{align-self:center}.app-list-footer .agri-pagination{width:100%}}

    .grid-2{ display:grid; gap: 12px; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    @media (max-width: 900px){ .grid-2{ grid-template-columns: 1fr; } }

    label{ display:block; font-weight: 900; font-size: 13px; margin-bottom: 6px; }
    .help{ margin-top: 4px; font-size: 12px; color: var(--muted); }

  </style>

  <style>
    /* Shared shell: module-specific layouts continue to own their content. */
    :root {
      --text: var(--ui-text); --muted: var(--ui-text-muted); --border: var(--ui-border);
      --card: var(--ui-surface); --green: var(--ui-primary); --green2: var(--ui-primary);
      --yellow: var(--ui-accent); --yellow2: var(--ui-accent-soft);
      --radius: var(--ui-radius-panel); --shadow: 0 2px 8px rgba(32,54,44,.05);
    }
    body { background: var(--ui-page-background); font-size: 14px; line-height: 1.5; }
    .sidebar::before, .mobilebar::before { background: var(--ui-brand-stripe); }
    .sidebar, .sidebar-nav-scroll {
      scrollbar-width: thin;
      scrollbar-color: rgba(35, 99, 68, .22) transparent;
    }
    .sidebar:hover, .sidebar:focus-within,
    .sidebar-nav-scroll:hover, .sidebar-nav-scroll:focus-within {
      scrollbar-color: rgba(35, 99, 68, .5) transparent;
    }
    .sidebar::-webkit-scrollbar, .sidebar-nav-scroll::-webkit-scrollbar { width: 6px; }
    .sidebar::-webkit-scrollbar-track, .sidebar-nav-scroll::-webkit-scrollbar-track { background: transparent; }
    .sidebar::-webkit-scrollbar-thumb, .sidebar-nav-scroll::-webkit-scrollbar-thumb {
      background: rgba(35, 99, 68, .22);
      border-radius: 6px;
    }
    .sidebar::-webkit-scrollbar-thumb:hover, .sidebar-nav-scroll::-webkit-scrollbar-thumb:hover {
      background: rgba(35, 99, 68, .5);
    }
    @media (forced-colors: active) {
      .sidebar, .sidebar-nav-scroll { scrollbar-color: auto; }
    }
    .link.is-active::before { background: var(--ui-primary); }
    .brand-title { font-size: 14px; font-weight: 700; line-height: 1.4; }
    .brand-sub, .user-role { font-size: 12px; font-weight: 400; }
    .brand-sub { white-space: normal; overflow: visible; text-overflow: clip; }
    .user-name { font-size: 14px; font-weight: 500; }
    .nav-title { font-size: 12px; font-weight: 500; text-transform: none; letter-spacing: 0; padding: 12px 10px 6px; }
    .navlinks { gap: 4px; }
    .navlinks .link { min-height: 48px; font-size: 14px; font-weight: 500; border-color: transparent; border-radius: 8px; }
    .navlinks .link:hover { transform: none; background: var(--ui-surface-subtle); box-shadow: none; }
    .navlinks .link.is-active { background: var(--ui-accent-soft); color: var(--ui-primary); box-shadow: none; }
    /* Used across modules for text meant only for screen readers. */
    .sr-only { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip-path:inset(50%); white-space:nowrap; border:0; }
    /* Plain text links follow the theme; :where() keeps any component's own style stronger. */
    :where(.main) :where(a:not([class])) { color:var(--ui-primary); text-underline-offset:3px; }
    /* Room to scroll the last controls clear of the assistant button. */
    .main { padding-bottom:104px; }
    @media print { .main { padding-bottom:0; } }
    /* Every row is a link, so the repeated arrows only added noise. */
    .navlinks .nav-arrow { display: none !important; }
    /* The phone drawer has its own Close button; collapsing to a rail is a desktop feature. */
    @media (max-width: 900px) { .nav-hide-btn { display: none !important; } }
    @media (min-width: 901px) {
      .navlinks { gap: 2px; }
      .navlinks .link { min-height: 40px; padding-block: 5px; }
      .nav-section + .nav-section { margin-top: 6px; padding-top: 4px; border-top: 1px solid var(--ui-border); }
    }
    @media (min-width: 901px) and (max-height: 860px) {
      .nav-title { padding: 6px 10px 3px; }
      .navlinks { gap: 0; }
      .navlinks .link { min-height: 36px; padding-block: 3px; }
      .nav-section + .nav-section { margin-top: 3px; padding-top: 2px; }
    }
    .nav-ico { width: 28px; height: 28px; background: transparent; border-color: transparent; border-radius: 8px; }
    .link .nav-text { white-space: normal; line-height: 1.4; }
    .nav-tooltip { font-size: 12px; font-weight: 500; }
    .logout-btn, .menu-btn { min-height: 44px; font-size: 14px; font-weight: 500; border-radius: 8px; }
    .container { max-width: 1920px; padding: 24px 24px 40px; }
    .mobilebar { background: var(--ui-surface); backdrop-filter: none; }
    .idle-session-warning { font-size: 14px; }
    .idle-session-warning strong, .idle-session-warning span { font-size: 14px; }
    .idle-session-warning small { display: block; margin-top: 4px; font-size: 12px; }
    .flash-success, .flash-error { font-size: 14px; border-radius: 8px; }
    .app-list-range, .app-list-complete { font-size: 12px; }
    .app-list-range strong, .app-list-complete { font-weight: 500; }
    .app-list-footer { background: var(--ui-surface); }
    .input, select.input, textarea.input { min-height: 44px; font-size: 16px; border-color: var(--ui-control-border); border-radius: 8px; }
    .btn { min-height: 44px; font-size: 14px; font-weight: 500; border-radius: 8px; }
    .ts-control, .ts-dropdown { font-size: 16px; }
    .ts-control { min-height: 44px; border-color: var(--ui-control-border); }
    .app-shell :is(a, button, input, select, textarea, summary):focus-visible { outline: 3px solid var(--ui-focus); outline-offset: 3px; }
    .skip-link { position: fixed; top: 8px; left: 8px; z-index: 200; transform: translateY(-160%); padding: 12px 16px; background: var(--ui-surface); color: var(--ui-primary); border: 2px solid var(--ui-primary); border-radius: 8px; }
    .skip-link:focus { transform: none; }
    .nav-mobile-close { display: none; }
    @media(max-width: 900px) { .nav-mobile-close { display: inline-flex; align-items: center; justify-content: center; min-width: 44px; min-height: 44px; padding: 8px; border: 1px solid var(--ui-border); border-radius: 8px; background: white; color: var(--ui-text); font-size: 14px; cursor: pointer; } }
    @media(max-width: 600px) { .container { padding: 16px 12px 32px; } }
    @media(prefers-reduced-motion: reduce) { .app-shell *, .app-shell *::before, .app-shell *::after { transition: none !important; animation: none !important; scroll-behavior: auto !important; } }
  </style>
  @stack('styles')
  @include('partials.branding-head')
  @if($showOfficeAssistant)
    <link rel="stylesheet" href="{{ asset('css/office-assistant.css') }}?v={{ filemtime(public_path('css/office-assistant.css')) }}">
  @endif
</head>

<body>
  @auth
    @php
      $user = auth()->user();
      $role = $user->role ?? 'municipal_staff';

      $roleLabels = [
        'system_owner' => 'System Owner',
        'regional_head' => 'Regional Head',
        'gis_evaluator' => 'GIS Evaluator',
        'super_admin' => 'Super Admin',
        'provincial_staff' => 'Provincial Staff',
        'provincial_vet' => 'Provincial Veterinary Office',
        'municipal_head' => 'Head Agriculturist',
        'municipal_staff' => 'Municipal Staff',
        'admin' => 'Admin',
      ];

      $roleLabel = $user->isVisitor()
        ? 'Super Admin · Visitor'
        : ($roleLabels[$role] ?? ucwords(str_replace('_', ' ', $role)));
      $canManageUsers = $user->canManageMunicipalStaff();
      $officeLabel = $user->scopeLabel();

      $initials = collect(explode(' ', trim($user->name ?? 'User')))
          ->filter()
          ->take(2)
          ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
          ->join('');

      $ico = function($name){
        $icons = [
          'dashboard' => '<svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10Z"></path><path d="M13 21h8V11h-8v10Z"></path><path d="M13 3h8v6h-8V3Z"></path><path d="M3 17h8v4H3v-4Z"></path></svg>',
          'seed' => '<svg viewBox="0 0 24 24"><path d="M12 21s7-4.5 7-11A7 7 0 0 0 5 10c0 6.5 7 11 7 11Z"></path><path d="M12 21V10"></path></svg>',
          'farmers' => '<svg viewBox="0 0 24 24"><path d="M16 11a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z"></path><path d="M4 21a8 8 0 0 1 16 0"></path></svg>',
          'vax' => '<svg viewBox="0 0 24 24"><path d="M6 9l9 9"></path><path d="M7.5 7.5l9 9"></path><path d="M9 6l9 9"></path><path d="M14 4l6 6"></path><path d="M4 14l6 6"></path></svg>',
          'backup' => '<svg viewBox="0 0 24 24"><path d="M4 19a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7l-4-4H6a2 2 0 0 0-2 2v14Z"></path><path d="M8 13h8"></path><path d="M12 9v8"></path></svg>',
          'users' => '<svg viewBox="0 0 24 24"><path d="M16 11a4 4 0 1 0-8 0 4 4 0 0 0 8 0Z"></path><path d="M4 21a8 8 0 0 1 16 0"></path><path d="M19 8v3"></path><path d="M17.5 9.5h3"></path></svg>',
          'audit' => '<svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"></path><path d="M9 11l2 2 4-4"></path><path d="M9 17h6"></path></svg>',
          'boundary' => '<svg viewBox="0 0 24 24"><path d="M4 6l5-3 6 3 5-2v14l-5 3-6-3-5 2V6Z"></path><path d="M9 3v15"></path><path d="M15 6v15"></path></svg>',
          'cooperative' => '<svg viewBox="0 0 24 24"><circle cx="8" cy="8" r="3"></circle><circle cx="17" cy="9" r="2.5"></circle><path d="M2.5 20a5.5 5.5 0 0 1 11 0"></path><path d="M13 19a4.5 4.5 0 0 1 8.5 0"></path></svg>',
          'harvest' => '<svg viewBox="0 0 24 24"><path d="M3 21c4-1 7-4 8-8"></path><path d="M11 13c0-4 3-7 7-8 1 5-1 9-5 10-1 .2-2 .2-2-.5Z"></path><path d="M7 21h14"></path></svg>',
          'machinery' => '<svg viewBox="0 0 24 24"><path d="M3 15h18v4H3z"></path><path d="M6 15V9h8l3 6"></path><path d="M9 9V6h4"></path><circle cx="7" cy="19" r="2"></circle><circle cx="18" cy="19" r="2"></circle></svg>',
          'messages' => '<svg viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z"></path><path d="M8.5 11h7M8.5 14h4"></path></svg>',
          'announcement' => '<svg viewBox="0 0 24 24"><path d="M3 11v2a1 1 0 0 0 1 1h3l5 4V6L7 10H4a1 1 0 0 0-1 1Z"></path><path d="M16 9a4 4 0 0 1 0 6"></path><path d="M19 6.5a8 8 0 0 1 0 11"></path></svg>',
          'water' => '<svg viewBox="0 0 24 24"><path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11Z"></path><path d="M9 15a3 3 0 0 0 3 3"></path></svg>',
          'soil' => '<svg viewBox="0 0 24 24"><path d="M3 9h18"></path><path d="M3 14h18"></path><path d="M3 19h18"></path><path d="M12 9V4"></path><path d="M12 6c-2-2-4-2-5-1 1 2 3 2 5 1Z"></path><path d="M12 6c2-2 4-2 5-1-1 2-3 2-5 1Z"></path></svg>',
          'chev-left' => '<svg viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"></path></svg>',
          'logout' => '<svg viewBox="0 0 24 24"><path d="M10 17l5-5-5-5"></path><path d="M15 12H3"></path><path d="M14 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5"></path></svg>',
        ];

        return $icons[$name] ?? '<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"></circle></svg>';
      };

      $operationBadge = $user->canOverseeSystem() ? 'View' : null;
      $navigationGroups = [
        'operations' => [
          'label' => 'Daily work',
          'items' => [
            [
              'label' => 'Dashboard',
              'description' => 'Overview and trends',
              'icon' => 'dashboard',
              'route' => 'dashboard',
              'patterns' => ['dashboard'],
              'badge' => null,
            ],
            [
              'label' => 'Agriculture & Fisheries',
              'description' => 'Inputs, fingerlings, and gear',
              'icon' => 'seed',
              'route' => 'rice-seed-distributions.index',
              'patterns' => ['rice-seed-distributions.*', 'assistance-coverage.*'],
              'badge' => $operationBadge,
            ],
            [
              'label' => 'Harvest Records',
              'description' => 'Production by commodity',
              'icon' => 'harvest',
              'route' => 'harvest-records.index',
              'patterns' => ['harvest-records.*'],
              'badge' => $operationBadge,
            ],
            [
              'label' => 'Farmers',
              'description' => 'Registry and parcel map',
              'icon' => 'farmers',
              'route' => 'farmers.index',
              'patterns' => ['farmers.*', 'farm-plots.*', 'weather.*'],
              'badge' => $operationBadge,
            ],
            [
              'label' => 'El Niño Readiness',
              'description' => 'Dry conditions, rainfall and field checks',
              'icon' => 'boundary',
              'route' => 'climate-risk.index',
              'patterns' => ['climate-risk.*'],
              'badge' => $operationBadge,
            ],
            [
              'label' => 'Animal Health',
              'description' => 'Vaccines, deworming, and care',
              'icon' => 'vax',
              'route' => 'anti-rabies-vaccinations.index',
              'patterns' => ['anti-rabies-vaccinations.*'],
              'badge' => $operationBadge,
            ],
            [
              'label' => 'Farmers Cooperative',
              'description' => 'Organizations and members',
              'icon' => 'cooperative',
              'route' => 'farmers-cooperatives.index',
              'patterns' => ['farmers-cooperatives.*'],
              'badge' => $operationBadge,
            ],
            [
              'label' => 'Machinery Inventory',
              'description' => 'Assets, assignment, and service',
              'icon' => 'machinery',
              'route' => 'machinery-inventory.index',
              'patterns' => ['machinery-inventory.*'],
              'badge' => $operationBadge,
            ],
          ],
        ],
      ];

      if (Route::has('reports.index') && $user->can('viewAny', \App\Models\GeneratedReport::class)) {
        array_splice($navigationGroups['operations']['items'], 1, 0, [[
          'label' => 'Reports',
          'description' => 'Monthly and period summaries',
          'icon' => 'audit',
          'route' => 'reports.index',
          'patterns' => ['reports.*'],
          'badge' => null,
        ]]);
      }

      // Water sources sit right after Machinery Inventory, only once the migration has run.
      if (Route::has('water-sources.index') && $user->can('viewAny', \App\Models\WaterSource::class) && \App\Modules\Agriculture\Application\WaterSources::installed()) {
        $machineryPosition = collect($navigationGroups['operations']['items'])->search(fn ($item) => $item['route'] === 'machinery-inventory.index');
        array_splice($navigationGroups['operations']['items'], $machineryPosition === false ? count($navigationGroups['operations']['items']) : $machineryPosition + 1, 0, [[
          'label' => 'Water sources', 'description' => 'Irrigation facilities and service areas', 'icon' => 'water',
          'route' => 'water-sources.index', 'patterns' => ['water-sources.*'], 'badge' => $operationBadge,
        ]]);
      }

      $farmerMessageAlerts = false;
      if (Route::has('farmer-messages.index') && $user->can('viewAny', \App\Models\FarmerConversation::class) && \App\Modules\Messaging\Application\FarmerMessaging::installed()) {
        $farmerMessageAlerts = true;
        $farmerMessageUnread = app(\App\Modules\Messaging\Application\FarmerMessaging::class)->staffUnreadCount($user);
        array_push($navigationGroups['operations']['items'], [
          'label' => 'Farmer messages', 'description' => 'Chat with farmers of your LGU', 'icon' => 'messages',
          'route' => 'farmer-messages.index', 'patterns' => ['farmer-messages.*'], 'badge' => null,
          'count' => $farmerMessageUnread, 'countName' => 'farmer-messages', 'countLabel' => 'conversations with unread farmer messages',
        ], [
          'label' => 'Announcements', 'description' => 'Notices to farmers of your LGU', 'icon' => 'announcement',
          'route' => 'lgu-announcements.index', 'patterns' => ['lgu-announcements.*'], 'badge' => null,
        ]);
      }

      // One long list hid the last modules below the fold, so modules are grouped by purpose.
      // Anything not named here stays in Daily work; empty groups are dropped.
      if (! $user->isProvincialVeterinaryOffice()) {
        $navigationItems = collect($navigationGroups['operations']['items'])->keyBy('route');
        $navigationSections = [
          'operations' => ['Daily work', ['dashboard', 'farmers.index', 'rice-seed-distributions.index', 'harvest-records.index', 'farmer-messages.index']],
          'land' => ['Water & climate', ['climate-risk.index', 'water-sources.index']],
          'services' => ['Services & assets', ['anti-rabies-vaccinations.index', 'farmers-cooperatives.index', 'machinery-inventory.index']],
          'office_tools' => ['Office tools', ['reports.index', 'lgu-announcements.index']],
        ];
        $navigationSections['operations'][1] = array_merge($navigationSections['operations'][1],
          $navigationItems->keys()->diff(collect($navigationSections)->flatMap(fn ($section) => $section[1]))->all());
        unset($navigationGroups['operations']);
        foreach ($navigationSections as $sectionKey => [$sectionLabel, $sectionRoutes]) {
          $sectionItems = collect($sectionRoutes)->map(fn ($route) => $navigationItems->get($route))->filter()->values()->all();
          if ($sectionItems !== []) {
            $navigationGroups[$sectionKey] = ['label' => $sectionLabel, 'items' => $sectionItems];
          }
        }
      }

      if ($user->isProvincialVeterinaryOffice()) {
        $navigationGroups['operations']['label'] = 'Veterinary Operations';
        $navigationGroups['operations']['items'] = collect(
          $navigationGroups['operations']['items']
        )->where('route', 'anti-rabies-vaccinations.index')->values()->all();
      }

      if (
        ! $user->canOverseeSystem()
        && ! $user->isProvincialVeterinaryOffice()
      ) {
        $navigationGroups['office_tools'] ??= ['label' => 'Office tools', 'items' => []];
        $navigationGroups['office_tools']['items'][] = [
          'label' => 'Backup Folder',
          'description' => 'Protected files and exports',
          'icon' => 'backup',
          'route' => 'backups.index',
          'patterns' => ['backups.*'],
          'badge' => null,
        ];
      }

      if ($canManageUsers && Route::has('admins.index')) {
        $navigationGroups['administration'] = [
          'label' => 'Administration',
          'items' => [[
            'label' => $user->isMunicipalHead() ? 'Municipal Staff' : 'User Management',
            'description' => $user->isMunicipalHead()
                ? 'Manage municipal staff'
                : 'Accounts, roles, and access',
            'icon' => 'users',
            'route' => 'admins.index',
            'patterns' => ['admins.*'],
            'badge' => $user->canOverseeSystem() ? 'Manage' : null,
          ]],
        ];
      }

      if ($user->canViewAuditTrail() && Route::has('audit-logs.index')) {
        $navigationGroups['administration']['items'][] = [
          'label' => 'Audit Trail',
          'description' => 'Security and change history',
          'icon' => 'audit',
          'route' => 'audit-logs.index',
          'patterns' => ['audit-logs.*'],
          'badge' => 'Monitor',
        ];
      }

      if ($user->can('viewAny', \App\Models\MunicipalityProfile::class) && Route::has('settings.lgu.index')) {
        $navigationGroups['settings'] = ['label' => 'Settings', 'items' => [[
          'label' => 'LGU profiles, websites & IDs',
          'description' => 'Logos, office details, and ID issuer',
          'icon' => 'users',
          'route' => 'settings.lgu.index',
          'patterns' => ['settings.lgu.*'],
          'badge' => null,
        ]]];
      }

      if (! $user->isProvincialVeterinaryOffice() && Route::has('municipality-boundaries.index')) {
        $navigationGroups['administration'] = $navigationGroups['administration'] ?? [
          'label' => 'Administration',
          'items' => [],
        ];
        $navigationGroups['administration']['items'][] = [
          'label' => 'Municipality Geofences',
          'description' => $user->canOverseeSystem()
              ? 'Official boundaries and review'
              : 'Boundary and parcel review',
          'icon' => 'boundary',
          'route' => 'municipality-boundaries.index',
          'patterns' => ['municipality-boundaries.*'],
          'badge' => $user->canOverseeSystem() ? 'Manage' : 'View',
        ];
      }

      // Soil and land-suitability maps: managers only, and only once the migration has run.
      if (Route::has('soil-reference-layers.index') && $user->can('viewAny', \App\Models\SoilReferenceLayer::class) && \App\Modules\Land\Application\SoilReferenceLayers::installed()) {
        $navigationGroups['administration'] = $navigationGroups['administration'] ?? ['label' => 'Administration', 'items' => []];
        $navigationGroups['administration']['items'][] = [
          'label' => 'Soil & suitability maps', 'description' => 'BSWM soil and land-suitability layers', 'icon' => 'soil',
          'route' => 'soil-reference-layers.index', 'patterns' => ['soil-reference-layers.*'], 'badge' => 'Manage',
        ];
      }

      if ($user->isGisEvaluator()) {
        $navigationGroups = ['evaluation' => [
          'label' => 'Evaluation',
          'items' => [[
            'label' => 'Administrative Geofences',
            'description' => 'Read-only boundary references',
            'icon' => 'boundary',
            'route' => 'municipality-boundaries.index',
            'patterns' => ['municipality-boundaries.*'],
            'badge' => 'View',
          ]],
        ]];
      }

      if ($user->isVisitor()) {
        $navigationGroups = ['visitor' => [
          'label' => 'Visitor access',
          'items' => [[
            'label' => 'System overview',
            'description' => 'Aggregate coverage without farmer records',
            'icon' => 'dashboard',
            'route' => 'dashboard',
            'patterns' => ['dashboard'],
            'badge' => 'View',
          ], [
            'label' => 'Municipality Geofences',
            'description' => 'Read-only boundary references',
            'icon' => 'boundary',
            'route' => 'municipality-boundaries.index',
            'patterns' => ['municipality-boundaries.*'],
            'badge' => 'View',
          ]],
        ]];
      }

    @endphp
  @endauth

  @auth
    <div
      class="idle-session-warning"
      id="idleSessionWarning"
      role="status"
      aria-live="polite"
      hidden
    >
      <strong>Session expires soon</strong>
      <span id="idleSessionWarningText">Move, type, or tap anywhere to stay signed in.</span>
      <small>Unsaved changes may be lost when you are signed out.</small>
    </div>
  @endauth

  <a class="skip-link" href="#mainContent">Skip to content</a>
  <div class="app-shell">
    <div class="overlay" onclick="closeSidebar()" aria-hidden="true"></div>

    <aside class="sidebar" id="sidebarNav" aria-label="Primary navigation">
      <div class="sidebar-inner">
        <div class="sidebar-topbar">
          @auth
            <button class="nav-mobile-close" type="button" onclick="closeSidebar()" aria-label="Close menu">Close</button>
            <div class="brand agrilgu-sidebar">
              <x-brand />
              <div class="brand-text">
                <div class="brand-sub">{{ $officeLabel }}</div>
              </div>
            </div>

            <button
              class="nav-hide-btn"
              type="button"
              id="navHideBtn"
              title="Collapse sidebar"
              aria-label="Collapse sidebar"
            >
              {!! $ico('chev-left') !!}
            </button>

          <button
  class="rail-brand"
  type="button"
  id="railExpandBtn"
  title="Expand navigation"
  aria-label="Expand navigation"
>
  <x-brand compact />
</button>
          @endauth
        </div>

        @auth
          <div class="sidebar-content">
            <div class="sidebar-nav-scroll">
              @foreach($navigationGroups as $groupKey => $group)
                <section class="nav-section">
                  <div class="nav-title">{{ $group['label'] }}</div>

                  <nav class="navlinks" aria-label="{{ $group['label'] }} modules">
                    @foreach($group['items'] as $item)
                      @php($isActiveNavItem = request()->routeIs(...$item['patterns']))
                      <a
                        class="link {{ $isActiveNavItem ? 'is-active' : '' }}"
                        href="{{ route($item['route']) }}"
                        title="{{ $item['label'] }}"
                        data-nav-item
                        @if($isActiveNavItem) aria-current="page" @endif
                      >
                        <span class="nav-ico" aria-hidden="true">{!! $ico($item['icon']) !!}</span>
                        <span class="nav-copy">
                          <span class="nav-text">{{ $item['label'] }}</span>
                        </span>
                        @if(array_key_exists('count', $item))<span class="nav-count" data-nav-count="{{ $item['countName'] ?? '' }}" aria-label="{{ (int) $item['count'] }} {{ $item['countLabel'] ?? 'new' }}" @if(empty($item['count'])) hidden @endif>{{ (int) $item['count'] > 99 ? '99+' : (int) $item['count'] }}</span>@endif
                        <span class="nav-arrow" aria-hidden="true">›</span>
                        <span class="nav-tooltip" role="tooltip">{{ $item['label'] }}</span>
                      </a>
                    @endforeach
                  </nav>
                </section>
              @endforeach
            </div>

            <div class="sidebar-footer">
              <div class="userpill" title="{{ $user->name }} — {{ $roleLabel }}">
                <div class="user-avatar">{{ $initials ?: 'U' }}</div>
                <div class="user-meta">
                  <div class="user-name">{{ $user->name }}</div>
                  <div class="user-role">{{ $roleLabel }}</div>
                </div>
              </div>

              <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                @csrf
                <button class="logout-btn" type="submit" title="Logout">
                  <span class="logout-icon" aria-hidden="true">{!! $ico('logout') !!}</span>
                  <span class="logout-text">Logout</span>
                </button>
              </form>
            </div>
          </div>
        @endauth
      </div>
    </aside>

    {{-- MAIN --}}
    <main class="main" id="mainContent" tabindex="-1">
      {{-- Mobile top bar --}}
      @auth
        <div class="mobilebar">
          <div class="mobilebar-inner">
            <button class="menu-btn" type="button" aria-expanded="false" aria-controls="sidebarNav" onclick="toggleSidebar()">
              ☰ Menu
            </button>
            <div class="mobilebar-title">
              <x-brand />
            </div>
          </div>
        </div>
      @endauth

      <div class="container">
        @if(session('success'))
          <div class="flash-success" role="status">{{ session('success') }}</div>
        @endif

        @if(session('error'))
          <div class="flash-error" role="alert">{{ session('error') }}</div>
        @endif

        @yield('content')
      </div>
    </main>
  </div>

  <!-- jQuery + DataTables -->
  {!! \App\Support\Cdn::script('jquery_js') !!}
  {!! \App\Support\Cdn::script('datatables_js') !!}

  <!-- Tom Select -->
  {!! \App\Support\Cdn::script('tom_select_js') !!}

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      // DataTables
      if (window.jQuery && jQuery.fn.DataTable) {
        $('.js-datatable').each(function () {
          if (!$.fn.DataTable.isDataTable(this)) {
            $(this).DataTable({
              pageLength: 10,
              lengthMenu: [10, 25, 50, 100]
            });
          }
        });
      }

      // Tom Select
      document.querySelectorAll('select.js-select').forEach(function (el) {
        if (el.tomselect || typeof TomSelect === 'undefined') return;
        new TomSelect(el, {
          create: false,
          allowEmptyOption: true,
          sortField: { field: "text", direction: "asc" },
          placeholder: "Select..."
        });
      });

      // Restore the desktop compact icon-rail state
      try{
        const collapsed = localStorage.getItem('nav_collapsed') === '1';
        if(collapsed && window.innerWidth > 900){
          document.body.classList.add('nav-collapsed');
        }
      }catch(e){}

      syncNavBtn();
      syncMobileNavigation();
      initializeNavigationLinks();
    });

    function initializeNavigationLinks(){
      const items = Array.from(document.querySelectorAll('[data-nav-item]'));
      if(!items.length) return;

      items.forEach(item => {
        item.addEventListener('keydown', event => {
          if(!['ArrowDown','ArrowUp'].includes(event.key)) return;
          event.preventDefault();
          const currentIndex = items.indexOf(item);
          const offset = event.key === 'ArrowDown' ? 1 : -1;
          items[(currentIndex + offset + items.length) % items.length]?.focus();
        });
        item.addEventListener('click', () => {
          if(window.innerWidth <= 900) closeSidebar();
        });
      });

      document.querySelector('[data-nav-item][aria-current="page"]')
        ?.scrollIntoView({block:'nearest'});
    }

    function setAriaExpanded(isOpen){
      const btn = document.querySelector('.menu-btn');
      if(btn) btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }

    // Mobile drawer open/close
    function toggleSidebar(){
      const open = document.body.classList.toggle('sidebar-open');
      setAriaExpanded(open);
      syncMobileNavigation();
      if (open) document.querySelector('.nav-mobile-close')?.focus();
    }
    function closeSidebar(){
      const wasOpen = document.body.classList.contains('sidebar-open');
      document.body.classList.remove('sidebar-open');
      setAriaExpanded(false);
      syncMobileNavigation();
      if (wasOpen && window.innerWidth <= 900) document.querySelector('.menu-btn')?.focus();
    }
    function syncMobileNavigation(){
      const mobile = window.innerWidth <= 900;
      const open = mobile && document.body.classList.contains('sidebar-open');
      const sidebar = document.getElementById('sidebarNav');
      if (sidebar) {
        sidebar.inert = mobile && !open;
        if (mobile && !open) sidebar.setAttribute('aria-hidden', 'true');
        else sidebar.removeAttribute('aria-hidden');
      }
      document.querySelector('.main').inert = open;
    }

    // Desktop: expand/collapse into the compact icon rail
    function toggleDesktopNav(){
      if(window.innerWidth <= 900) return; // desktop only
      const on = document.body.classList.toggle('nav-collapsed');
      try{ localStorage.setItem('nav_collapsed', on ? '1' : '0'); }catch(e){}
      syncNavBtn();
    }

    function syncNavBtn(){
      const collapsed = document.body.classList.contains('nav-collapsed');
      const btn = document.getElementById('navHideBtn');
      const railBtn = document.getElementById('railExpandBtn');

      if(btn){
        btn.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
        btn.setAttribute('title', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
      }

      if(railBtn){
        railBtn.setAttribute('aria-label', 'Expand sidebar');
        railBtn.setAttribute('title', 'Expand sidebar');
      }
    }

    document.addEventListener('click', function(e){
      const btn = e.target.closest('#navHideBtn');
      if(btn){
        e.preventDefault();
        toggleDesktopNav();
        return;
      }

      const railBtn = e.target.closest('#railExpandBtn');
      if(railBtn){
        e.preventDefault();
        if(window.innerWidth > 900){
          document.body.classList.remove('nav-collapsed');
          try{ localStorage.setItem('nav_collapsed', '0'); }catch(e){}
          syncNavBtn();
        }
      }
    });

    document.addEventListener('keydown', function(e){
      if(e.key === 'Escape') closeSidebar();
      if (e.key === 'Tab' && window.innerWidth <= 900 && document.body.classList.contains('sidebar-open')) {
        const controls = Array.from(document.querySelectorAll('#sidebarNav a[href], #sidebarNav button:not([disabled])')).filter(control => control.getClientRects().length > 0);
        const first = controls[0];
        const last = controls[controls.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last?.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first?.focus(); }
      }

      // optional shortcut: Ctrl + \
      if((e.ctrlKey || e.metaKey) && e.key === '\\'){
        e.preventDefault();
        toggleDesktopNav();
      }
    });

    window.addEventListener('resize', function(){
      syncMobileNavigation();
      if(window.innerWidth > 900) closeSidebar();

      // On mobile, disable "navbar removed" mode (drawer controls nav)
      if(window.innerWidth <= 900){
        document.body.classList.remove('nav-collapsed');
        try{ localStorage.setItem('nav_collapsed','0'); }catch(e){}
      } else {
        try{
          const collapsed = localStorage.getItem('nav_collapsed') === '1';
          document.body.classList.toggle('nav-collapsed', collapsed);
        }catch(e){}
      }
      syncNavBtn();
    });
  </script>

  <script>
    (function () {
      function resetSubmissionState(form) {
        delete form.dataset.submitPending;
        delete form.dataset.submitting;
        form.removeAttribute('aria-busy');
        form.querySelectorAll('[data-disabled-by-submit="true"]').forEach(function (control) {
          control.disabled = false;
          control.removeAttribute('data-disabled-by-submit');
        });
      }

      document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-allow-concurrent-submit')) {
          return;
        }

        if (form.dataset.submitPending === 'true' || form.dataset.submitting === 'true') {
          event.preventDefault();
          return;
        }

        // Mark immediately to catch a rapid second click, then wait until all
        // form-specific submit handlers have had a chance to cancel the event.
        form.dataset.submitPending = 'true';
        window.setTimeout(function () {
          if (event.defaultPrevented) {
            resetSubmissionState(form);
            return;
          }

          delete form.dataset.submitPending;
          form.dataset.submitting = 'true';
          form.setAttribute('aria-busy', 'true');
          form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (control) {
            if (!control.disabled) {
              control.disabled = true;
              control.setAttribute('data-disabled-by-submit', 'true');
            }
          });
        }, 0);
      });

      // Browsers can restore a submitted page from their back/forward cache.
      window.addEventListener('pageshow', function () {
        document.querySelectorAll('form[data-submitting="true"], form[data-submit-pending="true"]')
          .forEach(resetSubmissionState);
      });
    })();
  </script>

  @auth
    <script>
      (function () {
        const timeoutMs = @json(max(1, (int) config('session.idle_timeout', 15)) * 60 * 1000);
        const warningMs = Math.min(60 * 1000, Math.floor(timeoutMs / 3));
        const heartbeatMs = Math.max(60 * 1000, Math.floor(timeoutMs / 3));
        const heartbeatUrl = @json(route('session.heartbeat'));
        const timeoutUrl = @json(route('session.timeout'));
        const loginUrl = @json(route('login', ['timeout' => 1]));
        const userKey = @json((string) auth()->id());
        const activityKey = 'pais.session.activity.' + userKey;
        const timeoutLockKey = activityKey + '.timeout-lock';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const warning = document.getElementById('idleSessionWarning');
        const warningText = document.getElementById('idleSessionWarningText');

        let latestActivity = Date.now();
        let lastPersistedActivity = 0;
        let lastHeartbeat = Date.now();
        let heartbeatPending = false;
        let timingOut = false;

        function readStoredNumber(key) {
          try {
            const value = Number(localStorage.getItem(key));
            return Number.isFinite(value) ? value : 0;
          } catch (error) {
            return 0;
          }
        }

        function storeNumber(key, value) {
          try {
            localStorage.setItem(key, String(value));
          } catch (error) {}
        }

        async function sendHeartbeat(now) {
          if (heartbeatPending || timingOut) return;

          heartbeatPending = true;
          lastHeartbeat = now;

          try {
            const response = await fetch(heartbeatUrl, {
              method: 'POST',
              credentials: 'same-origin',
              headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
              }
            });

            if (response.status === 401 || response.redirected) {
              window.location.replace(loginUrl);
            }
          } catch (error) {
            // A temporary network problem must not interrupt the user's work.
            // The next activity after the heartbeat interval will try again.
            lastHeartbeat = 0;
          } finally {
            heartbeatPending = false;
          }
        }

        function recordActivity() {
          if (timingOut) return;

          const now = Date.now();
          latestActivity = now;

          if (warning) warning.hidden = true;

          if ((now - lastPersistedActivity) >= 5000) {
            lastPersistedActivity = now;
            storeNumber(activityKey, now);
          }

          if (
            document.visibilityState === 'visible'
            && (now - lastHeartbeat) >= heartbeatMs
          ) {
            sendHeartbeat(now);
          }
        }

        function endIdleSession() {
          if (timingOut) return;
          timingOut = true;

          const now = Date.now();
          const existingLock = readStoredNumber(timeoutLockKey);

          if (existingLock && (now - existingLock) < 10000) {
            window.setTimeout(function () {
              window.location.replace(loginUrl);
            }, 500);
            return;
          }

          storeNumber(timeoutLockKey, now);

          fetch(timeoutUrl, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
              'X-Requested-With': 'XMLHttpRequest'
            }
          }).finally(function () {
            window.location.replace(loginUrl);
          });
        }

        function checkIdleTime() {
          const sharedActivity = readStoredNumber(activityKey);
          if (sharedActivity > latestActivity) latestActivity = sharedActivity;

          const remainingMs = timeoutMs - (Date.now() - latestActivity);

          if (remainingMs <= 0) {
            endIdleSession();
            return;
          }

          if (warning && warningText && remainingMs <= warningMs) {
            const seconds = Math.max(1, Math.ceil(remainingMs / 1000));
            warningText.textContent = 'You will be signed out in ' + seconds
              + ' second' + (seconds === 1 ? '' : 's')
              + '. Move, type, or tap anywhere to stay signed in.';
            warning.hidden = false;
          } else if (warning) {
            warning.hidden = true;
          }
        }

        ['pointerdown', 'pointermove', 'keydown', 'scroll', 'touchstart']
          .forEach(function (eventName) {
            window.addEventListener(eventName, recordActivity, {passive: true});
          });

        window.addEventListener('storage', function (event) {
          if (event.key !== activityKey) return;
          const sharedActivity = Number(event.newValue);
          if (Number.isFinite(sharedActivity) && sharedActivity > latestActivity) {
            latestActivity = sharedActivity;
            if (warning) warning.hidden = true;
          }
        });

        storeNumber(activityKey, latestActivity);
        window.setInterval(checkIdleTime, 1000);
      })();
    </script>
  @endauth

  @auth
    <script src="{{ asset('js/page-comforts.js') }}?v={{ @filemtime(public_path('js/page-comforts.js')) ?: 1 }}" defer></script>
  @endauth
  @if(! empty($farmerMessageAlerts))
    {{-- New farmer messages: a light count check while the user is active; no message text is fetched. --}}
    <span hidden data-farmer-message-alerts data-url="{{ route('farmer-messages.unread') }}" data-inbox="{{ route('farmer-messages.index') }}" data-count="{{ (int) ($farmerMessageUnread ?? 0) }}"></span>
    <script src="{{ asset('js/farmer-message-alerts.js') }}?v={{ @filemtime(public_path('js/farmer-message-alerts.js')) ?: 1 }}" defer></script>
  @endif
  @stack('scripts')
  @include('partials.form-feedback')
  @if($showOfficeAssistant)
    @include('partials.office-assistant')
    <script src="{{ asset('js/office-assistant.js') }}?v={{ filemtime(public_path('js/office-assistant.js')) }}" defer></script>
  @endif
</body>
</html>
