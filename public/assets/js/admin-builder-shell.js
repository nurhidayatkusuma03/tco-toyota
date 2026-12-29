(() => {
  'use strict';
  const root=document.body;
  if(!root.classList.contains('builder-mode'))return;
  const switches=[...document.querySelectorAll('[data-builder-switch]')];
  function show(panel){
    root.dataset.builderView=panel;
    switches.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.builderSwitch===panel)));
    window.dispatchEvent(new Event('resize'));
  }
  switches.forEach(b=>b.addEventListener('click',()=>show(b.dataset.builderSwitch)));
  document.addEventListener('builder:properties',()=>{if(matchMedia('(max-width:900px)').matches)show('properties');});
  show('canvas');
})();

(() => {
  const search=document.querySelector('[data-component-search]');
  if(search){
    const items=[...document.querySelectorAll('[data-add-block]')];
    search.addEventListener('input',()=>{
      const term=search.value.trim().toLocaleLowerCase('id-ID');
      items.forEach(item=>item.hidden=!item.textContent.toLocaleLowerCase('id-ID').includes(term));
      document.querySelector('[data-no-components]').hidden=items.some(item=>!item.hidden);
    });
  }
  const toggle=document.querySelector('[data-expand-canvas]');
  if(!toggle)return;
  function expand(on){
    document.body.classList.toggle('canvas-only',on);
    toggle.setAttribute('aria-pressed',String(on));
    toggle.textContent=on?'Tampilkan panel':'Perluas';
    window.dispatchEvent(new Event('resize'));
  }
  toggle.addEventListener('click',()=>expand(!document.body.classList.contains('canvas-only')));
  document.addEventListener('keydown',event=>{if(event.key==='Escape')expand(false);});
  document.addEventListener('builder:properties',()=>expand(false));
  window.addEventListener('message',event=>{
    if(event.source===document.getElementById('pb-preview-frame')?.contentWindow&&event.origin==='null'&&
       ['tco:select','tco:select-block','tco:select-card'].includes(event.data?.type))expand(false);
  });
})();
