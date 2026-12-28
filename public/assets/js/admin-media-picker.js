(() => {
  'use strict';
  const meta=name=>document.querySelector('meta[name="'+name+'"]')?.content;
  const categories={vehicle:'Kendaraan',accessory:'Aksesori',merchandise:'Merchandise',tire:'Ban',banner:'Banner',other:'Lainnya'};
  const el=(tag,cls,text)=>{const n=document.createElement(tag);if(cls)n.className=cls;if(text!==undefined)n.textContent=text;return n;};
  const button=(text,cls,fn)=>{const b=el('button',cls,text);b.type='button';b.addEventListener('click',fn);return b;};
  let dialog,active,onPick,returnFocus,requestVersion=0,pending=false;
  function renderOptions(select,items,selected){
    for(const item of items){
      let option=[...select.options].find(o=>o.value===String(item.id));
      if(!option){option=new Option(item.name+' ('+(categories[item.category]||item.category)+')',String(item.id));select.add(option);}
      option.dataset.url=item.url;option.dataset.name=item.name;
    }
    if(selected!==undefined)select.value=String(selected);
  }
  function open({category='other',mode='library',onSelect}){
    if(pending||dialog?.open)return;
    returnFocus=document.activeElement;active=category;onPick=onSelect;const version=++requestVersion;
    dialog=el('dialog','media-dialog media-picker-dialog');dialog.setAttribute('aria-label','Pilih atau unggah gambar');
    const header=el('div','media-dialog-head'),title=el('h2',null,'Pilih gambar'),close=button('×','media-dialog-close',()=>dialog.close());close.setAttribute('aria-label','Tutup');
    header.append(title,close);
    const tabs=el('div','media-picker-tabs'),libraryTab=button('Media Library','secondary',()=>switchMode('library')),uploadTab=button('Unggah baru','secondary',()=>switchMode('upload'));
    tabs.append(libraryTab,uploadTab);
    const status=el('p','media-picker-status');status.setAttribute('role','status');
    const library=el('div','media-picker-library'),toolbar=el('div','media-picker-toolbar'),search=el('input');search.type='search';search.placeholder='Cari nama gambar…';search.setAttribute('aria-label','Cari gambar');
    const filter=el('select');filter.setAttribute('aria-label','Kategori gambar');filter.add(new Option('Semua kategori',''));for(const [k,v] of Object.entries(categories))filter.add(new Option(v,k));filter.value=category==='other'?'':category;
    toolbar.append(search,filter);const gallery=el('div','media-picker-grid'),more=button('Tampilkan lebih banyak','secondary',()=>{limit+=36;render()});
    library.append(toolbar,gallery,more);
    const upload=el('div','media-picker-upload'),drop=el('label','media-drop-zone'),file=el('input');file.type='file';file.accept='image/jpeg,image/png,image/webp';
    const filename=el('strong',null,'Pilih atau tarik gambar ke sini'),hint=el('span',null,'JPG, PNG, WEBP · Maks. 5 MB');drop.append(file,filename,hint);
    const categoryLabel=el('label',null,'Kategori'),uploadCategory=el('select');for(const [k,v] of Object.entries(categories))uploadCategory.add(new Option(v,k));uploadCategory.value=category;categoryLabel.append(uploadCategory);
    const submit=button('Unggah dan gunakan','primary',async()=>{
      const selected=file.files?.[0];if(!selected){status.textContent='Pilih gambar terlebih dahulu.';return;}
      if(selected.size>5*1024*1024){status.textContent='Ukuran gambar maksimal 5 MB.';return;}
      const body=new FormData();body.append('files[]',selected);body.append('category',uploadCategory.value);
      pending=true;submit.disabled=close.disabled=libraryTab.disabled=uploadTab.disabled=true;status.textContent='Mengunggah gambar…';
      try{
        const r=await fetch(meta('media-upload'),{method:'POST',body,headers:{Accept:'application/json','X-CSRF-TOKEN':meta('csrf-token')}});
        const data=await r.json();if(!r.ok)throw Error(Object.values(data.errors||{}).flat()[0]||data.message||'Unggah gagal.');
        if(!data.media?.[0])throw Error('Respons unggah tidak valid.');
        pick(data.media[0]);
      }catch(e){status.textContent=e.message;}
      finally{pending=false;submit.disabled=close.disabled=libraryTab.disabled=uploadTab.disabled=false;}
    });upload.append(drop,categoryLabel,submit);
    let items=[],limit=36,loaded=false,loading=false;
    function pick(item){const callback=onPick;dialog.close();callback?.(item);}
    async function load(){
      if(loaded||loading)return;loading=true;status.textContent='Memuat gambar…';
      try{
        const r=await fetch(meta('media-options'),{headers:{Accept:'application/json'},cache:'no-store'});if(!r.ok)throw Error('Tidak dapat memuat gambar.');
        const data=await r.json();if(version!==requestVersion||!dialog?.open)return;
        items=data;loaded=true;if(!library.hidden){status.textContent='';render();}
      }catch(e){if(version===requestVersion&&!library.hidden)status.textContent=e.message;}
      finally{loading=false;}
    }
    function render(){
      const q=search.value.trim().toLocaleLowerCase('id-ID');
      const filtered=items.filter(m=>(!filter.value||m.category===filter.value)&&m.name.toLocaleLowerCase('id-ID').includes(q));
      gallery.replaceChildren();
      filtered.slice(0,limit).forEach(m=>{
        const card=button('','media-picker-card',()=>pick(m)),img=el('img');img.loading='lazy';img.src=m.url;img.alt=m.alt||m.name;
        card.append(img,el('span',null,m.name));card.title=m.name;gallery.append(card);
      });
      if(!filtered.length&&loaded)gallery.append(el('p','muted','Tidak ada gambar yang sesuai.'));
      more.hidden=filtered.length<=limit;
    }
    function switchMode(tab){
      library.hidden=tab!=='library';upload.hidden=tab!=='upload';libraryTab.setAttribute('aria-pressed',String(tab==='library'));uploadTab.setAttribute('aria-pressed',String(tab==='upload'));title.textContent=tab==='library'?'Pilih gambar':'Unggah gambar';
      status.textContent='';if(tab==='library'){if(loaded)render();else load();}
    }
    search.addEventListener('input',()=>{limit=36;render()});filter.addEventListener('change',()=>{limit=36;render()});
    attachDrop(drop,file,files=>{filename.textContent=files[0]?.name||'Pilih atau tarik gambar ke sini';});
    dialog.append(header,tabs,status,library,upload);document.body.append(dialog);
    dialog.addEventListener('cancel',e=>{if(pending)e.preventDefault();});
    dialog.addEventListener('close',()=>{requestVersion++;dialog.remove();dialog=null;onPick=null;returnFocus?.focus();},{once:true});
    dialog.showModal();switchMode(mode);
  }
  function attachDrop(zone,input,onChange){
    input.addEventListener('change',()=>onChange([...input.files]));
    zone.addEventListener('dragover',e=>{e.preventDefault();zone.classList.add('is-dragging');});
    zone.addEventListener('dragleave',()=>zone.classList.remove('is-dragging'));
    zone.addEventListener('drop',e=>{
      e.preventDefault();zone.classList.remove('is-dragging');
      const files=[...e.dataTransfer.files];if(!files.length)return;
      const data=new DataTransfer();(input.multiple?files:files.slice(0,1)).forEach(f=>data.items.add(f));input.files=data.files;input.dispatchEvent(new Event('change',{bubbles:true}));
    });
  }
  function enhance(root){
    const select=root.querySelector('select'),preview=root.querySelector('[data-media-preview]'),actions=root.querySelector('[data-media-actions]'),name=root.querySelector('[data-media-name]');
    if(!select||!actions)return;
    const sync=()=>{
      const selected=select.selectedOptions[0],show=Boolean(select.value&&selected?.dataset.url);
      preview.hidden=!show;if(show)preview.src=selected.dataset.url;else preview.removeAttribute('src');
      name.textContent=show?selected.dataset.name:(root.dataset.emptyLabel||'Belum ada gambar');root.querySelector('[data-media-clear]').hidden=!select.value;
    };
    const choose=mode=>open({category:root.dataset.category,mode,onSelect:item=>{
      // Add the new record to all selectors without changing their current selections.
      document.querySelectorAll('[data-media-field] select').forEach(s=>renderOptions(s,[item]));
      renderOptions(select,[item],item.id);select.dispatchEvent(new Event('change',{bubbles:true}));
    }});
    root.classList.add('is-enhanced');actions.hidden=false;name.hidden=false;
    root.querySelector('[data-media-pick]').addEventListener('click',()=>choose('library'));
    root.querySelector('[data-media-upload]').addEventListener('click',()=>choose('upload'));
    root.querySelector('[data-media-clear]').addEventListener('click',()=>{select.value='';select.dispatchEvent(new Event('change',{bubbles:true}));});
    select.addEventListener('change',sync);sync();
  }
  document.querySelectorAll('[data-media-field]').forEach(enhance);
  window.TCOMediaPicker={open,attachDrop};
})();
