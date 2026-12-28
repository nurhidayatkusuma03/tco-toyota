(() => {
  const form=document.querySelector('#builtin-editor');
  if(!form)return;
  const $=id=>document.getElementById(id), sections=$('builtin-sections'), frame=$('pb-preview-frame'), wrap=$('pb-preview-wrap'), status=$('pb-preview-status');
  let timer, pending, desktop=true;
  function sync(){
    const cards=[...sections.children];
    cards.forEach((card,i)=>card.querySelectorAll('[data-move]').forEach(b=>{b.disabled=i+Number(b.dataset.move)<1||i+Number(b.dataset.move)>=cards.length;}));
  }
  sections.addEventListener('click',e=>{
    const b=e.target.closest('[data-move]');if(!b||b.disabled)return;
    const card=b.closest('[data-section]'), delta=Number(b.dataset.move);
    if(delta<0)sections.insertBefore(card,card.previousElementSibling);
    else sections.insertBefore(card.nextElementSibling,card);
    sync();schedule();
  });
  function schedule(){clearTimeout(timer);timer=setTimeout(preview,650);}
  async function preview(){
    if(pending)pending.abort();
    if(!form.checkValidity()){status.textContent='Lengkapi isian untuk melihat pratinjau.';return;}
    const controller=new AbortController();pending=controller;
    status.textContent='Memuat pratinjau…';
    const data=new FormData(form);data.delete('_method');
    try{
      const r=await fetch(form.dataset.preview,{method:'POST',body:data,signal:controller.signal,headers:{Accept:'application/json, text/html'}});
      if(!r.ok)throw Error('Pratinjau gagal. Periksa isian atau login ulang.');
      const html=await r.text();
      if(!controller.signal.aborted){frame.srcdoc=html;status.textContent='Pratinjau perubahan belum tersimpan.';}
    }catch(e){if(e.name!=='AbortError')status.textContent=e.message;}
  }
  function size(){
    const w=desktop?1100:390,h=desktop?740:800,scale=Math.min(1,Math.max(100,wrap.clientWidth-16)/w);
    frame.style.width=w+'px';frame.style.height=h+'px';frame.style.transform='scale('+scale+')';
    wrap.style.height=(h*scale+16)+'px';frame.style.left='max(8px, calc((100% - '+w*scale+'px) / 2))';
  }
  function device(value){desktop=value;$('pb-desktop').setAttribute('aria-pressed',String(value));$('pb-mobile').setAttribute('aria-pressed',String(!value));size();}
  $('pb-desktop').addEventListener('click',()=>device(true));$('pb-mobile').addEventListener('click',()=>device(false));$('pb-refresh').addEventListener('click',preview);
  window.addEventListener('resize',size);form.addEventListener('input',schedule);form.addEventListener('change',schedule);
  sync();size();preview();
})();
