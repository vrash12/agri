const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const api = require('../../public/js/parcel-map-insights.js');
const origin = 'https://example.test';
const selection = {plotId: '17', farmerId: '8', year: 2026, season: 'wet', label: 'Synthetic parcel'};
function briefing(id = '17', overrides = {}) {
  return {headline: 'Review saved evidence', context: 'Rice / Palay · 2026 wet season', limits: 'No AI used. Verify in the field.',
    period: {year:2026, season:'wet'}, checked_at: '2026-11-25T05:00:00Z',
    next_step: {title:'Record a field check', text:'Confirm water supply.', source:'Field-check guidance'},
    items:[{key:'crop', title:'Crop this season', status:'available', scope:'Parcel crop record', text:'Rice is recorded.', lines:[]},
      {key:'satellite',title:'Satellite trend',status:'unavailable',scope:'Saved checks',text:'No usable observations.',lines:[]}],
    advice:{available:true,url:origin+'/farm-plots/'+id+'/agronomy/advice',reason:null}, links:[], ...overrides};
}
function advice(overrides = {}) { return {purpose:'crop_care',answer:'Inspect the field.\n1. Check water supply.\n2. Ask the agriculture office.',delivery:'ai',sources:[{title:'Reviewed irrigation guide'}],...overrides}; }
function comparison(overrides = {}) { return {period:{year:2026,season:'wet'},checked_at:'2026-11-25T05:00:00Z',summary:'Side-by-side saved evidence; no ranking.',limits:'Evidence dates may differ.',
  parcels:[{...briefing(),label:'Parcel A',name:'Synthetic parcel'},{...briefing(),label:'Parcel B',name:'Other synthetic parcel'}],...overrides}; }
