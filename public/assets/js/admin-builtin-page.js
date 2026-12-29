(() => {
  'use strict';
  const form=document.querySelector('#builtin-editor');
  if(!form)return;
  const $=id=>document.getElementById(id), sections=$('builtin-sections'), frame=$('pb-preview-frame'), wrap=$('pb-preview-wrap'), status=$('pb-preview-status');
  const properties=form.querySelector('.native-properties'), panels=[...form.querySelectorAll('[data-panel]')];
  const rows=()=>[...sections.querySelectorAll('[data-section]')];
  let timer,pending,deviceWidth=1100,selected,selectedCard=null,drag=null,previewReady=false;
  const bounds={x:[-15,15],y:[-15,15],scale:[80,120]};
  const clamp=(n,min,max)=>Math.max(min,Math.min(max,Math.round(n)));
  function send(type,data={}){if(previewReady)frame.contentWindow?.postMessage({type,...data},'*');}
  function focusPreview(){if(selected)send('tco:focus',{section:selected,card:selectedCard});}
  function select(id,{focus=true,card=null}={}){
    const panel=panels.find(p=>p.dataset.panel===id);
    if(!panel)return;
    selected=id;selectedCard=card;
    rows().forEach(row=>{const active=row.dataset.section===id;row.classList.toggle('is-selected',active);row.querySelector('[data-select]').setAttribute('aria-pressed',String(active));});
    panels.forEach(p=>{p.hidden=p!==panel;});
    $('native-properties-title').textContent=panel.dataset.label;
    properties.scrollTop=0;
    if(focus)focusPreview();
  }
  function selectTab(id){
    form.querySelectorAll('[data-native-tab]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.nativeTab===id)));
    form.querySelectorAll('[data-native-tab-panel]').forEach(panel=>{panel.hidden=panel.dataset.nativeTabPanel!==id;});
    properties.scrollTop=0;
  }
  form.addEventListener('click',e=>{const tab=e.target.closest('[data-native-tab]');if(tab)selectTab(tab.dataset.nativeTab);});
  function sync(){
    const cards=rows();
    cards.forEach((card,i)=>card.querySelectorAll('[data-move]').forEach(b=>{b.disabled=i+Number(b.dataset.move)<1||i+Number(b.dataset.move)>=cards.length;}));
  }
  function moved(card){
    sync();select(card.dataset.section,{focus:false});
    $('native-order-announcement').textContent=card.querySelector('[data-select]').textContent+' dipindahkan ke posisi '+(rows().indexOf(card)+1)+'.';
    schedule();
  }
  sections.addEventListener('click',e=>{
    const b=e.target.closest('[data-move]');
    if(b&&!b.disabled){
      const card=b.closest('[data-section]'),delta=Number(b.dataset.move);
      if(delta<0)sections.insertBefore(card,card.previousElementSibling);else sections.insertBefore(card.nextElementSibling,card);
      moved(card);return;
    }
    const choice=e.target.closest('[data-select]');if(choice){select(choice.dataset.select);document.dispatchEvent(new Event('builder:properties'));}
  });
  function clearMarkers(){rows().forEach(r=>r.classList.remove('drop-before','drop-after'));}
  sections.addEventListener('pointerdown',e=>{
    const grip=e.target.closest('[data-grip]');
    if(!grip||e.button!==0||drag)return;
    const card=grip.closest('[data-section]');
    if(card.dataset.movable!=='1')return;
    drag={grip,card,id:e.pointerId,y:e.clientY,started:false,target:null,after:false};
    grip.setPointerCapture(e.pointerId);e.preventDefault();
  });
  sections.addEventListener('pointermove',e=>{
    if(!drag||e.pointerId!==drag.id)return;
    if(!drag.started&&Math.abs(e.clientY-drag.y)<5)return;
    drag.started=true;drag.card.classList.add('is-dragging');
    clearMarkers();
    const targets=rows().filter(row=>row!==drag.card&&row.dataset.movable==='1');
    if(!targets.length)return;
    const before=targets.find(row=>e.clientY<row.getBoundingClientRect().top+row.getBoundingClientRect().height/2);
    drag.target=before||targets.at(-1);drag.after=!before;
    drag.target.classList.add(drag.after?'drop-after':'drop-before');
    e.preventDefault();
  });
  function stopDrag(e,commit){
    if(!drag||e.pointerId!==drag.id)return;
    const state=drag;drag=null;
    state.card.classList.remove('is-dragging');clearMarkers();
    if(state.grip.hasPointerCapture(e.pointerId))state.grip.releasePointerCapture(e.pointerId);
    if(commit&&state.started&&state.target){
      if(state.after)state.target.after(state.card);else state.target.before(state.card);
      moved(state.card);
    }
  }
  sections.addEventListener('pointerup',e=>stopDrag(e,true));
  sections.addEventListener('pointercancel',e=>stopDrag(e,false));
  sections.addEventListener('lostpointercapture',e=>stopDrag(e,false));
  function position(){
    const result={};for(const axis of Object.keys(bounds)){const el=$('native-position-'+axis);if(!el)return null;result[axis]=Number(el.value);}
    return result;
  }
  function setPosition(values,{broadcast=true,refresh=true}={}){
    for(const [axis,[min,max]] of Object.entries(bounds)){
      const el=$('native-position-'+axis),n=Number(values[axis]);if(!el||!Number.isFinite(n))continue;
      el.value=String(clamp(n,min,max));$('native-output-'+axis).textContent=el.value+'%';
    }
    if(broadcast){send('tco:banner-position',{position:position()});status.textContent='Pratinjau perubahan belum tersimpan.';}
    if(refresh)schedule();
  }
  $('native-reset-position')?.addEventListener('click',()=>setPosition({x:0,y:0,scale:100}));
  window.addEventListener('message',e=>{
    if(e.source!==frame.contentWindow||e.origin!=='null'||!e.data||typeof e.data!=='object')return;
    if(e.data.type==='tco:select-card'){
      const panel=panels.find(p=>p.dataset.panel===e.data.section),editor=panel?.querySelector('[data-builtin-card-editor]');
      const {kind,id,index,title}=e.data;
      if(!editor||!(kind==='catalog'&&Number.isSafeInteger(id)&&id>0||kind==='custom'&&Number.isInteger(index)&&index>=0&&index<20))return;
      const card=kind==='catalog'?{kind,id,title:String(title||'').slice(0,255)}:{kind,index};
      select(e.data.section,{focus:false,card});editor.closest('details').open=true;
      editor.dispatchEvent(new CustomEvent('tco:select-card',{detail:card}));document.dispatchEvent(new Event('builder:properties'));return;
    }
    if(e.data.type==='tco:select'&&panels.some(p=>p.dataset.panel===e.data.section)){select(e.data.section,{focus:false});return;}
    if(e.data.type==='tco:banner-drag'&&position()){
      if(selected!=='home')select('home',{focus:false});if(form.querySelector('[data-native-tab-panel=appearance]')?.hidden)selectTab('appearance');const current=position();
      setPosition({x:e.data.x,y:e.data.y,scale:current.scale},{broadcast:false,refresh:false});
      status.textContent='Pratinjau perubahan belum tersimpan.';
    }
  });
  function schedule(){pending?.abort();clearTimeout(timer);timer=setTimeout(preview,65);}
  async function preview(){
    clearTimeout(timer);if(pending)pending.abort();
    if(!form.matches(':valid')){status.textContent='Lengkapi isian untuk melihat pratinjau.';return;}
    const controller=new AbortController();pending=controller;
    status.textContent='Memuat pratinjau…';
    const data=new FormData(form);data.delete('_method');
    try{
      const r=await fetch(form.dataset.preview,{method:'POST',body:data,signal:controller.signal,headers:{Accept:'application/json, text/html'}});
      if(!r.ok)throw Error('Pratinjau gagal. Periksa isian atau login ulang.');
      const html=await r.text();
      if(!controller.signal.aborted){window.TCOCanvas.render(html);status.textContent='Pratinjau perubahan belum tersimpan.';}
    }catch(e){if(e.name!=='AbortError')status.textContent=e.message;}
  }
  frame.addEventListener('load',()=>{previewReady=true;focusPreview();const p=position();if(p)send('tco:banner-position',{position:p});});
  function size(){
    const w=deviceWidth,availableWidth=Math.max(100,wrap.clientWidth-16),availableHeight=Math.max(120,wrap.clientHeight-16);
    const scale=Math.min(1,availableWidth/w);
    frame.style.width=w+'px';frame.style.height=(availableHeight/scale)+'px';frame.style.transform='scale('+scale+')';
    frame.style.left='max(8px, calc((100% - '+w*scale+'px) / 2))';
  }
  function device(value){deviceWidth=value;for(const [id,width] of [['pb-desktop',1100],['pb-tablet',768],['pb-mobile',390]])$(id).setAttribute('aria-pressed',String(width===value));size();}
  $('pb-desktop').addEventListener('click',()=>device(1100));$('pb-tablet').addEventListener('click',()=>device(768));$('pb-mobile').addEventListener('click',()=>device(390));$('pb-refresh').addEventListener('click',preview);
  window.addEventListener('resize',size);if(window.ResizeObserver)new ResizeObserver(size).observe(wrap);
  form.addEventListener('input',e=>{
    if(e.target.id.startsWith('native-field-'))window.TCOCanvas.send({type:'canvas:native',field:e.target.id.slice(13),text:e.target.value});
    if(e.target.matches('[data-position]'))setPosition(position(),{refresh:false});else schedule();});
  form.addEventListener('change',e=>{if(e.target.dataset.cardDevice)device(Number(e.target.dataset.cardDevice));if(!e.target.matches('[data-position]'))schedule();});
  form.addEventListener('invalid',e=>{document.dispatchEvent(new Event('builder:properties'));const panel=e.target.closest('[data-panel]');if(panel&&e.target===form.querySelector('input:invalid,textarea:invalid,select:invalid')){if(panel.hidden)select(panel.dataset.panel,{focus:false});const details=e.target.closest('details');if(details)details.open=true;const tab=e.target.closest('[data-native-tab-panel]');if(tab?.hidden)selectTab(tab.dataset.nativeTabPanel);}},true);
  const syncHash=()=>{const id=location.hash.replace(/^#native-/,'');if(panels.some(p=>p.dataset.panel===id))select(id);};
  window.addEventListener('hashchange',syncHash);
  sync();selectTab('content');select(rows()[0]?.dataset.section,{focus:false});syncHash();size();preview();
})();
