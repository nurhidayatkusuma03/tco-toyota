(() => {
  'use strict';
  if(window.parent===window)return;
  const blocks=[...document.querySelectorAll('[data-preview-block]')];
  const style=document.createElement('style');style.textContent='[data-preview-selected]{outline:2px solid #235d42;outline-offset:-2px}';document.head.append(style);
  function mark(index,scroll=false,cardIndex=null){
    const block=blocks[index];if(!block)return;
    document.querySelectorAll('[data-preview-selected]').forEach(b=>b.removeAttribute('data-preview-selected'));
    const target=(Number.isInteger(cardIndex)&&[...block.querySelectorAll('[data-custom-card-index]')].find(c=>Number(c.dataset.customCardIndex)===cardIndex))||block;
    target.setAttribute('data-preview-selected','');
    if(scroll)target.scrollIntoView({block:'start',behavior:'instant'});
  }
  window.addEventListener('message',e=>{
    if(e.source!==window.parent||e.origin!==new URL(document.baseURI).origin||e.data?.type!=='tco:focus-block'||!Number.isInteger(e.data.index))return;
    mark(e.data.index,true,e.data.cardIndex);
  });
  document.addEventListener('click',e=>{
    const block=e.target.closest('[data-preview-block]');if(!block)return;
    if(e.target.closest('a'))e.preventDefault();
    const index=Number(block.dataset.previewBlock),card=e.target.closest('[data-custom-card-index]'),cardIndex=card?Number(card.dataset.customCardIndex):null;mark(index,false,cardIndex);
    window.parent.postMessage({type:'tco:select-block',index,cardIndex},new URL(document.baseURI).origin);
  },true);
})();
