(() => {
    'use strict';
    const config=window.TCO_PAGE_BUILDER;
    const form=document.querySelector('#page-editor');
    if(!config || !form) return;
    const $=id=>document.getElementById(id);
    const input=$('builder-data'), container=$('builder-blocks'), inspector=$('builder-properties'), frame=$('pb-preview-frame'), wrap=$('pb-preview-wrap'), status=$('pb-preview-status');
    let blocks=[];
    try { const decoded=JSON.parse(input.value); if(Array.isArray(decoded)) blocks=decoded; } catch { status.textContent='Data komponen sebelumnya tidak valid.'; }
    let timer, pending, dragFrom=null, deviceWidth=1100;
    let selected=new Set(blocks.length ? [0] : []),selectedCustom=null;
    let slugEdited=config.editing || Boolean($('page-slug').value);
    const node=(tag,text,cls)=>{
        const e=document.createElement(tag);
        if(text!==undefined && text!==null)e.textContent=text;
        if(cls)e.className=cls;
        return e;
    };
    const button=(text,fn,cls='secondary')=>{const e=node('button',text,cls);e.type='button';e.addEventListener('click',fn);return e;};
    const field=(label,control)=>{const e=node('label',label,'pb-field');e.append(control);return e;};
    document.addEventListener('canvas:save',({detail:{index,key,value}})=>{
        if(!Number.isInteger(index)||!blocks[index])return;
        const positions={...blocks[index].positions};
        if(value)positions[key]=value;else delete positions[key];
        blocks[index].positions=positions;
        serialize();
        pending?.abort();
    });
    document.addEventListener('canvas:inline',({detail:{index,field,text}})=>{
        if(!Number.isInteger(index)||!blocks[index]||!['body','heading'].includes(field))return;
        clearTimeout(timer);pending?.abort();
        blocks[index][field]=text;
        serialize();
        if(selected.has(index)){
            const input=inspector.querySelector('[data-inline="'+field+'"]');
            if(input)input.value=text;
        }
    });
    function serialize(){input.value=JSON.stringify(blocks);}
    function changed(){serialize();pending?.abort();clearTimeout(timer);timer=setTimeout(preview,65);}
    function options(control,values,value){
        for(const pair of values){
            const opt=node('option',pair[1]);opt.value=pair[0];control.append(opt);
        }
        control.value=String(value??'');
        return control;
    }
    function control(type,value,update,choices){
        let e;
        if(type==='select') e=options(node('select'),choices,value);
        else if(type==='textarea'){e=node('textarea');e.value=value??'';e.rows=3;e.maxLength=50000;}
        else{e=node('input');e.type=type;e.value=value??'';if(type==='text')e.maxLength=255;}
        e.addEventListener(type==='select'?'change':'input',()=>{update(e.value);changed();});
        return e;
    }
    function bind(block,key,label,type='text',choices=null,fallback=''){
        const wrapper=field(label,control(type,block[key]??fallback,val=>{
            if(['heading','body'].includes(key))window.TCOCanvas.send({type:'canvas:text',field:key,index:blocks.indexOf(block),text:val});
            block[key]=type==='select'&&key==='columns'?Number(val):val;},choices));
        wrapper.lastElementChild.dataset.inline=key;
        return wrapper;
    }
    function mediaSelect(value,callback){
        const outer=node('div');
        const select=options(node('select'),[['','Pilih gambar'],...config.media.map(m=>[String(m.id),m.name+' ('+m.category+')'])],value);
        const image=node('img',null,'pb-media-preview');image.alt='';
        const update=()=>{
            const m=config.media.find(x=>String(x.id)===select.value);
            image.hidden=!m;
            if(m){image.src=m.url;image.alt=m.alt||m.name;}else image.removeAttribute('src');
        };
        select.addEventListener('change',()=>{callback(select.value?Number(select.value):null);update();changed();});
        update();outer.append(select,image);
        if(window.TCOMediaPicker){
            const actions=node('div',null,'media-field-actions');
            const pick=mode=>window.TCOMediaPicker.open({category:'banner',mode,onSelect:m=>{
                if(!config.media.some(x=>String(x.id)===String(m.id)))config.media.push(m);
                callback(Number(m.id));render();changed();
            }});
            actions.append(button('Pilih gambar',()=>pick('library')),button('+ Unggah',()=>pick('upload')));
            if(value)actions.append(button('Hapus pilihan',()=>{callback(null);render();changed();},'media-clear'));
            select.hidden=true;outer.append(actions);
        }
        return outer;
    }
    function swap(from,to){
        if(to<0||to>=blocks.length||from===to)return;
        const [block]=blocks.splice(from,1);blocks.splice(to,0,block);
        selectedCustom=null;selected=new Set([to]);render();changed();
    }
    function addRows(block,body){
        const rows=block.rows??(block.rows=[]);
        const rowTitle=block.type==='faq'?'Pertanyaan':'Spesifikasi';
        rows.forEach((row,index)=>{
            const group=node('div',null,'pb-row-editor');
            group.append(field(rowTitle,control('text',row.left,v=>row.left=v)),field(block.type==='faq'?'Jawaban':'Nilai',control('textarea',row.right,v=>row.right=v)));
            group.append(button('Hapus baris',async()=>{if(!await TCODialog.remove('Hapus baris?',row.left||rowTitle))return;rows.splice(index,1);render();changed();},'pb-inline-remove'));body.append(group);
        });
        const add=button(block.type==='faq'?'+ Tambah pertanyaan':'+ Tambah baris',()=>{rows.push({left:'',right:''});render();changed();},'pb-inline-add');add.disabled=rows.length>=30;body.append(add);
    }
    function render(){
        container.replaceChildren();inspector.replaceChildren();
        if(!selected.size)inspector.append(node('p','Pilih komponen untuk mengedit propertinya.','native-hint'));
        if(!blocks.length)container.append(node('div','Pilih komponen di atas untuk mulai.','pb-empty'));
        blocks.forEach((block,index)=>{
            const card=node('div',null,'pb-block');
            const head=node('div',null,'pb-block-head');head.draggable=true;head.dataset.index=index;
            const toggle=button('',()=>{selectedCustom=null;selected=new Set([index]);render();focusPreview();document.dispatchEvent(new Event('builder:properties'));});
            toggle.classList.add('layer-grip');toggle.setAttribute('aria-label','Pilih komponen');toggle.setAttribute('aria-pressed',String(selected.has(index)));card.classList.toggle('is-selected',selected.has(index));
            const title=button(block.heading||config.types[block.type]||'Komponen',()=>{selectedCustom=null;selected=new Set([index]);render();focusPreview();document.dispatchEvent(new Event('builder:properties'));},'builder-layer-select');title.setAttribute('aria-pressed',String(selected.has(index)));
            const up=button('',()=>swap(index,index-1));up.dataset.order='up';up.disabled=index===0;up.setAttribute('aria-label','Naikkan komponen');
            const down=button('',()=>swap(index,index+1));down.dataset.order='down';down.disabled=index===blocks.length-1;down.setAttribute('aria-label','Turunkan komponen');
            const remove=button('Hapus',async()=>{if(!await TCODialog.remove('Hapus komponen?',block.heading||config.types[block.type]))return;blocks.splice(index,1);selectedCustom=null;selected=new Set(blocks.length?[Math.min(index,blocks.length-1)]:[]);render();changed();},'pb-remove');
            head.append(toggle,title,up,down,remove);
            head.addEventListener('dragstart',e=>{dragFrom=index;e.dataTransfer.setData('text/plain',String(index));e.dataTransfer.effectAllowed='move';});
            head.addEventListener('dragover',e=>{if(dragFrom!==null)e.preventDefault();});
            head.addEventListener('drop',e=>{if(dragFrom!==null){e.preventDefault();e.stopPropagation();swap(dragFrom,index);}dragFrom=null;});
            head.addEventListener('dragend',()=>{dragFrom=null;});
            card.append(head);
            if(selected.has(index)){
                const body=node('div',null,'pb-block-body');body.append(node('h3',config.types[block.type]||'Komponen','builder-property-title'));
                const collection=block.type==='collection';
                if(collection){
                    const choice=(key,label,values)=>field(label,control('select',block[key],v=>{
                        block[key]=v;selectedCustom=null;render();
                    },values));
                    body.append(
                        choice('source','Sumber konten',[['custom','Produk kustom'],['vehicles','Aksesori Toyota'],['merchandise','GR Merchandise']]),
                        choice('variant','Informasi di samping judul',[['count','Jumlah item'],['brand','Inisial koleksi']]),
                        bind(block,'eyebrow','Label atas'),
                        bind(block,'heading','Judul utama'),
                        bind(block,'accent','Judul aksen'),
                        node('p','Kosongkan kedua judul untuk mengikuti nama halaman. Kategori mengikuti isi kartu.','native-hint'),
                        bind(block,'body','Deskripsi','textarea')
                    );
                    if(block.variant==='brand')body.append(bind(block,'badge','Inisial'),bind(block,'caption','Label inisial'));
                    else body.append(bind(block,'unit','Satuan jumlah'));
                    if(block.source!=='custom')body.append(bind(block,'columns','Kolom desktop','select',[[2,'2 kolom'],[3,'3 kolom'],[4,'4 kolom']],4));
                }else if(block.type!=='divider')body.append(bind(block,'heading','Judul komponen'));
                if(['text','hero','split'].includes(block.type)){
                    body.append(bind(block,'body','Konten','textarea'));
                    const controls=$('text-options').content.cloneNode(true);
                    for(const input of controls.querySelectorAll('[data-format]')){
                        const key=input.dataset.format;
                        const value=block.format?.[key]??'default';
                        if(input.type==='radio'){
                            input.name='paragraph-align-'+index;
                            input.checked=input.value===value;
                        }else input.value=value;
                        input.addEventListener('change',()=>{
                            block.format={...block.format,[key]:input.value};
                            changed();
                        });
                    }
                    body.append(controls);
                }
                if(['image','hero','split'].includes(block.type)){
                    body.append(field('Gambar dari Media Library',mediaSelect(block.media_id,v=>block.media_id=v)));
                    body.append(bind(block,'alt','Deskripsi gambar (opsional)'));
                }
                if(block.type==='split')body.append(bind(block,'image_side','Posisi gambar','select',[['left','Kiri'],['right','Kanan']],'left'));
                if(block.type==='gallery'){
                    const ids=block.media_ids??(block.media_ids=[]);
                    ids.forEach((id,j)=>{
                        const group=node('div',null,'pb-row-editor');
                        group.append(field('Gambar '+(j+1),mediaSelect(id,v=>{ids[j]=v;})));
                        group.append(button('Hapus gambar',async()=>{if(!await TCODialog.remove('Hapus gambar dari galeri?','Gambar '+(j+1),'File tetap tersedia di Media Library.'))return;ids.splice(j,1);render();changed();},'pb-inline-remove'));body.append(group);
                    });
                    const add=button('+ Tambah gambar',()=>{ids.push(null);render();changed();},'pb-inline-add');add.disabled=ids.length>=12;body.append(add);
                }
                if(collection||block.type==='cards'||block.type==='catalog'){
                    for(const [key,label] of [['show_search','Tampilkan pencarian'],['show_categories','Tampilkan filter kategori']]){
                        const input=node('input');
                        input.type='checkbox';
                        input.checked=Boolean(block[key]??collection);
                        const option=node('label',null,'pb-transparent');
                        option.append(input,label);
                        body.append(option);
                        input.addEventListener('change',()=>{
                            block[key]=input.checked;
                            render();
                            changed();
                        });
                    }
                    if(block.show_search??collection)body.append(bind(block,'placeholder','Teks pencarian'));
                }
                if(block.type==='cards'||(collection&&block.source==='custom')){
                    const mount=node('div');body.append(mount);
                    window.TCOCardEditor.mount(mount,block.cards||{},value=>{block.cards=value;changed();},{collection:block.show_categories??collection});
                    if(Number.isInteger(selectedCustom))mount.dispatchEvent(new CustomEvent('tco:select-card',{detail:{kind:'custom',index:selectedCustom}}));
                }
                if(block.type==='catalog')body.append(bind(block,'source','Sumber katalog','select',[['vehicles','Unit kendaraan'],['merchandise','GR Merchandise']],'vehicles'));
                if(['catalog','gallery'].includes(block.type))body.append(bind(block,'columns','Kolom desktop','select',[[2,'2 kolom'],[3,'3 kolom'],[4,'4 kolom']],3));
                if(['faq','table'].includes(block.type))addRows(block,body);
                const details=node('details');details.append(node('summary','Pengaturan tampilan'));
                const grid=node('div',null,'pb-style-grid');
                const background=bind(block,'background','Warna latar','color',null,block.type==='hero'?'#18382b':'#ffffff');
                const transparent=node('input');
                transparent.type='checkbox';
                transparent.checked=Boolean(block.transparent);
                const toggle=node('label',null,'pb-transparent');
                toggle.append(transparent,'Latar transparan');
                const swatch=background.querySelector('input');
                swatch.disabled=transparent.checked;
                transparent.addEventListener('change',()=>{
                    block.transparent=transparent.checked;
                    swatch.disabled=transparent.checked;
                    changed();
                });
                grid.append(toggle,background,bind(block,'color','Warna teks','color',null,block.type==='hero'?'#ffffff':'#202923'),
                    bind(block,'align','Perataan blok','select',[['left','Kiri'],['center','Tengah'],['right','Kanan']],'left'),
                    bind(block,'heading_size','Ukuran judul','select',[['small','Kecil'],['medium','Sedang'],['large','Besar']],'medium'),
                    bind(block,'width','Lebar','select',[['normal','Ringkas'],['wide','Lebar'],['full','Penuh']],'wide'),
                    bind(block,'spacing','Jarak','select',[['compact','Rapat'],['normal','Normal'],['spacious','Lapang']],'normal'));
                details.append(grid);body.append(details);inspector.append(body);
            }
            container.append(card);
        });
        form.querySelectorAll('[data-add-block]').forEach(b=>b.disabled=blocks.length>=50);
    }
    function addBlock(type,index=blocks.length){
        if(blocks.length>=50||!Object.hasOwn(config.types,type))return;
        blocks.splice(index,0,type==='collection'?{...JSON.parse(JSON.stringify(config.collection)),show_search:false,show_categories:false}:{type,heading:'',...(type==='catalog'?{source:'vehicles',columns:3}:type==='gallery'?{media_ids:[],columns:3}:['faq','table'].includes(type)?{rows:[]}:{})});
        selectedCustom=null;selected=new Set([index]);render();changed();
        container.children[index]?.scrollIntoView({block:'nearest'});
        document.dispatchEvent(new Event('builder:properties'));
    }
    form.querySelectorAll('[data-add-block]').forEach(b=>{
        b.addEventListener('click',()=>addBlock(b.dataset.addBlock));
        b.draggable=true;
        b.addEventListener('dragstart',e=>{e.dataTransfer.setData('application/x-tco-block',b.dataset.addBlock);e.dataTransfer.effectAllowed='copy';});
    });
    container.addEventListener('dragover',e=>{if(e.dataTransfer.types.includes('application/x-tco-block'))e.preventDefault();});
    container.addEventListener('drop',e=>{const type=e.dataTransfer.getData('application/x-tco-block');if(type){e.preventDefault();const row=e.target.closest('[data-index]');addBlock(type,row?Number(row.dataset.index):blocks.length);}});
    function focusPreview(){const index=[...selected][0];if(Number.isInteger(index))frame.contentWindow?.postMessage({type:'tco:focus-block',index,cardIndex:selectedCustom},'*');}
    frame.addEventListener('load',focusPreview);
    window.addEventListener('message',e=>{
        if(e.source!==frame.contentWindow||e.origin!=='null'||e.data?.type!=='tco:select-block')return;
        const index=e.data.index;if(!Number.isInteger(index)||!blocks[index])return;
        selectedCustom=['cards','collection'].includes(blocks[index].type)&&Number.isInteger(e.data.cardIndex)&&blocks[index].cards?.items?.[e.data.cardIndex]?e.data.cardIndex:null;
        selected=new Set([index]);render();document.dispatchEvent(new Event('builder:properties'));
    });
    function normalize(){
        // Ignore empty gallery slots but retain all assigned image IDs and other content.
        return blocks.map(b=>b.type==='gallery'?{...b,media_ids:(b.media_ids||[]).filter(v=>v!==null&&v!=='')}:b);
    }
    async function preview(){
        if(pending)pending.abort();
        const controller=new AbortController();pending=controller;
        status.textContent='Memuat pratinjau…';
        const data=new FormData();data.set('_token',form.querySelector('[name="_token"]').value);
        if(config.pageId)data.set('page_id',config.pageId);
        data.set('show_menu',form.querySelector('input[type=checkbox][name=show_menu]').checked?'1':'0');
        data.set('title',$('page-title').value);data.set('blocks',JSON.stringify(normalize()));
        try{
            const response=await fetch(config.preview,{method:'POST',body:data,signal:controller.signal,headers:{Accept:'application/json, text/html'}});
            if(!response.ok){let message='Pratinjau gagal. Periksa isian atau login ulang.';try{message=(await response.json()).message||message;}catch{}throw Error(message);}
            const html=await response.text();
            if(!controller.signal.aborted){window.TCOCanvas.render(html);status.textContent='Pratinjau perubahan belum tersimpan.';}
        }catch(error){if(error.name!=='AbortError')status.textContent=error.message;}
    }
    function sizePreview(){
        const w=deviceWidth,availableWidth=Math.max(100,wrap.clientWidth-16),availableHeight=Math.max(120,wrap.clientHeight-16);
        const scale=Math.min(1,availableWidth/w);
        frame.style.width=w+'px';frame.style.height=(availableHeight/scale)+'px';frame.style.transform='scale('+scale+')';
        frame.style.left='max(8px, calc((100% - '+(w*scale)+'px) / 2))';
    }
    function device(value){deviceWidth=value;for(const [id,width] of [['pb-desktop',1100],['pb-tablet',768],['pb-mobile',390]])$(id).setAttribute('aria-pressed',String(width===value));sizePreview();}
    $('pb-desktop').addEventListener('click',()=>device(1100));$('pb-tablet').addEventListener('click',()=>device(768));$('pb-mobile').addEventListener('click',()=>device(390));$('pb-refresh').addEventListener('click',preview);
    window.addEventListener('resize',sizePreview);if(window.ResizeObserver)new ResizeObserver(sizePreview).observe(wrap);
    form.addEventListener('change',e=>{if(e.target.dataset.cardDevice)device(Number(e.target.dataset.cardDevice));});
    form.addEventListener('invalid',()=>document.dispatchEvent(new Event('builder:properties')),true);
    form.querySelector('input[type=checkbox][name=show_menu]').addEventListener('change',changed);
    $('page-slug').addEventListener('input',()=>slugEdited=true);
    $('page-title').addEventListener('input',()=>{
        if(!slugEdited)$('page-slug').value=$('page-title').value.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
        changed();
    });
    $('builder-media-refresh').addEventListener('click',async()=>{
        const button=$('builder-media-refresh');button.disabled=true;
        try{
            const response=await fetch(config.mediaOptions,{headers:{Accept:'application/json'},cache:'no-store'});
            if(!response.ok)throw Error('Tidak dapat memuat media.');
            config.media=await response.json();render();changed();
        }catch(error){status.textContent=error.message;}
        finally{button.disabled=false;}
    });
    form.addEventListener('submit',e=>{
        input.value=JSON.stringify(normalize());
    });
    render();serialize();sizePreview();preview();
})();
