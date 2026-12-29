(() => {
    'use strict';
    const root=document.querySelector('[data-vehicle-editor]');
    if(!root)return;
    const tabs=[...root.querySelectorAll('[data-vehicle-tab]')], panels=[...root.querySelectorAll('[data-vehicle-panel]')];
    const main=root.querySelector('#vehicle-edit-form'), save=root.querySelector('[data-vehicle-save]');
    const tabField=main.querySelector('[name="editor_tab"]');
    const dirty=new Set();
    function show(name,focus=false){
        if(!tabs.some(tab=>tab.dataset.vehicleTab===name))name='info';
        tabs.forEach(tab=>{
            const active=tab.dataset.vehicleTab===name;
            tab.setAttribute('aria-selected',String(active));tab.tabIndex=active?0:-1;
            if(active&&focus)tab.focus();
        });
        panels.forEach(panel=>panel.hidden=panel.dataset.vehiclePanel!==name);
        save.hidden=name==='colors';
        if(name!=='colors')tabField.value=name;
    }
    root.querySelector('.vehicle-editor-tabs').hidden=false;
    tabs.forEach((tab,index)=>{
        tab.addEventListener('click',()=>show(tab.dataset.vehicleTab));
        tab.addEventListener('keydown',event=>{
            let next;
            if(event.key==='ArrowRight')next=(index+1)%tabs.length;
            else if(event.key==='ArrowLeft')next=(index+tabs.length-1)%tabs.length;
            else if(event.key==='Home')next=0;
            else if(event.key==='End')next=tabs.length-1;
            else return;
            event.preventDefault();show(tabs[next].dataset.vehicleTab,true);
        });
    });
    const add=root.querySelector('[data-vehicle-add-color]');
    if(add){
        add.hidden=false;
        add.addEventListener('click',()=>{
            const details=root.querySelector('#vehicle-new-color');details.open=true;
            details.scrollIntoView({block:'nearest'});details.querySelector('input[name="name"]').focus();
        });
    }
    // Reveal hidden fields before the browser focuses the first invalid input.
    let revealing=false;
    root.addEventListener('invalid',event=>{
        if(revealing)return;
        const panel=event.target.closest('[data-vehicle-panel]');
        if(!panel)return;
        revealing=true;show(panel.dataset.vehiclePanel);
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
})();