const comparable={...selection,compareOptions:[{plotId:'18',label:'Other synthetic parcel'},{plotId:'19',label:'Third synthetic parcel'}]};
function response(data, status = 200, retry = null) { return {ok:status >= 200 && status < 300, status, json:async()=>data, headers:{get:()=>retry}}; }
function setup(fetch) {
  const calls = [];
  const controller = api.create({origin, briefingUrl:origin+'/farm-plots/__ID__/agronomy/briefing', adviceUrl:origin+'/farm-plots/__ID__/agronomy/advice', comparisonUrl:origin+'/farm-plots/__ID__/agronomy/comparison',csrf:'synthetic-csrf',
    fetch:async(url,options)=>{calls.push({url,options});return fetch(url,options);}});
  return {controller,calls};
}
test('opening a parcel reads only saved evidence; AI requires explicit action and sends period and purpose only', async()=>{
  const {controller,calls} = setup(async(_,options)=>response(options.method==='POST'?advice():briefing()));
  await controller.open(selection);
  assert.equal(calls.length,1);assert.equal(controller.state.status,'ready');assert.equal(controller.state.ai.status,'idle');
  assert.match(calls[0].url,/\/17\/agronomy\/briefing\?year=2026&season=wet$/);
  assert.equal(calls[0].options.credentials,'same-origin');assert.equal(calls[0].options.method,undefined);
  await controller.ask();assert.equal(calls.length,2);assert.equal(controller.state.ai.status,'ready');
  assert.deepEqual(JSON.parse(calls[1].options.body),{year:2026,season:'wet',purpose:'crop_care'});
  assert.equal(calls[1].options.headers['X-CSRF-TOKEN'],'synthetic-csrf');
  assert.ok(!calls[1].options.body.includes('Synthetic'));assert.ok(!calls[1].options.body.includes('17'));
});
test('disabled and missing-crop AI stays local and preserves the usable summary', async()=>{
  const {controller,calls} = setup(async()=>response(briefing('17',{advice:{available:false,reason:'Record this season’s crop first.'}})));
  await controller.open(selection);await controller.ask();assert.equal(calls.length,1);assert.equal(controller.state.status,'ready');
});
test('duplicate AI clicks do not issue duplicate paid requests', async()=>{
  let resolve;
  const {controller,calls} = setup(async(_,options)=>options.method==='POST'?new Promise(r=>resolve=r):response(briefing()));
  await controller.open(selection);const first=controller.ask();await controller.ask();assert.equal(calls.length,2);
  resolve(response(advice()));await first;assert.equal(controller.state.ai.status,'ready');
});
test('late parcel responses cannot replace a newer parcel', async()=>{
  const pending=[];
  const {controller,calls}=setup(()=>new Promise(r=>pending.push(r)));
  const first=controller.open(selection), second=controller.open({...selection,plotId:'18'});
  assert.equal(calls[0].options.signal.aborted,true);
  pending[1](response(briefing('18')));await second;pending[0](response(briefing('17')));await first;
  assert.equal(controller.state.selection.plotId,'18');assert.match(controller.state.data.advice.url,/\/18\//);
});
test('closing, changing context or navigating discards pending AI and private evidence', async()=>{
  let resolve;
  const {controller,calls}=setup(async(_,options)=>options.method==='POST'?new Promise(r=>resolve=r):response(briefing()));
  await controller.open(selection);const pending=controller.ask();controller.invalidate();
  assert.equal(calls[1].options.signal.aborted,true);resolve(response(advice()));await pending;
  assert.equal(controller.state.open,false);assert.equal(controller.state.data,null);assert.equal(controller.state.ai.data,null);assert.equal(controller.state.selection,null);
});
test('an old AI answer cannot attach itself to a newly selected parcel', async()=>{
  let resolve;
  const {controller}=setup(async(url,options)=>options.method==='POST'?new Promise(r=>resolve=r):response(briefing(url.includes('/18/')?'18':'17')));
  await controller.open(selection);const pending=controller.ask();await controller.open({...selection,plotId:'18'});
  resolve(response(advice()));await pending;assert.equal(controller.state.selection.plotId,'18');assert.equal(controller.state.ai.status,'idle');
});
test('malformed or wrong-period evidence fails visibly instead of appearing empty', async()=>{
  for(const invalid of [null,{},briefing('17',{period:{year:2025,season:'wet'}}),briefing('17',{items:[]}),briefing('17',{items:[{title:'Broken'}]})]) {
    const {controller,calls}=setup(async()=>response(invalid));await controller.open(selection);await controller.ask();
    assert.equal(controller.state.status,'error');assert.match(controller.state.error,/incomplete|different period/);assert.equal(calls.length,1);
  }
});

test('oversized saved evidence is rejected in full rather than silently trimmed', async()=>{
  const data=briefing();data.items[0].lines=Array.from({length:8},()=> 'é'.repeat(3000));
  const {controller}=setup(async()=>response(data));await controller.open(selection);
  assert.equal(controller.state.status,'error');assert.equal(controller.state.data,null);
  assert.match(controller.state.error,/incomplete/);
});
test('unsafe or unexpected advice endpoints never receive a POST', async()=>{
  for(const url of ['https://foreign.test/advice','javascript:alert(1)',origin+'/farm-plots/18/agronomy/advice',origin+'/accounts/delete','https://user:pass@example.test/farm-plots/17/agronomy/advice']) {
    const {controller,calls}=setup(async()=>response(briefing('17',{advice:{available:true,url}})));
    await controller.open(selection);await controller.ask();assert.equal(calls.length,1);assert.equal(controller.state.ai.status,'error');
  }
});
test('failed requests, session loss, limits and retry keep meaningful states', async()=>{
  for(const status of [401,403,404,419,422,429,500]) {
    let fail=true;const {controller}=setup(async()=>fail?response({},status,'45'):response(briefing()));
    await controller.open(selection);assert.equal(controller.state.status,'error');assert.ok(controller.state.error.length>20);
    fail=false;await controller.retry();assert.equal(controller.state.status,'ready');
  }
  assert.match(api.errorMessage(429,'45',true),/45 seconds/);
  assert.match(api.errorMessage(503,null,true),/still use the saved evidence/);
});
test('provider output must contain known delivery and sources before it is shown', async()=>{
  for(const invalid of [{},advice({answer:''}),advice({delivery:'invented'}),advice({sources:[]})]) {
    const {controller}=setup(async(_,options)=>response(options.method==='POST'?invalid:briefing()));
    await controller.open(selection);await controller.ask();assert.equal(controller.state.ai.status,'error');assert.equal(controller.state.ai.data,null);
  }
});
function element(tag) { return {tag,dataset:{},children:[],textContent:'',attributes:{},append(...children){this.children.push(...children);},replaceChildren(...children){this.children=children;},setAttribute(k,v){this.attributes[k]=v;}}; }
function flatten(el) { return [el,...el.children.flatMap(flatten)]; }
const doc={createElement:element};

function mounted(fetch) {
  const ids=[...fs.readFileSync(require.resolve('../../resources/views/farmers/partials/map-insights.blade.php'),'utf8').matchAll(/id="([^"]+)"/g)].map(match=>match[1]);
  function events(object) {
    const listeners={};object.addEventListener=(name,fn)=>{(listeners[name]??=[]).push(fn);};
    object.fire=(name,event={})=>{for(const fn of listeners[name]||[])fn(event);};return object;
  }
  const document=events({createElement:element,activeElement:null,querySelector:()=>({content:'synthetic-csrf'})});
  const elements=Object.fromEntries(ids.map(id=>{
    const el=events(element('div'));el.removeAttribute=k=>delete el.attributes[k];el.isConnected=true;
    el.focus=()=>{document.activeElement=el;};return [id,el];
  }));
  document.getElementById=id=>elements[id];
  const dialog=elements.parcelMapInsights;dialog.open=false;
  dialog.showModal=()=>{dialog.open=true;};dialog.close=()=>{dialog.open=false;queueMicrotask(()=>dialog.fire('close'));};
  const win=events({location:{origin},fetch}), trigger={isConnected:true,focus(){document.activeElement=this;}};
  const controller=api.mount(document,{briefingUrl:'/farm-plots/__ID__/agronomy/briefing',adviceUrl:'/farm-plots/__ID__/agronomy/advice',comparisonUrl:'/farm-plots/__ID__/agronomy/comparison',guidanceUrl:'/farm-plots/__ID__/agronomy'},win);
  return {controller,elements,dialog,document,win,trigger};
}
const flush=()=>new Promise(resolve=>setImmediate(resolve));

test('native dialog Escape, farmer changes, navigation and logout abort requests and clear rendered evidence',async()=>{
  for(const event of ['escape','farmer','pagehide','submit']) {
    let pending, signal;
    const view=mounted(async(_,options)=>options.method==='POST'?(signal=options.signal,new Promise(resolve=>pending=resolve)):response(briefing()));
    view.controller.open(selection,view.trigger);await flush();
    assert.equal(view.document.activeElement,view.elements.parcelMapInsightsClose);
    view.elements.parcelMapInsightsAsk.fire('click');
    if(event==='escape')view.dialog.fire('cancel',{preventDefault(){}});
    if(event==='farmer')view.win.fire('farmers:selection-changed',{detail:{farmer:{id:'9'}}});
    if(event==='pagehide')view.win.fire('pagehide');
    if(event==='submit')view.document.fire('submit');
    assert.equal(signal.aborted,true);assert.equal(view.dialog.open,false);assert.equal(view.controller.state().data,null);
    assert.equal(view.elements.parcelMapInsightsContent.children.length,0);assert.equal(view.elements.parcelMapInsightsTitle.textContent,'Explain this parcel');
    assert.equal(view.elements.parcelMapInsightsFallback.hidden,true);
    assert.equal(view.elements.parcelMapInsightsAiContext.textContent,'');assert.equal(view.elements.parcelMapInsightsCompareSelect.children.length,0);
    if(event==='escape')assert.equal(view.document.activeElement,view.trigger);
    pending(response(advice()));await flush();assert.equal(view.elements.parcelMapInsightsResult.children.length,0);
  }
});

test('a queued close event cannot close a newly reopened native dialog',async()=>{
  const view=mounted(async(url)=>response(briefing(url.includes('/18/')?'18':'17')));
  view.controller.open(selection,view.trigger);await flush();view.controller.invalidate();
  view.controller.open({...selection,plotId:'18'},view.trigger);await flush();
  assert.equal(view.dialog.open,true);assert.equal(view.controller.state().selection.plotId,'18');assert.equal(view.controller.state().status,'ready');
});
test('evidence and AI render as text, preserve missing-data labels and semantic numbered steps',()=>{
  const box=element('div'), data=briefing();data.headline='<img src=x onerror=bad()>';data.links=[{label:'<script>not HTML</script>',url:'/farm-plots/17/agronomy'}, {label:'Unsafe',url:'https://foreign.test'}];
  api.renderBriefing(doc,box,data,origin);const nodes=flatten(box);
  assert.ok(nodes.some(n=>n.textContent===data.headline));assert.ok(nodes.some(n=>n.textContent==='Unavailable'));
  assert.equal(nodes.filter(n=>n.tag==='a').length,1);assert.ok(nodes.every(n=>!('innerHTML' in n)));assert.ok(!nodes.some(n=>n.tag==='img'||n.tag==='script'));
  api.renderAdvice(doc,box,advice());assert.equal(flatten(box).filter(n=>n.tag==='ol').length,1);assert.equal(flatten(box).filter(n=>n.tag==='li').length,2);
});
test('invalid selections and unsafe configuration do not issue requests',async()=>{
  const {controller,calls}=setup(async()=>response(briefing()));
  for(const bad of [{...selection,plotId:'../admin'},{...selection,year:'unknown'},{...selection,season:'all'}]) assert.equal(await controller.open(bad),false);
  assert.equal(calls.length,0);assert.equal(api.safeUrl('https://foreign.test',origin),null);assert.equal(api.safeUrl('data:text/html,test',origin),null);
});
test('map wiring invalidates period and parcel selection, and preserves full-guidance fallback',()=>{
  const maps=fs.readFileSync(require.resolve('../../public/js/farmers-maps.js'),'utf8');
  assert.match(maps,/data-action="explainParcel"/);assert.match(maps,/parcelMapQuestions\.contextChanged\(\)/);
  assert.match(maps,/previousCropPeriod !== cropSettings\.year/);assert.match(maps,/__parcelMapInsightsController\.invalidate\(\)/);
  const view=fs.readFileSync(require.resolve('../../resources/views/farmers/partials/map-insights.blade.php'),'utf8');
  assert.match(view,/<dialog[^>]+aria-labelledby="parcelMapInsightsTitle"/);assert.match(view,/Optional AI request/);assert.match(view,/aria-live="polite"/);
});

test('AI task selection is explicit, allowlisted and keeps private parcel details out of every request',async()=>{
  const {controller,calls}=setup(async(_,options)=>response(options.method==='POST'?advice({purpose:JSON.parse(options.body).purpose}):briefing()));
  await controller.open(selection);
  for(const purpose of ['field_visit','explain_signals','crop_care']) {
    const before=calls.length;controller.setPurpose(purpose);assert.equal(calls.length,before);assert.equal(controller.state.ai.data,null);
    await controller.ask();assert.equal(controller.state.ai.status,'ready');assert.equal(controller.state.ai.data.purpose,purpose);
    assert.deepEqual(JSON.parse(calls.at(-1).options.body),{year:2026,season:'wet',purpose});
  }
  assert.equal(controller.setPurpose('__proto__'),false);assert.equal(controller.setPurpose('diagnose'),false);
  assert.equal(controller.state.purpose,'crop_care');
});

test('changing AI task aborts a pending answer and rejects late or wrong-purpose replies',async()=>{
  let finish;
  const {controller,calls}=setup(async(_,options)=>options.method==='POST'?new Promise(resolve=>finish=resolve):response(briefing()));
  await controller.open(selection);const first=controller.ask();controller.setPurpose('field_visit');
  assert.equal(calls[1].options.signal.aborted,true);finish(response(advice()));await first;
  assert.equal(controller.state.ai.status,'idle');assert.equal(controller.state.ai.data,null);
  const second=controller.ask();finish(response(advice({purpose:'explain_signals'})));await second;
  assert.equal(controller.state.ai.status,'error');assert.match(controller.state.ai.error,/matching task/);
});

test('comparison runs only on explicit action with an eligible different loaded parcel',async()=>{
  const {controller,calls}=setup(async url=>response(url.includes('/comparison')?comparison():briefing()));
  await controller.open(comparable);assert.equal(calls.length,1);
  assert.equal(controller.setComparison('17'),false);assert.equal(controller.setComparison('200'),false);await controller.compare();assert.equal(calls.length,1);
  assert.equal(controller.setComparison('18'),true);assert.equal(calls.length,1);
  await controller.compare();assert.equal(controller.state.comparison.status,'ready');assert.equal(calls.length,2);
  assert.match(calls[1].url,/\/17\/agronomy\/comparison\?compare_plot_id=18&year=2026&season=wet$/);
  assert.equal(calls[1].options.method,undefined);assert.equal(calls[1].options.credentials,'same-origin');assert.equal(controller.state.ai.status,'idle');
});

test('comparison picker is bounded, distinct and explicitly marks omitted choices',async()=>{
  const choices=[{plotId:'17',label:'Primary'},{plotId:'../secret',label:'Bad'},...Array.from({length:103},(_,index)=>({plotId:String(index+100),label:'Parcel '+index}))];
  choices.splice(4,0,choices[3]);
  const {controller}=setup(async()=>response(briefing()));await controller.open({...selection,compareOptions:choices});
  assert.equal(controller.state.selection.compareOptions.length,100);assert.equal(controller.state.selection.comparisonTruncated,true);
  assert.equal(new Set(controller.state.selection.compareOptions.map(item=>item.plotId)).size,100);
  await controller.retry();assert.equal(controller.state.selection.comparisonTruncated,true);
});

test('changing comparison, closing and switching parcel ignore late comparison evidence',async()=>{
  for(const change of ['choice','close','parcel']) {
    let finish;const {controller,calls}=setup(async url=>url.includes('/comparison')?new Promise(resolve=>finish=resolve):response(briefing(url.includes('/19/')?'19':'17')));
    await controller.open(comparable);controller.setComparison('18');const running=controller.compare();await controller.compare();assert.equal(calls.length,2);
    if(change==='choice')controller.setComparison('19');
    if(change==='close')controller.invalidate();
    if(change==='parcel')await controller.open({...selection,plotId:'19'});
    assert.equal(calls[1].options.signal.aborted,true);finish(response(comparison()));await running;
    assert.equal(controller.state.comparison.status,'idle');assert.equal(controller.state.comparison.data,null);
  }
});

test('AI and comparison have independent request lifetimes',async()=>{
  let aiFinish,compareFinish;
  const {controller,calls}=setup(async(url,options)=>options.method==='POST'?new Promise(resolve=>aiFinish=resolve):url.includes('/comparison')?new Promise(resolve=>compareFinish=resolve):response(briefing()));
  await controller.open(comparable);const ai=controller.ask();controller.setComparison('18');const comp=controller.compare();
  assert.equal(calls[1].options.signal.aborted,false);controller.setPurpose('field_visit');assert.equal(calls[2].options.signal.aborted,false);
  aiFinish(response(advice()));compareFinish(response(comparison()));await Promise.all([ai,comp]);
  assert.equal(controller.state.ai.status,'idle');assert.equal(controller.state.comparison.status,'ready');assert.equal(controller.state.selection.plotId,'17');
});

test('comparison validates period, both evidence records and total bytes, with recoverable errors',async()=>{
  const tooLarge=comparison();tooLarge.parcels[0].items[0].lines=Array.from({length:25},()=> 'é'.repeat(2000));
  for(const invalid of [null,comparison({period:{year:2025,season:'wet'}}),comparison({parcels:[briefing()]}),tooLarge]) {
    let fail=true;const {controller}=setup(async url=>response(url.includes('/comparison')?(fail?invalid:comparison()):briefing()));
    await controller.open(comparable);controller.setComparison('18');await controller.compare();assert.equal(controller.state.comparison.status,'error');assert.equal(controller.state.comparison.data,null);
    fail=false;await controller.compare();assert.equal(controller.state.comparison.status,'ready');
  }
  for(const status of [403,404,422,429,503]) {
    const {controller}=setup(async url=>url.includes('/comparison')?response({},status,'45'):response(briefing()));
    await controller.open(comparable);controller.setComparison('18');await controller.compare();assert.equal(controller.state.comparison.status,'error');assert.equal(controller.state.status,'ready');
  }
});

test('comparison names and evidence render safely as text and retain source links',()=>{
  const data=comparison();data.parcels[1].name='<script>bad()</script>';data.parcels[1].links=[{label:'View evidence',url:'/farm-plots/18/agronomy'},{label:'Unsafe',url:'https://foreign.test'}];
  const box=element('div');api.renderComparison(doc,box,data,origin);const nodes=flatten(box);
  assert.ok(nodes.some(el=>el.textContent==='Parcel B · <script>bad()</script>'));assert.ok(nodes.some(el=>el.textContent==='Unavailable'));
  assert.equal(nodes.filter(el=>el.tag==='a').length,1);assert.ok(nodes.every(el=>!('innerHTML' in el)));
});

test('mounted controls label the primary AI parcel and clear old task/comparison output on change',async()=>{
  const view=mounted(async(url,options)=>response(options.method==='POST'?advice({purpose:JSON.parse(options.body).purpose}):url.includes('/comparison')?comparison():briefing()));
  view.controller.open(comparable,view.trigger);await flush();
  const el=view.elements;assert.match(el.parcelMapInsightsAiContext.textContent,/For Synthetic parcel only/);
  el.parcelMapInsightsTask.value='field_visit';el.parcelMapInsightsTask.fire('change');assert.match(el.parcelMapInsightsTaskHelp.textContent,/inspect, ask and record/);
  el.parcelMapInsightsAsk.fire('click');await flush();assert.equal(view.controller.state().ai.data.purpose,'field_visit');
  el.parcelMapInsightsTask.value='explain_signals';el.parcelMapInsightsTask.fire('change');assert.equal(view.controller.state().ai.data,null);assert.equal(el.parcelMapInsightsResult.hidden,true);
  el.parcelMapInsightsCompareSelect.value='18';el.parcelMapInsightsCompareSelect.fire('change');el.parcelMapInsightsCompareButton.fire('click');await flush();
  assert.equal(el.parcelMapInsightsCompareResult.hidden,false);assert.match(el.parcelMapInsightsAiContext.textContent,/For Synthetic parcel only/);
  el.parcelMapInsightsCompareSelect.value='19';el.parcelMapInsightsCompareSelect.fire('change');assert.equal(el.parcelMapInsightsCompareResult.children.length,0);
});
