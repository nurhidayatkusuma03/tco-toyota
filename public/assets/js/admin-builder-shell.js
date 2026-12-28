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
