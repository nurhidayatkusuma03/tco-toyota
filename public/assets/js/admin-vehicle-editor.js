(() => {
    'use strict';
    const root=document.querySelector('[data-vehicle-editor]');
    if(!root)return;
    const tabs=[...root.querySelectorAll('[data-vehicle-tab]')], panels=[...root.querySelectorAll('[data-vehicle-panel]')];
    const main=root.querySelector('#vehicle-edit-form'), save=root.querySelector('[data-vehicle-save]');
    const tabField=main.querySelector('[name="editor_tab"]');
    const dirty=new Set();
    const stage=root.querySelector('.studio-stage'), photo=stage.querySelector('img'), empty=stage.querySelector('.studio-empty');
    const rail=root.querySelector('[data-studio-colors]'), variants=[...root.querySelectorAll('.vehicle-color-editor')];
    const inspector=root.querySelector('.studio-inspector');
    let activeTab='info', variant=variants.find(v=>v.open)||variants.find(v=>v.querySelector('[name="is_default"]:checked'))||variants[0];
    let angle='hero_media_id';
    const fields={hero_media_id:'Utama',poster_media_id:'Poster',front_media_id:'Depan',rear_media_id:'Belakang'};
    const imageUrl=(form,key)=>form?.querySelector('select[name="'+key+'"]')?.selectedOptions[0]?.dataset.url;
    function preview(reset=false){
        const color=activeTab==='colors'?variant:null;
        const source=color||main;
        const choices=Object.keys(fields).filter(key=>imageUrl(source,key));
        if(reset||!choices.includes(angle))angle=choices[0];
        for(const button of stage.querySelectorAll('button')){
            button.hidden=!choices.includes(button.dataset.angle)||choices.length<2;
            button.setAttribute('aria-pressed',String(angle===button.dataset.angle));
        }
        const name=main.elements.namedItem('name').value.trim() || 'Unit baru';
        stage.querySelector('h2').textContent=(main.elements.namedItem('title').value.trim()||name).replaceAll('|',' ');
        stage.querySelector('.studio-copy p').textContent=main.elements.namedItem('tagline').value;
        const url=angle&&imageUrl(source,angle);
        photo.hidden=!url;empty.hidden=Boolean(url);
        if(url){if(photo.getAttribute('src')!==url)photo.src=url;photo.alt=[name,fields[angle]].join(' ');}
        else photo.removeAttribute('src');
        const colorName=color?.querySelector('input[name="name"]').value.trim();
        stage.querySelector('.studio-caption').textContent=[colorName,fields[angle]].filter(Boolean).join(' · ');
    }
    for(const [key,label] of Object.entries(fields)){
        const button=document.createElement('button');button.type='button';button.textContent=label;button.dataset.angle=key;
        button.addEventListener('click',()=>{angle=key;preview();});
        stage.querySelector('.studio-stage-tools').append(button);
    }
    const colorButtons=variants.map(item=>{
        const button=document.createElement('button');button.type='button';
        const swatch=item.querySelector('.color-swatch');
        if(swatch)button.append(swatch.cloneNode());
        const label=document.createElement('span');label.textContent=item.id==='vehicle-new-color'?'Tambah warna baru':item.querySelector('input[name=name]')?.value || 'Tanpa nama';
        button.append(label);
        if(item.querySelector('[name="is_default"]:checked')){
            const badge=document.createElement('small');badge.textContent='Default';button.append(badge);
        }
        rail.append(button);
        button.addEventListener('click',()=>{variant=item;show('colors');});
        return button;
    });
    function show(name,focus=false){
        if(!tabs.some(tab=>tab.dataset.vehicleTab===name))name='info';
        tabs.forEach(tab=>{
            const active=tab.dataset.vehicleTab===name;
            tab.setAttribute('aria-selected',String(active));tab.tabIndex=active?0:-1;
            if(active&&focus)tab.focus();
        });
        panels.forEach(panel=>panel.hidden=panel.dataset.vehiclePanel!==name);
        const reset=activeTab!==name||name==='colors';
        activeTab=name;
        rail.hidden=name!=='colors';
        variants.forEach((item,i)=>{
            const chosen=item===variant;
            item.hidden=!chosen;item.open=chosen;
            colorButtons[i].setAttribute('aria-pressed',String(chosen));
        });
        inspector.scrollTop=0;
        preview(reset);
        save.hidden=name==='colors';
        if(name!=='colors')tabField.value=name;
    }

    tabs.forEach((tab,index)=>{
        tab.addEventListener('click',()=>show(tab.dataset.vehicleTab));
        tab.addEventListener('keydown',event=>{
            let next;
            if(event.key==='ArrowRight'||event.key==='ArrowDown')next=(index+1)%tabs.length;
            else if(event.key==='ArrowLeft'||event.key==='ArrowUp')next=(index+tabs.length-1)%tabs.length;
            else if(event.key==='Home')next=0;
            else if(event.key==='End')next=tabs.length-1;
            else return;
            event.preventDefault();show(tabs[next].dataset.vehicleTab,true);
        });
    });
    root.addEventListener('input',event=>{
        const color=event.target.closest('.vehicle-color-editor');
        if(color&&color.id!=='vehicle-new-color'){
            const button=colorButtons[variants.indexOf(color)];
            if(event.target.name==='hex')button.querySelector('.color-swatch').style.backgroundColor=event.target.value;
            if(event.target.name==='name')button.querySelector('span:last-of-type').textContent=event.target.value||'Tanpa nama';
        }
        if(event.target.matches('[name="name"],[name="title"],[name="tagline"]'))preview();
    });
    root.addEventListener('change',event=>{
        if(event.target.closest('[data-media-field]')){
            if(event.target.value)angle=event.target.name;
            preview();
        }
    });

    // Reveal hidden fields before the browser focuses the first invalid input.
    let revealing=false;
    root.addEventListener('invalid',event=>{
        if(revealing)return;
        const panel=event.target.closest('[data-vehicle-panel]');
        if(!panel)return;
        revealing=true;variant=event.target.closest("details")||variant;show(panel.dataset.vehiclePanel);
        const details=event.target.closest('details');if(details)details.open=true;
        queueMicrotask(()=>{revealing=false;});
    },true);
    root.addEventListener('input',event=>{if(event.target.form)dirty.add(event.target.form);});
    root.addEventListener('change',event=>{if(event.target.form)dirty.add(event.target.form);});
    root.addEventListener('submit',event=>{
        if(event.defaultPrevented)return;
        if([...dirty].some(form=>form!==event.target)&&!confirm('Ada perubahan pada form lain yang belum disimpan. Lanjutkan dan abaikan perubahan tersebut?'))event.preventDefault();
    });
    show(root.dataset.initialTab);
    root.querySelector('.vehicle-editor-tabs').hidden=false;
    stage.hidden=false;
    root.classList.add('studio-ready');
})();
