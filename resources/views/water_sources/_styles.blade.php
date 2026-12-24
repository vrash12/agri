<style>
  .module-badge-red{color:#a63835;background:#fdeceb}
  .water-type-summary{display:flex;flex-wrap:wrap;gap:6px;padding:12px 16px}
  .water-type-chip{display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:999px;color:#21465f;background:#e8f2f9;font-size:12px;font-weight:700}
  .water-filter-grid{display:grid;grid-template-columns:minmax(220px,1.6fr) repeat(4,minmax(140px,1fr)) auto;gap:10px;align-items:end}
  .water-filter-grid>.module-field{grid-column:auto}
  .water-filter-actions{display:flex;gap:7px}
  .water-coordinates{color:#66746c;font-size:12px}
  .water-details summary{cursor:pointer;color:#17643a;font-size:12px;font-weight:700}
  .water-details dl{display:grid;gap:4px;margin:6px 0 0}
  .water-details dt{color:#66746c;font-size:12px;font-weight:700}
  .water-details dd{margin:0;overflow-wrap:anywhere;font-size:12px}
  .water-map-panel{display:grid;gap:8px}
  .water-map-toolbar{display:flex;flex-wrap:wrap;gap:7px}
  .water-map-canvas{width:100%;height:380px;border:1px solid #d7e4da;border-radius:10px;background:#eef3ef}
  .water-area-summary{margin:0;color:#35463c;font-size:13px}
  @media(max-width:1100px){.water-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.water-filter-actions{grid-column:1/-1}}
  @media(max-width:700px){
    .water-filter-grid{grid-template-columns:1fr}
    .water-filter-actions .module-button{flex:1 1 0}
    .water-table thead{display:none}
    .water-table tr,.water-table td{display:block;width:100%}
    .water-table tr{padding:8px 0;border-bottom:1px solid #e4eae6}
    .water-table td{border:0;padding:6px 12px}
    .water-table td[data-label]:before{content:attr(data-label);display:block;color:#66746c;font-size:12px;font-weight:700}
    .water-map-canvas{height:300px}
  }
</style>
