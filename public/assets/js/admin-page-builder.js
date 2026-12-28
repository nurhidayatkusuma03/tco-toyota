(() => {
    'use strict';
    const config=window.TCO_PAGE_BUILDER;
    const form=document.querySelector('#page-editor');
    if(!config || !form) return;
    const $=id=>document.getElementById(id);
    const input=$('builder-data'), container=$('builder-blocks'), frame=$('pb-preview-frame'), wrap=$('pb-preview-wrap'), status=$('pb-preview-status');
    let blocks=[];
    try { const decoded=JSON.parse(input.value); if(Array.isArray(decoded)) blocks=decoded; } catch { status.textContent='Data komponen sebelumnya tidak valid.'; }
    let timer, pending, dragFrom=null, desktop=true;
    let selected=new Set(blocks.length ? [0] : []);
    let slugEdited=config.editing || Boolean($('page-slug').value);
    const node=(tag,text,cls)=>{
        const e=document.createElement(tag);
        if(text!==undefined && text!==null)e.textContent=text;
        if(cls)e.className=cls;
        return e;
    };
    const button=(text,fn,cls='secondary')=>{const e=node('button',text,cls);e.type='button';e.addEventListener('click',fn);return e;};
    const field=(label,control)=>{const e=node('label',label,'pb-field');e.append(control);return e;};
    function serialize(){input.value=JSON.stringify(blocks);}
    function changed(){serialize();clearTimeout(timer);timer=setTimeout(preview,700);}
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
        return field(label,control(type,block[key]??fallback,val=>{block[key]=type==='select'&&key==='columns'?Number(val):val;},choices));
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
        selected=new Set([to]);render();changed();
    }
    function addRows(block,body){
        const rows=block.rows??(block.rows=[]);
        const rowTitle=block.type==='faq'?'Pertanyaan':'Spesifikasi';
        rows.forEach((row,index)=>{
            const group=node('div',null,'pb-row-editor');
            group.append(field(rowTitle,control('text',row.left,v=>row.left=v)),field(block.type==='faq'?'Jawaban':'Nilai',control('textarea',row.right,v=>row.right=v)));
            group.append(button('Hapus baris',()=>{rows.splice(index,1);render();changed();},'pb-inline-remove'));body.append(group);
        });
        const add=button(block.type==='faq'?'+ Tambah pertanyaan':'+ Tambah baris',()=>{rows.push({left:'',right:''});render();changed();},'pb-inline-add');add.disabled=rows.length>=30;body.append(add);
    }
    function render(){
        container.replaceChildren();
        if(!blocks.length)container.append(node('div','Belum ada komponen. Pilih jenis komponen lalu klik Tambah.','pb-empty'));
        blocks.forEach((block,index)=>{
            const card=node('div',null,'pb-block');
            const head=node('div',null,'pb-block-head');head.draggable=true;head.dataset.index=index;
            const toggle=button(selected.has(index)?'▾':'▸',()=>{if(selected.has(index))selected.delete(index);else selected.add(index);render();});
            toggle.setAttribute('aria-label','Buka atau tutup komponen');toggle.setAttribute('aria-expanded',String(selected.has(index)));
            const title=node('strong',config.types[block.type]||'Komponen');
            const up=button('↑',()=>swap(index,index-1));up.disabled=index===0;up.setAttribute('aria-label','Naikkan komponen');
            const down=button('↓',()=>swap(index,index+1));down.disabled=index===blocks.length-1;down.setAttribute('aria-label','Turunkan komponen');
            const remove=button('Hapus',()=>{if(!confirm('Hapus komponen ini dari halaman?'))return;blocks.splice(index,1);selected=new Set();render();changed();},'pb-remove');
            head.append(toggle,title,up,down,remove);
            head.addEventListener('dragstart',e=>{dragFrom=index;e.dataTransfer.setData('text/plain',String(index));e.dataTransfer.effectAllowed='move';});
            head.addEventListener('dragover',e=>{if(dragFrom!==null)e.preventDefault();});
            head.addEventListener('drop',e=>{e.preventDefault();if(dragFrom!==null)swap(dragFrom,index);dragFrom=null;});
            head.addEventListener('dragend',()=>{dragFrom=null;});
            card.append(head);
            if(selected.has(index)){
                const body=node('div',null,'pb-block-body');
                if(block.type!=='divider')body.append(bind(block,'heading','Judul komponen'));
                if(['text','hero','split'].includes(block.type))body.append(bind(block,'body','Konten','textarea'));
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
                        group.append(button('Hapus gambar',()=>{ids.splice(j,1);render();changed();},'pb-inline-remove'));body.append(group);
                    });
                    const add=button('+ Tambah gambar',()=>{ids.push(null);render();changed();},'pb-inline-add');add.disabled=ids.length>=12;body.append(add);
                }
                if(block.type==='cards'){
                    const mount=node('div');body.append(mount);
                    window.TCOCardEditor.mount(mount,block.cards||{},value=>{block.cards=value;changed();});
                }
                if(block.type==='catalog')body.append(bind(block,'source','Sumber katalog','select',[['vehicles','Unit kendaraan'],['merchandise','GR Merchandise']],'vehicles'));
                if(['catalog','gallery'].includes(block.type))body.append(bind(block,'columns','Kolom desktop','select',[[2,'2 kolom'],[3,'3 kolom'],[4,'4 kolom']],3));
                if(['faq','table'].includes(block.type))addRows(block,body);
                const details=node('details');details.append(node('summary','Pengaturan tampilan'));
                const grid=node('div',null,'pb-style-grid');
                grid.append(bind(block,'background','Warna latar','color',null,block.type==='hero'?'#18382b':'#ffffff'),bind(block,'color','Warna teks','color',null,block.type==='hero'?'#ffffff':'#202923'),
                    bind(block,'align','Perataan','select',[['left','Kiri'],['center','Tengah'],['right','Kanan']],'left'),
                    bind(block,'heading_size','Ukuran judul','select',[['small','Kecil'],['medium','Sedang'],['large','Besar']],'medium'),
                    bind(block,'width','Lebar','select',[['normal','Ringkas'],['wide','Lebar'],['full','Penuh']],'wide'),
                    bind(block,'spacing','Jarak','select',[['compact','Rapat'],['normal','Normal'],['spacious','Lapang']],'normal'));
                details.append(grid);body.append(details);card.append(body);
            }
            container.append(card);
        });
        $('builder-add').disabled=blocks.length>=50;
    }
    $('builder-add').addEventListener('click',()=>{
        if(blocks.length>=50)return;
        const type=$('builder-type').value;
        blocks.push({type,heading:'',...(type==='catalog'?{source:'vehicles',columns:3}:type==='gallery'?{media_ids:[],columns:3}:['faq','table'].includes(type)?{rows:[]}:{})});
        selected=new Set([blocks.length-1]);render();changed();
        container.lastElementChild?.scrollIntoView({block:'nearest'});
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
        data.set('title',$('page-title').value);data.set('blocks',JSON.stringify(normalize()));
        try{
            const response=await fetch(config.preview,{method:'POST',body:data,signal:controller.signal,headers:{Accept:'application/json, text/html'}});
            if(!response.ok){let message='Pratinjau gagal. Periksa isian atau login ulang.';try{message=(await response.json()).message||message;}catch{}throw Error(message);}
            const html=await response.text();
            if(!controller.signal.aborted){frame.srcdoc=html;status.textContent='Pratinjau perubahan belum tersimpan.';}
        }catch(error){if(error.name!=='AbortError')status.textContent=error.message;}
    }
    function sizePreview(){
        const w=desktop?1100:390,h=desktop?740:800;
        const scale=Math.min(1,Math.max(100,wrap.clientWidth-16)/w);
        frame.style.width=w+'px';frame.style.height=h+'px';frame.style.transform='scale('+scale+')';
        wrap.style.height=(h*scale+16)+'px';
        frame.style.left='max(8px, calc((100% - '+(w*scale)+'px) / 2))';
    }
    function device(value){
        desktop=value;$('pb-desktop').setAttribute('aria-pressed',String(value));$('pb-mobile').setAttribute('aria-pressed',String(!value));sizePreview();
    }
    $('pb-desktop').addEventListener('click',()=>device(true));
    $('pb-mobile').addEventListener('click',()=>device(false));
    $('pb-refresh').addEventListener('click',preview);
    window.addEventListener('resize',sizePreview);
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
        if(config.published && e.submitter?.value==='0' && !confirm('Menyimpan sebagai draft akan menyembunyikan halaman ini dari website. Lanjutkan?')){e.preventDefault();return;}
        input.value=JSON.stringify(normalize());
    });
    render();serialize();sizePreview();preview();
})();
