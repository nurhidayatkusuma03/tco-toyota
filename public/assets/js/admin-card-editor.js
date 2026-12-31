(() => {
  'use strict';
  const defaults={enabled:false,radius:12,gap:16,padding:16,font:18,background:'#ffffff',color:'#202923',ratio:'4:3',fit:'contain',align:'left',shadow:false,columns:3,tablet:'default',mobile:'default',placement:'after',items:[]};
  const node=(tag,text,cls)=>{const e=document.createElement(tag);if(text!==undefined)e.textContent=text;if(cls)e.className=cls;return e;};
  const button=(text,action,cls='secondary')=>{const b=node('button',text,cls);b.type='button';b.addEventListener('click',action);return b;};
  function mount(root,initial,onChange,{dynamic=false,collection=false}={}){
    const value={...defaults,...initial,items:Array.isArray(initial?.items)?initial.items.map(c=>({...c})):[]};
    const styleKeys=['enabled','radius','gap','padding','font','background','color','ratio','fit','align','shadow','tablet','mobile'];
    const getStyle=source=>Object.fromEntries(styleKeys.map(key=>[key,source[key]]));
    if(dynamic)value.catalog={...getStyle(value),...initial?.catalog};
    let selected=0,drag=-1,tab=dynamic?'catalog':'items',record=null;
    const desktopWrap=root.parentElement?.querySelector('[data-catalog-columns]');
    const responsiveOptions=[['default','Bawaan'],[1,'1 kolom'],[2,'2 kolom'],[3,'3 kolom'],[4,'4 kolom']];
    let catalogToggle;
    function activateStyle(target,key){
      if(dynamic&&target===value.catalog&&!['enabled','tablet','mobile'].includes(key)){
        target.enabled=true;if(catalogToggle)catalogToggle.checked=true;
      }
    }
    const notify=()=>onChange(value);
    function field(label,key,type='text',choices=[],target=value){
      const wrap=node('label',label,'card-editor-field');let input;
      if(type==='select'){input=node('select');choices.forEach(([v,t])=>input.add(new Option(t,v)));input.value=target[key]??'';}
      else if(type==='textarea'){input=node('textarea');input.rows=3;input.maxLength=2000;input.value=target[key]??'';}
      else{input=node('input');input.type=type;if(type==='checkbox')input.checked=Boolean(target[key]);else input.value=target[key]??'';if(type==='text')input.maxLength=key==='link'?2048:key==='label'?80:255;}
      if(['columns','tablet','mobile'].includes(key))input.dataset.cardDevice=String({columns:1100,tablet:768,mobile:390}[key]);
      input.addEventListener(type==='checkbox'||type==='select'?'change':'input',()=>{target[key]=type==='checkbox'?input.checked:key==='columns'?Number(input.value):input.value;activateStyle(target,key);notify();});
      if(key==='enabled'&&target===value.catalog)catalogToggle=input;
      wrap.append(input);
      if(type==='select'){
        input.setAttribute('aria-label',label);
        window.TCOSelect?.enhance(input);
      }
      return wrap;
    }
    function slider(label,key,min,max,target=value){
      const wrap=node('label',undefined,'card-editor-field'),line=node('span',label),output=node('output',target[key]+' px'),input=node('input');
      line.append(output);input.type='range';input.min=min;input.max=max;input.value=target[key];
      input.addEventListener('input',()=>{target[key]=Number(input.value);output.textContent=input.value+' px';activateStyle(target,key);notify();});
      wrap.append(line,input);return wrap;
    }
    function move(from,to){
      if(from===to||from<0||to<0||to>=value.items.length)return;
      value.items.splice(to,0,value.items.splice(from,1)[0]);selected=to;render();notify();
    }
    function render(){
      root.replaceChildren();
      const tabs=node('div',undefined,'native-property-tabs');
      if(desktopWrap)desktopWrap.hidden=tab!=='catalog';
      for(const [id,label] of [...(dynamic?[['catalog','Katalog']]:[]),['items','Custom'],['style','Desain custom']]){
        const b=button(label,()=>{tab=id;render();});b.setAttribute('aria-pressed',String(tab===id));tabs.append(b);
      }
      root.append(tabs);if(desktopWrap)root.append(desktopWrap);
      if(tab==='catalog'||tab==='style'){
        const isCatalog=tab==='catalog',target=isCatalog?value.catalog:value;
        if(isCatalog){
          if(record){
            const chosen=node('div',undefined,'card-selection-info');
            chosen.append(node('strong',record.title||'Card katalog terpilih'));
            if(Number.isSafeInteger(record.id)&&record.id>0&&root.dataset.editUrl){
              const link=node('a','Edit data item','menu-secondary-link');
              link.href=root.dataset.editUrl.replace('__ID__',String(record.id));link.target='_blank';link.rel='noopener';chosen.append(link);
            }
            root.append(chosen);
          }
          root.append(node('p','Desain ini berlaku untuk seluruh card katalog pada section ini.','native-hint'));
          root.append(field('Kolom katalog · Tablet','tablet','select',responsiveOptions,target),field('Kolom katalog · Mobile','mobile','select',responsiveOptions.slice(0,3),target));
          root.append(field('Gunakan desain katalog custom','enabled','checkbox',[],target));
        }else root.append(node('p','Desain ini hanya untuk card tambahan, bukan katalog.','native-hint'));
        root.append(slider('Sudut card','radius',0,40,target),slider('Jarak card','gap',0,40,target),slider('Padding','padding',0,40,target),slider('Ukuran judul','font',12,32,target));
        const colors=node('div',undefined,'card-editor-colors');colors.append(field('Latar','background','color',[],target),field('Teks','color','color',[],target));root.append(colors);
        root.append(field('Rasio gambar','ratio','select',[['16:9','16:9'],['4:3','4:3'],['1:1','1:1'],['3:4','3:4']],target),
          field('Isi gambar','fit','select',[['contain','Utuh'],['cover','Penuhi frame']],target),
          field('Perataan teks','align','select',[['left','Kiri'],['center','Tengah'],['right','Kanan']],target),
          field('Bayangan','shadow','checkbox',[],target));
        root.append(button('Reset desain',()=>{const {tablet,mobile}=target;Object.assign(target,getStyle(defaults),{tablet,mobile});render();notify();}));return;
      }
      if(dynamic)root.append(field('Letak card custom','placement','select',[['before','Sebelum katalog'],['after','Sesudah katalog']]));
      root.append(field('Kolom custom · Desktop','columns','select',responsiveOptions.slice(1)),
        field('Kolom custom · Tablet','tablet','select',responsiveOptions),
        field('Kolom custom · Mobile','mobile','select',responsiveOptions.slice(0,3)));
      const list=node('div',undefined,'card-editor-list');
      value.items.forEach((c,i)=>{
        const row=node('div',undefined,'card-editor-row');row.classList.toggle('is-selected',selected===i);
        const grip=button('',()=>{},'card-editor-grip');grip.draggable=true;grip.title='Tarik untuk mengurutkan';
        grip.addEventListener('dragstart',e=>{drag=i;e.dataTransfer.setData('text/plain',String(i));e.dataTransfer.effectAllowed='move';});
        grip.addEventListener('dragend',()=>{drag=-1;});
        row.addEventListener('dragover',e=>{if(drag>=0)e.preventDefault();});
        row.addEventListener('drop',e=>{e.preventDefault();if(drag>=0)move(drag,i);drag=-1;});
        const choose=button(c.title||'Card '+(i+1),()=>{selected=i;render();},'card-editor-choice');choose.setAttribute('aria-pressed',String(selected===i));
        const up=button('',()=>move(i,i-1)),down=button('',()=>move(i,i+1));up.dataset.order='up';up.disabled=i===0;down.dataset.order='down';down.disabled=i===value.items.length-1;up.setAttribute('aria-label','Naikkan card');down.setAttribute('aria-label','Turunkan card');
        row.append(grip,choose,up,down);list.append(row);
      });
      root.append(list);
      const add=button('+ Tambah card',()=>{value.items.push({title:'Card baru',body:'',image_position:'top'});selected=value.items.length-1;render();notify();},'vehicle-button');add.disabled=value.items.length>=20;root.append(add);
      const c=value.items[selected];if(!c){root.append(node('p','Belum ada card custom.','native-hint'));return;}
      const inspector=node('div',undefined,'card-editor-inspector');
      if(collection)inspector.append(field('Kategori','category','text',[],c));
      inspector.append(field('Judul','title','text',[],c),field('Deskripsi','body','textarea',[],c));
      const label=node('p',c.media_id?'Gambar terpilih: #'+c.media_id:'Tidak ada gambar','native-hint');
      const media=node('div',undefined,'media-field-actions');
      const pick=mode=>window.TCOMediaPicker?.open({mode,category:'other',onSelect:m=>{c.media_id=Number(m.id);c.alt=m.alt||m.name||'';render();notify();}});
      media.append(button('Pilih gambar',()=>pick('library')),button('+ Unggah',()=>pick('upload')),button('Lepas',()=>{c.media_id=null;render();notify();},'media-clear'));
      inspector.append(label);
      if(c.media_id){
        const img=node('img',undefined,'card-editor-thumb');
        img.src=document.querySelector('meta[name="media-base"]').content+'/'+encodeURIComponent(c.media_id);
        img.alt=c.alt||'Gambar card';inspector.append(img);
      }
      inspector.append(media,field('Alt teks gambar','alt','text',[],c),field('Posisi gambar','image_position','select',[['top','Atas'],['left','Kiri'],['right','Kanan']],c),
        field('URL tujuan (opsional)','link','text',[],c),field('Teks tautan','label','text',[],c));
      const actions=node('div',undefined,'card-editor-actions');
      const duplicate=button('Duplikat',()=>{value.items.splice(selected+1,0,{...c});selected++;render();notify();});duplicate.disabled=value.items.length>=20;
      actions.append(duplicate,button('Hapus',async()=>{if(!await TCODialog.remove('Hapus card?',c.title||'Card '+(selected+1)))return;value.items.splice(selected,1);selected=Math.max(0,selected-1);render();notify();},'pb-inline-remove'));inspector.append(actions);root.append(inspector);
    }
    root.addEventListener('tco:select-card',e=>{
      const detail=e.detail||{};
      if(detail.kind==='catalog'&&dynamic){record={id:Number(detail.id),title:String(detail.title||'').slice(0,255)};tab='catalog';}
      else if(detail.kind==='custom'&&Number.isInteger(detail.index)&&value.items[detail.index]){selected=detail.index;tab='items';}
      else return;
      render();
    });
    render();notify();
  }
  window.TCOCardEditor={mount};
  document.querySelectorAll('[data-builtin-card-editor]').forEach(root=>{
    const hidden=root.previousElementSibling;let initial={};try{initial=JSON.parse(hidden.value);}catch{}
    mount(root,initial,value=>{hidden.value=JSON.stringify(value);hidden.dispatchEvent(new Event('change',{bubbles:true}));},{dynamic:true});
  });
})();
