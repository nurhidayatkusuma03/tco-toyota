// Keep the original form controls for validation and submission.
(() => {
    const controls=new WeakMap();
    let open=null, serial=0;
    const el=(tag,cls,text)=>{
        const n=document.createElement(tag);
        n.className=cls;
        if(text!=null)n.textContent=text;
        return n;
    };
    function close(focus=false){
        if(!open)return;
        const {button,panel}=open;
        open=null;
        button.setAttribute('aria-expanded','false');
        button.removeAttribute('aria-controls');
        panel.remove();
        if(focus)button.focus({preventScroll:true});
    }
    function show(select,button){
        if(open?.button===button)return close(true);
        close();
        const panel=el('div','choice-panel'), list=el('div','choice-list');
        const label=button.getAttribute('aria-label');
        list.id='choices-'+(++serial);
        list.setAttribute('role','listbox');
        list.setAttribute('aria-label',label);
        const search=el('input','choice-query');
        search.type='search';
        search.placeholder='Cari pilihan…';
        search.setAttribute('aria-label','Cari '+label);
        if(select.options.length>8)panel.append(search);
        panel.append(list);
        (select.closest('dialog')||document.body).append(panel);
        button.setAttribute('aria-expanded','true');
        button.setAttribute('aria-controls',list.id);
        open={panel,button};
        const box=button.getBoundingClientRect();
        const above=innerHeight-box.bottom<240 && box.top>innerHeight-box.bottom;
        const width=Math.min(innerWidth-16,Math.max(170,box.width));
        Object.assign(panel.style,{width:width+'px',left:Math.max(8,Math.min(innerWidth-width-8,box.left))+'px',
            [above?'bottom':'top']:(above?innerHeight-box.top+5:box.bottom+5)+'px',
            maxHeight:Math.min(330,(above?box.top:innerHeight-box.bottom)-12)+'px'});
        let rows=[],cursor;
        function highlight(i){
            cursor=i;
            rows.forEach((r,j)=>r.classList.toggle('current',i===j));
            if(rows[i]){
                list.setAttribute('aria-activedescendant',rows[i].id);
                rows[i].scrollIntoView({block:'nearest'});
            }else list.removeAttribute('aria-activedescendant');
        }
        function draw(){
            rows=[];list.replaceChildren();
            let group=null,active=0;
            for(const opt of select.options){
                if(opt.hidden||opt.parentElement.hidden||!opt.label.toLowerCase().includes(search.value.trim().toLowerCase()))continue;
                if(group!==opt.parentElement){
                    group=opt.parentElement;
                    if(group.tagName==='OPTGROUP')list.append(el('div','choice-group',group.label));
                }
                const row=el('div','choice-item',opt.label);
                row.setAttribute('role','option');
                row.setAttribute('aria-selected',String(opt.selected));
                list.append(row);
                if(opt.matches(':disabled')){row.setAttribute('aria-disabled','true');continue;}
                row.id=list.id+'-'+opt.index;
                if(opt.selected)active=rows.length;
                rows.push(row);
                row.onclick=()=>{
                    close(true);
                    if(select.selectedIndex===opt.index)return;
                    select.selectedIndex=opt.index;
                    controls.get(select)?.();
                    for(const type of ['input','change'])select.dispatchEvent(new Event(type,{bubbles:true}));
                };
            }
            if(!list.children.length)list.append(el('div','choice-group','Tidak ada hasil'));
            highlight(active);
        }
        list.tabIndex=0;
        search.oninput=draw;
        panel.onkeydown=e=>{
            if(e.key==='Tab'){close(true);return;}
            if(e.key==='Escape'){e.preventDefault();e.stopPropagation();close(true);return;}
            if(e.key==='Enter'||(e.key===' '&&e.target===list)){e.preventDefault();rows[cursor]?.click();return;}
            const next={ArrowDown:cursor+1,ArrowUp:cursor-1,Home:0,End:rows.length-1}[e.key];
            if(typeof next==='number'){e.preventDefault();highlight(Math.min(rows.length-1,Math.max(0,next)));}
        };
        draw();
        (search.isConnected?search:list).focus({preventScroll:true});
    }
    function enhance(select){
        if(controls.has(select)||select.multiple||select.closest('[data-media-field].is-enhanced'))return;
        const existing=select.nextElementSibling;
        const button=existing?.matches('[data-choice-trigger]')?existing:el('button','choice-trigger');
        const value=button.querySelector('.choice-value')||el('span','choice-value');
        button.type='button';
        button.append(value);
        button.setAttribute('aria-haspopup','listbox');
        button.setAttribute('aria-expanded','false');
        const label=select.labels?.[0];
        const name=select.getAttribute('aria-label')||[...(label?.childNodes||[])].filter(n=>n.nodeType===3).map(n=>n.textContent).join('').trim()||select.name||'Pilih';
        const sync=()=>{
            value.textContent=select.selectedOptions[0]?.label||'Pilih';
            button.title=value.textContent;
            button.disabled=select.disabled;
            button.hidden=select.hidden;
            button.setAttribute('aria-label',name+' — '+value.textContent);
            button.setAttribute('aria-invalid',String(!select.validity.valid&&select.matches(':user-invalid')));
        };
        controls.set(select,sync);
        select.classList.add('choice-source');
        select.tabIndex=-1;
        select.setAttribute('aria-hidden','true');
        if(button!==existing)select.after(button);
        select.addEventListener('change',sync);
        select.addEventListener('invalid',e=>{e.preventDefault();requestAnimationFrame(()=>{sync();button.focus();});});
        select.addEventListener('focus',()=>button.focus());
        select.addEventListener('click',e=>{e.preventDefault();button.focus();});
        button.onclick=()=>show(select,button);
        button.onkeydown=e=>{if(['ArrowDown','ArrowUp'].includes(e.key)){e.preventDefault();show(select,button);}};
        sync();
    }
    function scan(node){
        if(node.nodeType!==1)return;
        if(node.matches('select'))enhance(node);
        node.querySelectorAll('select').forEach(enhance);
    }
    window.TCOSelect={enhance};
    scan(document.body);
    new MutationObserver(events=>{
        if(open&&!open.button.isConnected)close();
        for(const e of events){
            if(e.target.closest?.('.choice-panel,.choice-trigger'))continue;
            const source=e.target.closest?.('select');
            if(source)controls.get(source)?.();
            e.addedNodes.forEach(scan);
        }
    }).observe(document.body,{childList:true,subtree:true,attributes:true,attributeFilter:['disabled','hidden','selected']});
    document.addEventListener('pointerdown',e=>{if(open&&!open.panel.contains(e.target)&&!open.button.contains(e.target))close();},true);
    document.addEventListener('scroll',e=>{if(open&&!open.panel.contains(e.target))close();},true);
    document.addEventListener('focusin',e=>{
        if(open&&!open.panel.contains(e.target)&&e.target!==open.button)close();
    });
    document.addEventListener('reset',()=>setTimeout(()=>document.querySelectorAll('select').forEach(s=>controls.get(s)?.())));
    window.addEventListener('resize',()=>close());
})();
