(() => {
  'use strict';
  if(window.parent===window)return;
  const sectionIds=new Set(['home','katalog','merchandise','contact','hero','parts','products']);
  const image=document.querySelector('[data-layout-banner]');
  let current={x:0,y:0,scale:100},drag;
  const clamp=(value,min,max)=>Math.max(min,Math.min(max,Math.round(value)));
  function mark(id,scroll=false){
    document.querySelectorAll('[data-preview-selected]').forEach(el=>el.removeAttribute('data-preview-selected'));
    const el=document.getElementById(id);if(!el)return;
    el.setAttribute('data-preview-selected','');
    if(scroll)el.scrollIntoView({block:'start',behavior:'instant'});
  }
  const outline=document.createElement('style');outline.textContent='[data-preview-selected]{outline:2px solid #235d42;outline-offset:-2px}';document.head.append(outline);
  document.addEventListener('click',e=>{
    if(e.target.closest('button,input,select,textarea,label,[data-layout-banner]'))return;
    const section=e.target.closest('section[id]');if(!section||!sectionIds.has(section.id))return;
    if(e.target.closest('a'))e.preventDefault();
    mark(section.id);window.parent.postMessage({type:'tco:select',section:section.id},new URL(document.baseURI).origin);
  },true);
  function apply(p){
    for(const [axis,min,max] of [['x',-15,15],['y',-15,15],['scale',80,120]]){
      if(Number.isFinite(p?.[axis]))current[axis]=clamp(p[axis],min,max);
    }
    if(image){image.style.translate=current.x+'% '+current.y+'%';image.style.scale=String(current.scale/100);}
  }
  window.addEventListener('message',e=>{
    if(e.source!==window.parent||e.origin!==new URL(document.baseURI).origin||!e.data)return;
    if(e.data.type==='tco:focus'&&sectionIds.has(e.data.section))mark(e.data.section,true);
    if(e.data.type==='tco:banner-position')apply(e.data.position);
  });
  if(!image)return;
  // Interactive only in the sandboxed admin preview; the public banner remains decorative.
  image.style.pointerEvents='auto';image.style.cursor='grab';image.style.touchAction='none';
  image.addEventListener('pointerdown',e=>{
    if(e.button!==0)return;
    drag={id:e.pointerId,x:e.clientX,y:e.clientY,startX:current.x,startY:current.y,w:image.offsetWidth||1,h:image.offsetHeight||1};
    image.setPointerCapture(e.pointerId);image.style.cursor='grabbing';e.preventDefault();
  });
  image.addEventListener('pointermove',e=>{
    if(!drag||e.pointerId!==drag.id)return;
    apply({x:drag.startX+(e.clientX-drag.x)*100/drag.w,y:drag.startY+(e.clientY-drag.y)*100/drag.h});
    window.parent.postMessage({type:'tco:banner-drag',x:current.x,y:current.y},new URL(document.baseURI).origin);
  });
  function stop(){drag=null;image.style.cursor='grab';}
  image.addEventListener('pointerup',stop);image.addEventListener('pointercancel',stop);image.addEventListener('lostpointercapture',stop);
})();
