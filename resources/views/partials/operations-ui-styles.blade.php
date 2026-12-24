@include('partials.design-tokens')
<style>
  :root{--module-ink:var(--ui-text);--module-muted:var(--ui-text-muted);--module-border:var(--ui-border);--module-soft:var(--ui-surface-subtle);--module-green:var(--ui-primary);--module-green-dark:var(--ui-primary-hover);--module-green-soft:var(--ui-primary-soft);--module-blue:var(--ui-info);--module-blue-soft:var(--ui-info-soft);--module-amber:var(--ui-warning);--module-amber-soft:var(--ui-warning-soft);--module-red:var(--ui-danger);--module-red-soft:var(--ui-danger-soft)}
  .module-page{display:flex;flex-direction:column;gap:24px;color:var(--module-ink);font-size:14px;line-height:1.5}
  .module-header{display:flex;align-items:flex-end;justify-content:space-between;gap:22px;padding:20px 24px;border:1px solid var(--module-border);border-radius:var(--ui-radius-panel);background:var(--ui-surface);box-shadow:none}
  .module-eyebrow{display:flex;align-items:center;gap:7px;color:var(--module-green);font-size:12px;font-weight:700;letter-spacing:.075em;text-transform:none}
  .module-eyebrow:before{content:"";width:7px;height:7px;border-radius:50%;background:#42a363;box-shadow:0 0 0 4px rgba(66,163,99,.12);display:none}
  .module-header h1{margin:7px 0 4px;color:var(--module-ink);font-size:clamp(25px,3vw,34px);line-height:1.08;font-weight:700;letter-spacing:-.035em}
  .module-header p{max-width:680px;margin:0;color:var(--module-muted);font-size:14px;line-height:1.5}
  .module-header>:first-child:not(:last-child){flex:1 1 340px;min-width:0}
  .module-actions{display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap}
  .module-button{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:44px;padding:10px 16px;border:1px solid var(--module-border);border-radius:8px;color:#34443a;background:#fff;font-size:14px;font-weight:500;text-decoration:none;cursor:pointer;transition:background .15s ease, border-color .15s ease}
  .module-button svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
  .module-button:hover{color:var(--module-green);border-color:#a5bbad;background:#f9fbf9}
  .module-button-primary{color:#fff;border-color:var(--module-green);background:var(--module-green)}
  .module-button-primary:hover{color:#fff;border-color:var(--module-green-dark);background:var(--module-green-dark)}
  .module-button-danger{color:var(--module-red);border-color:#efcaca;background:#fff}
  .module-button-danger:hover{color:#982f2f;border-color:#e5aaaa;background:#fff7f7}
  .module-button-small{min-height:38px;padding:8px 10px;font-size:12px}
  .module-alert{padding:11px 13px;border:1px solid var(--successBorder);border-radius:9px;color:var(--successText);background:var(--successBg);font-size:12px;font-weight:700}
  .module-alert-error{color:var(--dangerText);border-color:var(--dangerBorder);background:var(--dangerBg)}
  .module-alert ul{margin:6px 0 0 18px;padding:0}
  .module-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:11px}
  .module-kpi{min-width:0;padding:15px 16px;border:1px solid var(--module-border);border-radius:10px;background:#fff;box-shadow:0 2px 8px rgba(20,40,27,.025)}
  .module-kpi-top{display:flex;align-items:center;justify-content:space-between;gap:8px}
  .module-kpi-label{color:var(--module-muted);font-size:12px;font-weight:500;letter-spacing:.055em;text-transform:none}
  .module-kpi-icon{width:29px;height:29px;display:grid;place-items:center;border-radius:7px;color:var(--module-green);background:var(--module-green-soft)}
  .module-kpi-icon svg{width:15px;height:15px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
  .module-kpi-icon-blue{color:var(--module-blue);background:var(--module-blue-soft)}
  .module-kpi-icon-amber{color:var(--module-amber);background:var(--module-amber-soft)}
  .module-kpi-icon-red{color:var(--module-red);background:var(--module-red-soft)}
  .module-kpi strong{display:block;margin:13px 0 5px;color:var(--module-ink);font-size:30px;line-height:1;font-weight:500;letter-spacing:-.03em}
  .module-kpi strong small{font-size:12px;letter-spacing:0;color:var(--module-muted)}
  .module-kpi>small{display:block;overflow:hidden;color:var(--module-muted);font-size:12px;line-height:1.35;text-overflow:ellipsis;white-space:nowrap}
  .module-panel{overflow:hidden;border:1px solid var(--module-border);border-radius:11px;background:#fff;box-shadow:0 2px 8px rgba(20,40,27,.025)}
  .module-panel-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding:14px 16px;border-bottom:1px solid var(--module-border)}
  .module-panel-head h2{margin:0;color:var(--module-ink);font-size:18px;font-weight:700;letter-spacing:-.015em}
  .module-panel-head p{margin:4px 0 0;color:var(--module-muted);font-size:14px;line-height:1.4}
  .module-panel-tag{padding:5px 8px;border-radius:6px;color:#526057;background:var(--module-soft);font-size:12px;font-weight:700;white-space:nowrap}
  .module-filter{padding:14px 16px;background:#fff}
  .module-filter-grid{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:10px}
  .module-field{grid-column:span 3;min-width:0}
  .module-field-wide{grid-column:span 4}
  .module-field-search{grid-column:span 4}
  .module-field label{display:block;margin:0 0 8px;color:#5d6a62;font-size:14px;font-weight:500;letter-spacing:normal;text-transform:none}
  .module-input{width:100%;height:44px;padding:0 10px;border:1px solid var(--ui-control-border);border-radius:var(--ui-radius-control);color:var(--module-ink);background:#fff;font:inherit;font-size:16px;outline:none}
  .module-input[type="date"],.module-input[type="number"]{padding-right:8px}
  .module-input:focus{border-color:#72a084;box-shadow:0 0 0 3px rgba(23,100,58,.08)}textarea.module-input{height:auto;min-height:112px;padding:10px;resize:vertical}
  /* Filters share each row evenly, so a short last row never leaves a gap. */
  @media(min-width:821px){.module-filter-grid{display:flex;flex-wrap:wrap}.module-filter-grid>.module-field{flex:1 1 168px;max-width:340px}.module-filter-grid>.module-field-search{flex:2 1 280px;max-width:none}}
  /* A field may be a wrapping label; its control keeps a normal weight. */
  label.module-field{display:block;color:#5d6a62;font-size:14px;font-weight:500}
  label.module-field>span{display:block;margin:0 0 8px}
  label.module-field>.module-input{font-weight:400}
  .module-filter-toggle{display:none}
  .module-search-wrap{position:relative}
  .module-search-wrap svg{position:absolute;left:10px;top:50%;width:15px;height:15px;transform:translateY(-50%);fill:none;stroke:#7a877f;stroke-width:2}
  .module-search-wrap .module-input{padding-left:33px}
  .module-filter-actions{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:11px;padding-top:11px;border-top:1px solid #edf1ee}
  .module-filter-actions>span{color:var(--module-muted);font-size:12px}
  .module-filter-buttons{display:flex;gap:7px;flex-wrap:wrap}
  .module-active-filter{color:var(--module-green);font-weight:700}
  .module-analytics-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
  .module-chart{overflow:hidden;border:1px solid var(--module-border);border-radius:10px;background:#fff}
  .module-chart-head{padding:13px 15px;border-bottom:1px solid var(--module-border)}
  .module-chart-head h3{margin:0;color:var(--module-ink);font-size:12px;font-weight:700}
  .module-chart-head p{margin:3px 0 0;color:var(--module-muted);font-size:12px}
  .module-chart-body{position:relative;height:245px;padding:13px}
  .module-chart-body canvas{width:100%!important;height:100%!important}
  .module-chart-empty{position:absolute;inset:13px;display:grid;place-items:center;border:1px dashed #ccd6cf;border-radius:7px;color:var(--module-muted);background:rgba(255,255,255,.9);font-size:12px;text-align:center}
  .module-more{border:1px solid var(--module-border);border-radius:10px;background:#fff}
  .module-more>summary{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 20px;list-style:none;color:var(--module-ink);font-size:14px;font-weight:700;cursor:pointer;min-height:44px}
  .module-more>summary::-webkit-details-marker{display:none}
  .module-more>summary:after{content:"+";color:var(--module-green);font-size:17px}
  .module-more[open]>summary:after{content:"−"}
  .module-more-content{padding:0 12px 12px}
  .module-table-tools{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 15px;border-bottom:1px solid var(--module-border);background:#fff}
  .module-table-tools strong{color:var(--module-ink);font-size:12px}
  .module-table-tools span{display:block;margin-top:2px;color:var(--module-muted);font-size:12px}
  .module-table-scroll{overflow:auto;position:relative}
  .module-table{width:100%;min-width:960px;border-collapse:collapse}
  .module-table th{padding:10px 12px;border-bottom:1px solid var(--module-border);color:var(--module-muted);background:#f8faf8;font-size:13px;font-weight:500;letter-spacing:normal;text-align:left;text-transform:none;white-space:nowrap}
  .module-table td{padding:12px;border-bottom:1px solid #edf1ee;color:#435047;font-size:14px;vertical-align:middle;line-height:1.5}
  .module-table tbody tr:last-child td{border-bottom:0}
  .module-table tbody tr:not(.module-detail-row):hover td{background:#fbfcfb}
  .module-table td strong{color:var(--module-ink);font-weight:500}
  .module-table td small{display:block;margin-top:3px;color:var(--module-muted);font-size:12px;line-height:1.35}
  .module-table .module-numeric{text-align:right}
  .module-person{display:flex;align-items:center;gap:9px;min-width:190px}
  .module-avatar{width:31px;height:31px;display:grid;place-items:center;flex:0 0 auto;border-radius:8px;color:#fff;background:#285a3b;font-size:12px;font-weight:700}
  .module-person-copy{min-width:0}
  .module-person-copy strong,.module-person-copy small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .module-mono{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace!important}
  .module-badge{display:inline-flex;align-items:center;min-height:21px;padding:3px 7px;border-radius:999px;color:#526057;background:#edf1ee;font-size:12px;font-weight:700;white-space:nowrap}
  .module-badge-green{color:var(--module-green);background:var(--module-green-soft)}
  .module-badge-blue{color:var(--module-blue);background:var(--module-blue-soft)}
  .module-badge-amber{color:var(--module-amber);background:var(--module-amber-soft)}
  .module-badges{display:flex;gap:4px;flex-wrap:wrap}
  .module-row-actions{display:flex;justify-content:flex-end;gap:5px;white-space:nowrap}
  .module-detail-row td{padding:0;background:#f8faf8}
  .module-detail-row[hidden]{display:none}
  .module-detail-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:0;padding:5px 12px 12px}
  .module-detail-grid div{min-width:0;padding:10px;border-right:1px solid #e4eae6;border-bottom:1px solid #e4eae6}
  .module-detail-grid div:nth-child(5n){border-right:0}
  .module-detail-grid dt{color:var(--module-muted);font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:none}
  .module-detail-grid dd{margin:4px 0 0;overflow-wrap:anywhere;color:var(--module-ink);font-size:12px;font-weight:700}
  .module-empty{display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:180px;padding:28px;text-align:center}
  .module-empty-icon{width:44px;height:44px;display:grid;place-items:center;margin-bottom:10px;border-radius:12px;color:var(--module-green);background:var(--module-green-soft)}
  .module-empty-icon svg{width:21px;height:21px;fill:none;stroke:currentColor;stroke-width:1.8}
  .module-empty strong{color:var(--module-ink);font-size:12px}
  .module-empty span{max-width:360px;margin:5px 0 12px;color:var(--module-muted);font-size:12px;line-height:1.5}
  .module-action-menu{position:relative;display:inline-block}
  .module-action-menu>summary{width:44px;height:44px;display:grid;place-items:center;border:1px solid var(--module-border);border-radius:7px;color:#58665d;background:#fff;list-style:none;cursor:pointer;font-size:16px;font-weight:700;min-width:44px;min-height:44px}
  .module-action-menu>summary::-webkit-details-marker{display:none}
  .module-action-menu[open]>summary{color:var(--module-green);border-color:#9db6a7}
  .module-action-menu-list{position:absolute;right:0;z-index:20;width:155px;margin-top:5px;padding:5px;border:1px solid var(--module-border);border-radius:8px;background:#fff;box-shadow:0 14px 35px rgba(17,33,22,.16)}
  .module-action-menu-list a,.module-action-menu-list button{display:flex;width:100%;padding:8px;border:0;border-radius:6px;color:#34443a;background:transparent;font:inherit;font-size:14px;font-weight:700;text-decoration:none;cursor:pointer;min-height:44px}
  .module-action-menu-list a:hover,.module-action-menu-list button:hover{background:var(--module-soft)}
  .module-action-menu-list .danger{color:var(--module-red)}
  /* Less-used page actions, so the header shows only what people do most. */
  .module-header-menu{position:relative}
  .module-header-menu>summary{list-style:none}
  .module-header-menu>summary::-webkit-details-marker{display:none}
  .module-header-menu>summary::after{content:"";width:7px;height:7px;margin:-3px 2px 0;border:solid currentColor;border-width:0 1.8px 1.8px 0;transform:rotate(45deg)}
  .module-header-menu[open]>summary{color:var(--module-green);border-color:#9db6a7;background:var(--module-soft)}
  .module-header-menu .module-action-menu-list{width:max-content;min-width:220px;max-width:min(320px,calc(100vw - 40px))}
  .module-header-menu .module-action-menu-list a{align-items:center;font-weight:500}
  .module-pagination{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 15px;border-top:1px solid var(--module-border);background:#fff}
  .module-pagination-meta{color:var(--module-muted);font-size:12px}
  .module-pagination .agri-pagination{margin-left:auto!important}
  .module-pagination a,.module-pagination span{box-shadow:none}
  .module-pagination svg{width:14px;height:14px}
  .module-form-shell{display:grid;grid-template-columns:minmax(0,1fr) 290px;gap:24px;align-items:start;max-width:1120px;margin:0 auto;width:100%}
  .module-form-main{display:flex;flex-direction:column;gap:24px;min-width:0}
  .module-form-section{overflow:hidden;border:1px solid var(--module-border);border-radius:11px;background:#fff}
  .module-form-section-head{display:flex;align-items:flex-start;gap:11px;padding:20px 24px;border-bottom:1px solid var(--module-border);background:#fbfcfb}
  .module-step{width:26px;height:26px;display:grid;place-items:center;flex:0 0 auto;border-radius:7px;color:var(--ui-on-accent);background:var(--ui-accent);font-size:12px;font-weight:700}
  .module-form-section-head h2{margin:0;color:var(--module-ink);font-size:18px;font-weight:700}
  .module-form-section-head p{margin:3px 0 0;color:var(--module-muted);font-size:14px;line-height:1.4}
  .module-form-body{padding:24px}
  .module-form-grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:16px}
  .module-form-field{grid-column:span 3;min-width:0}
  .module-form-field-third{grid-column:span 2}
  .module-form-field-full{grid-column:1/-1}
  .module-form-field label{display:block;margin:0 0 8px;color:#45534a;font-size:14px;font-weight:500}
  .module-required{color:var(--module-red)}
  .module-hint{margin-top:5px;color:var(--module-muted);font-size:12px;line-height:1.4}
  .module-form-aside{position:sticky;top:16px;display:flex;flex-direction:column;gap:12px}
  .module-aside-card{padding:14px;border:1px solid var(--module-border);border-radius:10px;background:#fff}
  .module-aside-card h3{margin:0 0 8px;color:var(--module-ink);font-size:12px;font-weight:700}
  .module-aside-card p,.module-aside-card li{color:var(--module-muted);font-size:12px;line-height:1.5}
  .module-aside-card p{margin:0}
  .module-aside-card ol,.module-aside-card ul{margin:0;padding-left:17px}
  .module-aside-card li+li{margin-top:5px}
  .module-form-actions{display:flex;align-items:center;justify-content:flex-end;gap:8px;padding:16px 24px;border-top:1px solid var(--module-border);background:#fbfcfb;flex-wrap:wrap}
  .module-preview-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-top:13px}
  .module-preview-item{min-width:0;padding:10px;border:1px solid #e3e9e5;border-radius:8px;background:#fbfcfb}
  .module-preview-item-wide{grid-column:span 3}
  .module-preview-item span{display:block;color:var(--module-muted);font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:none}
  .module-preview-item strong{display:block;margin-top:4px;color:var(--module-ink);font-size:12px;white-space:normal;overflow-wrap:anywhere}
  .module-dropzone{display:flex;align-items:center;gap:13px;padding:18px;border:1px dashed #9eb1a5;border-radius:9px;background:#f9fbf9}
  .module-dropzone-icon{width:40px;height:40px;display:grid;place-items:center;flex:0 0 auto;border-radius:9px;color:var(--module-green);background:var(--module-green-soft)}
  .module-dropzone-icon svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.8}
  .module-dropzone input{width:100%;font-size:12px}
  @media(max-width:1180px){.module-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
  .module-form-shell{grid-template-columns:1fr}
  .module-form-aside{position:static;display:grid;grid-template-columns:repeat(2,minmax(0,1fr))}
  .module-detail-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
  .module-detail-grid div:nth-child(5n){border-right:1px solid #e4eae6}
  .module-detail-grid div:nth-child(3n){border-right:0}}
  @media(max-width:820px){.module-header{align-items:flex-start;flex-direction:column}
  .module-header>:first-child:not(:last-child){flex:0 1 auto}
  .module-actions{justify-content:flex-start}
  .module-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
  .module-field,.module-field-wide,.module-field-search{grid-column:span 1}
  .module-field-search{grid-column:1/-1}
  .module-analytics-grid{grid-template-columns:1fr}
  .module-chart-body{height:230px}
  .module-form-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
  .module-form-field,.module-form-field-third{grid-column:span 1}
  .module-form-field-full{grid-column:1/-1}}
  @media(max-width:560px){.module-header{padding:15px}
  /* Phones: secondary actions share a row; the primary action and notices span the width. */
  .module-actions{width:100%;justify-content:stretch}
  .module-actions .module-button{flex:1 1 calc(50% - 4px);min-height:44px;padding-inline:8px;justify-content:center;text-align:center;white-space:normal;font-size:13px}
  .module-actions>.module-button-primary,.module-actions>:not(.module-button,.module-header-menu,form){flex:1 1 100%}
  .module-actions>.module-button-primary{font-size:14px}
  .module-actions>.module-header-menu{flex:1 1 calc(50% - 4px)}
  .module-button-small{min-height:44px}
  /* Two figures per row keep summaries on one screen. */
  .module-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}
  .module-kpis>.module-kpi:last-child:nth-child(odd){grid-column:1/-1}
  .module-filter-grid{grid-template-columns:1fr}
  .module-field,.module-field-wide,.module-field-search{grid-column:1/-1}
  .module-filter-actions{align-items:flex-start;flex-direction:column}
  .module-filter-buttons,.module-filter-buttons .module-button{width:100%}
  .module-filter-toggle{grid-column:1/-1;display:flex;align-items:center;justify-content:space-between;width:100%;min-height:44px;padding:8px 14px;border:1px solid var(--module-border);border-radius:8px;color:var(--module-ink);background:var(--module-soft);font:inherit;font-size:14px;font-weight:600;cursor:pointer}
  .module-filter-toggle span:last-child{color:var(--module-green);font-size:20px;line-height:1}
  .is-filters-closed .module-field:not(.module-field-search),.is-filters-closed>.module-more{display:none}
  .module-header-menu>summary{width:100%}
  .module-header-menu .module-action-menu-list{min-width:min(240px,calc(100vw - 48px))}
  .module-panel-head{padding:14px}
  .module-panel-head p{font-size:13px}
  .module-form-grid,.module-form-aside,.module-preview-grid{grid-template-columns:1fr}
  .module-form-field,.module-form-field-third,.module-form-field-full,.module-preview-item-wide{grid-column:1}
  .module-form-actions{align-items:stretch;flex-direction:column}
  .module-form-actions .module-button{width:100%}
  .module-detail-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
  .module-detail-grid div:nth-child(3n){border-right:1px solid #e4eae6}
  .module-detail-grid div:nth-child(2n){border-right:0}
  .module-pagination{align-items:flex-start;flex-direction:column}
  .module-pagination nav{margin-left:0;width:100%}}
  .module-page :is(a,button,input,select,textarea,summary):focus-visible { outline:3px solid var(--ui-focus); outline-offset:3px; }
  .module-input[aria-invalid="true"] { border-color:var(--ui-danger); }
  .module-hint.module-required { color:var(--ui-danger); }
  .module-page details > summary { cursor:pointer; }
  .module-form-shell:not(:has(> .module-form-aside)) { grid-template-columns:minmax(0,1fr); max-width:960px; }
  .module-page [hidden] { display:none !important; }
  .module-form-section:has(> summary) > summary { list-style:none; cursor:pointer; }
  .module-form-section:has(> summary) > summary::-webkit-details-marker { display:none; }
  .module-form-section:has(> summary) > summary::after { content:'+'; margin-left:auto; font-size:20px; }
  .module-form-section[open]:has(> summary) > summary::after { content:'−'; }
  .module-error-link { color:inherit; text-decoration:underline; text-underline-offset:3px; }
  @media(max-width:600px) { .module-form-body,.module-form-section-head,.module-form-actions { padding:16px; } .module-form-grid { grid-template-columns:1fr; } .module-form-field,.module-form-field-third,.module-form-field-full { grid-column:1/-1; } .module-form-actions .module-button { min-height:44px; } }
  .module-scope-note { display:flex; align-items:center; flex-wrap:wrap; gap:4px 8px; color:var(--ui-text); font-size:13px; overflow-wrap:anywhere; }
  .module-header .module-scope-note { margin-top:10px; color:var(--ui-text); font-size:13px; }
  .module-scope-note strong { font-weight:500; }
  .module-filter-summary { display:flex; align-items:center; flex-wrap:wrap; gap:8px; min-width:0; }
  .module-filter-chip { display:inline-flex; align-items:center; gap:8px; min-height:44px; max-width:100%; padding:8px 12px; border:1px solid var(--ui-control-border); border-radius:var(--ui-radius-control); color:var(--ui-primary); background:var(--ui-primary-soft); font-size:13px; line-height:1.5; text-decoration:none; overflow-wrap:anywhere; }
  .module-filter-chip:hover { color:var(--ui-primary-hover); background:var(--ui-accent-soft); }
  .module-filter-chip > span { min-width:0; }
  .module-kpis-compact .module-kpi { box-shadow:none; }
  .module-kpis-compact .module-kpi > small { white-space:normal; overflow-wrap:anywhere; }
  .module-kpis-compact .module-kpi strong { font-variant-numeric:tabular-nums; overflow-wrap:anywhere; }
  @media(max-width:600px) {
    .module-kpis.module-kpis-compact { grid-template-columns:repeat(2,minmax(0,1fr)); gap:8px; }
    .module-kpis-compact .module-kpi { padding:12px; }
    .module-kpis-compact .module-kpi-icon { display:none; }
    .module-kpis-compact .module-kpi-label { letter-spacing:normal; }
    .module-kpis-compact .module-kpi strong { font-size:26px; margin-top:8px; }
  }
  /* Opt-in phone/tablet reflow for wide record tables (the cooperative directory pattern, shared).
     Add module-table-cards to a module-table, explicit ARIA table roles (a changed display can drop
     native table semantics in some browsers), and an aria-hidden module-cell-label in each value cell.
     Cells span the card by default; module-cell-half pairs short values; module-cell-actions holds row
     actions. Everything is scoped to module-table-cards, so tables without it are unchanged. */
  .module-cell-label { display:none; }
  @media(max-width:900px) {
    .module-table.module-table-cards { display:block; min-width:0; }
    .module-table.module-table-cards > thead { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip-path:inset(50%); white-space:nowrap; border:0; }
    .module-table.module-table-cards > tbody { display:block; }
    .module-table.module-table-cards > tbody > tr { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px 16px; padding:16px; border-bottom:1px solid var(--ui-border); }
    .module-table.module-table-cards > tbody > tr:last-child { border-bottom:0; }
    .module-table.module-table-cards > tbody > tr > td { display:block; grid-column:1/-1; min-width:0; max-width:none; padding:0; border:0; overflow-wrap:anywhere; }
    .module-table.module-table-cards > tbody > tr > td.module-cell-half { grid-column:auto; }
    .module-table.module-table-cards > tbody > tr > td.module-numeric { text-align:left; }
    .module-table.module-table-cards tbody tr:not(.module-detail-row):hover td { background:transparent; }
    .module-table-cards .module-cell-label { display:block; margin-bottom:4px; color:var(--ui-text-muted); font-size:12px; font-weight:500; line-height:1.4; }
    .module-table-cards .module-person { min-width:0; align-items:flex-start; }
    .module-table-cards .module-person-copy strong,.module-table-cards .module-person-copy small { white-space:normal; overflow-wrap:anywhere; }
    .module-table-cards .module-badge { max-width:100%; white-space:normal; overflow-wrap:anywhere; }
    .module-table-cards .module-button { min-height:44px; }
    .module-table-cards .module-cell-actions { position:relative; padding-top:12px; border-top:1px solid var(--ui-border); }
    .module-table-cards .module-cell-actions > .module-button { width:100%; }
    .module-table-cards .module-cell-actions .module-row-actions { justify-content:flex-start; flex-wrap:wrap; gap:8px; white-space:normal; }
    .module-table-cards .module-cell-actions .module-row-actions > .module-button,.module-table-cards .module-cell-actions .module-row-actions > form { flex:1 1 0; min-width:0; }
    .module-table-cards .module-cell-actions .module-row-actions > form { display:flex; margin:0; }
    .module-table-cards .module-cell-actions .module-row-actions > form > .module-button { width:100%; }
    /* A row menu opens upward across the card so it never runs past the last card into the panel edge. */
    .module-table-cards .module-cell-actions .module-action-menu { position:static; }
    .module-table-cards .module-cell-actions .module-action-menu-list { top:auto; right:0; bottom:100%; left:0; width:auto; margin:0 0 8px; }
  }
  @media(max-width:560px) { .module-kpi { padding:13px 12px; } .module-kpi strong { font-size:24px; overflow-wrap:anywhere; } .module-kpi>small { white-space:normal; } }
  @media(max-width:359px) { .module-kpis { grid-template-columns:1fr; } .module-actions .module-button { flex-basis:100%; } }
  @media(prefers-reduced-motion:reduce) { .module-page * { transition:none!important; } }
</style>
