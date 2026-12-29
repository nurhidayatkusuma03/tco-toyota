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

(() => {
    const frame=document.getElementById('pb-preview-frame');
    const tools=[...document.querySelectorAll('[data-canvas]')];
    const native=document.getElementById('canvas-positions');
    let started=false,port,queued,enabled=false;
    const send=data=>port?.postMessage(data);
    const change=(key,value,index)=>{
        if(native){
            const all={...JSON.parse(native.value)};
            if(value)all[key]=value;else delete all[key];
            native.value=JSON.stringify(all);
        }else document.dispatchEvent(new CustomEvent('canvas:save',{detail:{index,key,value}}));
    };
    window.TCOCanvas={
        send,
        render(html){
            if(!started){started=true;frame.srcdoc=html;}
            else if(!port)queued=html;
            else send({type:'canvas:patch',html});
        }
    };
    tools.forEach(button=>button.addEventListener('click',()=>{
        const action=button.dataset.canvas;
        if(action==='move'){
            enabled=!enabled;
            button.setAttribute('aria-pressed',String(enabled));
            document.getElementById('pb-preview-status').textContent=enabled?'Tarik item untuk mengatur posisinya.':'Mode pilih';
        }
        send({type:'canvas:tool',action,enabled});
    }));
    window.addEventListener('message',event=>{
        if(event.source!==frame.contentWindow||event.origin!=='null'||event.data?.type!=='canvas:ready'||!event.ports.length)return;
        port=event.ports[0];
        port.onmessage=({data})=>{
            if(data.type==='canvas:selected')tools.slice(1).forEach(button=>button.disabled=!data.active);
            if(data.type==='canvas:place'&&/^(desktop|mobile|tablet):[a-z0-9_-]{1,64}$/.test(data.key)){
                change(data.key,data.value,data.index);
                document.getElementById('pb-preview-status').textContent='Posisi belum disimpan';
            }
        };
        if(queued){send({type:'canvas:patch',html:queued});queued=null;}
        send({type:'canvas:tool',action:'move',enabled});
    });
})();
