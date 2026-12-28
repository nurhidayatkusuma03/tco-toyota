(() => {
  'use strict';
  if(window.parent===window)return;
  const blocks=[...document.querySelectorAll('[data-preview-block]')];
  const style=document.createElement('style');style.textContent='[data-preview-selected]{outline:2px solid #235d42;outline-offset:-2px}';document.head.append(style);
  function mark(index,scroll=false){
    const block=blocks[index];if(!block)return;
    blocks.forEach(b=>b.toggleAttribute('data-preview-selected',b===block));
    if(scroll)block.scrollIntoView({block:'start',behavior:'instant'});
  }
  window.addEventListener('message',e=>{
    if(e.source!==window.parent||e.origin!==new URL(document.baseURI).origin||e.data?.type!=='tco:focus-block'||!Number.isInteger(e.data.index))return;
    mark(e.data.index,true);
  });
  document.addEventListener('click',e=>{
    const block=e.target.closest('[data-preview-block]');if(!block)return;
    if(e.target.closest('a'))e.preventDefault();
    const index=Number(block.dataset.previewBlock);mark(index);
    window.parent.postMessage({type:'tco:select-block',index},new URL(document.baseURI).origin);
  },true);
})();
