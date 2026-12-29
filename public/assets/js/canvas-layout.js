(() => {
    'use strict';
    const preview=parent!==window && !!document.querySelector('script[src*="builtin-preview.js"],script[src*="custom-builder-preview.js"]');
    if(!preview&&![...document.querySelectorAll('[data-positions]')].some(node=>Object.keys(JSON.parse(node.dataset.positions||'{}')).length))return;
    const custom=document.body.classList.contains('tco-content-page');
    const device=()=>innerWidth<=600?'mobile':innerWidth<=900?'tablet':'desktop';
    const scopeOf=node=>node.closest('.tco-block') || (custom?null:document.body);
    const selector='[data-catalog-record],.tco-custom-card,.tco-builder-card,.tco-block-photo,.tco-divider,.tco-table-scroll,.tco-faq details,.contact-button,.hero-kicker,.hero-description,.merch-detail-visual,.hero-trio-combined,.tco-builder-hero>img,h1,h2,p,blockquote,ol,ul,.tco-block-inner';
    function identify(node){
        const section=node.closest('.tco-block,main>section[id]');
        if(!section)return null;
        const prefix=section.classList.contains('tco-block')?'block':section.id;
        if(node.dataset.catalogRecord)return prefix+'-record-'+node.dataset.catalogRecord;
        const type=['tco-custom-card','tco-builder-card','tco-block-photo','tco-block-inner'].find(c=>node.classList.contains(c));
        const kind=type?'.'+type:node.tagName.toLowerCase();
        if(node.closest('.tco-custom-body,[data-catalog-record] *,.tco-builder-card>*'))return null;
        const items=[...section.querySelectorAll(kind)].filter(n=>!n.closest('[data-catalog-record],.tco-custom-body,.tco-builder-card>*'));
        return prefix+'-'+(type||kind)+'-'+items.indexOf(node);
    }
    const base={x:0,y:0,z:1,scale:100};
    function positions(scope){return JSON.parse(scope.dataset.positions||'{}');}
    function paint(node,data){
        if(!data){
            if(node.hasAttribute('data-placed')){
                node.style.cssText=node.dataset.placed;
                delete node.dataset.placed;
            }
            return;
        }
        if(!node.hasAttribute('data-placed'))node.dataset.placed=node.style.cssText;
        if(getComputedStyle(node).position==='static')node.style.position='relative';
        Object.assign(node.style,{translate:data.x+'% '+data.y+'%',scale:String(data.scale/100),zIndex:String(data.z)});
    }
    function refresh(){
        document.querySelectorAll('[data-positions]').forEach(scope=>{
            const settings=positions(scope);
            scope.querySelectorAll(selector).forEach(node=>{
                if(scopeOf(node)!==scope)return;
                const key=identify(node);
                if(key)paint(node,settings[device()+':'+key]);
            });
        });
    }
    let update;
    const queue=()=>{cancelAnimationFrame(update);update=requestAnimationFrame(refresh);};
    refresh();
    window.addEventListener('resize',queue);
    new MutationObserver(queue).observe(document.querySelector('main'),{subtree:true,childList:true});
    if(!preview)return;

    const origin=new URL(document.baseURI).origin;
    const channel=new MessageChannel();
    parent.postMessage({type:'canvas:ready'},origin,[channel.port2]);
    const send=data=>channel.port1.postMessage(data);
    const style=document.createElement('style');
    style.textContent='html.placing main{touch-action:none;user-select:none}html.placing main :is('+selector+'){cursor:move}html.placing [data-moving]{outline:2px solid #209362!important;outline-offset:3px}';
    document.head.append(style);
    let moving=false,drag=null,picked=null;
    const clamp=(n,min,max)=>Math.min(max,Math.max(min,Math.round(n)));
    function select(node){
        picked?.removeAttribute('data-moving');
        picked=node;
        if(node)node.setAttribute('data-moving','');
        send({type:'canvas:selected',active:!!node});
    }
    const undo=[],redo=[];
    function historyState(){
        send({type:'canvas:history',undo:undo.length>0,redo:redo.length>0});
    }
    function clearHistory(){
        undo.length=redo.length=0;
        historyState();
    }
    window.addEventListener('resize',clearHistory);
    function commit(value,record=true){
        const scope=scopeOf(picked);
        const key=device()+':'+identify(picked);
        const settings={...positions(scope)};
        if(record){
            undo.push({node:picked,before:settings[key]??null,after:value});
            if(undo.length>60)undo.shift();
            redo.length=0;
            historyState();
        }
        if(value)settings[key]=value;else delete settings[key];
        scope.dataset.positions=JSON.stringify(settings);
        paint(picked,value);
        send({type:'canvas:place',index:custom?Number(scope.dataset.previewBlock):null,key,value});
    }
    const read=node=>({...base,...positions(scopeOf(node))[device()+':'+identify(node)]});
    window.addEventListener('pointerdown',e=>{
        if(!moving||!e.isPrimary||e.button!==0)return;
        const node=e.target.closest('[data-catalog-record],.tco-custom-card,.tco-builder-card')||e.target.closest(selector);
        if(!node||!identify(node)||(!custom && node.closest('.tco-block')))return select(null);
        e.preventDefault();e.stopImmediatePropagation();
        select(node);
        node.setPointerCapture(e.pointerId);
        drag={start:read(node),x:e.clientX,y:e.clientY};
    },true);
    window.addEventListener('pointermove',e=>{
        if(!drag||!e.isPrimary)return;
        const {start,x,y}=drag;
        drag.next={...start,x:clamp(start.x+100*(e.clientX-x)/Math.max(1,picked.offsetWidth),-150,150),
            y:clamp(start.y+100*(e.clientY-y)/Math.max(1,picked.offsetHeight),-300,300)};
        paint(picked,drag.next);
    },true);
    window.addEventListener('pointerup',()=>{if(drag?.next)commit(drag.next);drag=null;},true);
    window.addEventListener('pointercancel',()=>{if(drag)paint(picked,drag.start);drag=null;},true);
    window.addEventListener('click',e=>{if(moving){e.preventDefault();e.stopImmediatePropagation();}},true);

    // A single plain-text field can be edited without interpreting HTML.
    window.addEventListener('dblclick',e=>{
        if(moving||e.target.isContentEditable)return;
        const fields={
            '.hero-kicker':'hero_kicker','#hero-heading span:first-child':'hero_title',
            '#hero-heading span:last-child':'hero_accent','#catalog-title span':'catalog_accent',
            '#merch-title span':'merch_accent','.contact-main em':'contact_accent',
            '.eyebrow':'detail_kicker','.information-note strong':'info_title',
            '.merch-detail-hero .merch-overline':'merch_kicker','.parts-section h2':'parts_title'
        };
        const node=e.target,block=node.closest('[data-preview-block]');
        let field;
        if(custom&&block){
            if(node.matches('h1,h2'))field='heading';
            else if(node.matches('p.tco-preserve')&&block.querySelectorAll('.tco-preserve').length===1&&!node.closest('.tco-faq'))field='body';
        }else field=fields[Object.keys(fields).find(key=>node.matches(key))];
        if(!field||node.childElementCount)return;
        e.preventDefault();
        const original=node.textContent;
        node.contentEditable='plaintext-only';
        node.focus();
        window.getSelection().selectAllChildren(node);
        const update=()=>send({type:'canvas:inline',index:custom?Number(block.dataset.previewBlock):null,field,text:node.innerText});
        const keys=event=>{
            if(event.key==='Escape'){node.textContent=original;update();node.blur();}
            if(event.key==='Enter'&&field!=='body'){event.preventDefault();node.blur();}
        };
        node.addEventListener('input',update);
        node.addEventListener('keydown',keys);
        node.addEventListener('blur',()=>{
            node.removeAttribute('contenteditable');
            node.removeEventListener('keydown',keys);
            node.removeEventListener('input',update);
        },{once:true});
    },true);

    // Patch only editable regions. Retain the catalog runtime, media cache and filters.
    function patch(html){
        clearHistory();
        const doc=new DOMParser().parseFromString(html,'text/html');
        const x=scrollX,y=scrollY;
        if(custom){
            const current=document.querySelector('.tco-page-main'),next=doc.querySelector('.tco-page-main');
            if(!next)return;
            current.replaceChildren(...next.childNodes);
            const nav=doc.querySelector('#main-nav'), mobile=doc.querySelector('#mobile-nav');
            if(nav && mobile){
                document.querySelector('#main-nav')?.dispatchEvent(new CustomEvent('preview:menu',{detail:nav}));
                document.querySelector('#mobile-nav')?.replaceChildren(...mobile.childNodes);
            }
        }else{
            const main=document.querySelector('main');
            document.body.dataset.positions=doc.body.dataset.positions||'{}';
            doc.querySelectorAll('main>section[id]').forEach((section,i)=>{
                const old=document.getElementById(section.id);
                if(!old)return;
                if(main.children[i]!==old)main.insertBefore(old,main.children[i]||null);
                for(const attr of [...old.attributes])if(!section.hasAttribute(attr.name)&&['data-catalog-mobile','data-catalog-tablet','data-card-style','style'].includes(attr.name))old.removeAttribute(attr.name);
                for(const attr of section.attributes)old.setAttribute(attr.name,attr.value);
                for(const sel of ['.hero-copy:has(#hero-heading)','.section-intro>div:first-child','.merch-intro>div:first-child','.contact-main','.eyebrow','.parts-section h2','.information-note','.merch-overline','.merch-products-heading>div:first-child','.merch-detail-note']){
                    const source=section.querySelector(sel),target=old.querySelector(sel);
                    if(source&&target)target.replaceWith(source.cloneNode(true));
                }
                const banner=section.querySelector('[data-layout-banner]');
                if(banner)old.querySelector('[data-layout-banner]').src=banner.src;
                const gridSelector='#model-grid,#merch-grid,#merch-product-grid,.parts-section';
                const grid=old.querySelector(gridSelector),newGrid=section.querySelector(gridSelector);
                if(grid&&newGrid){
                    grid.className=newGrid.className;
                    old.querySelector('.tco-custom-grid')?.remove();
                    const cards=section.querySelector('.tco-custom-grid');
                    if(cards)grid.insertAdjacentElement(cards.compareDocumentPosition(newGrid)&Node.DOCUMENT_POSITION_FOLLOWING?'beforebegin':'afterend',cards);
                }
            });
        }
        if(picked&&!picked.isConnected)select(null);
        refresh();
        window.scrollTo({top:y,left:x,behavior:'instant'});
    }
    channel.port1.onmessage=e=>{
        const {type,action}=e.data;
        if(type==='canvas:patch'){if(!drag&&!document.activeElement?.isContentEditable)patch(e.data.html);return;}
        if(type==='canvas:native'){
            const targets={
                hero_kicker:'.hero-kicker',hero_title:'#hero-heading span:first-child',hero_accent:'#hero-heading span:last-child',
                hero_body:'.hero-description',catalog_title:'#catalog-title',catalog_accent:'#catalog-title span',
                catalog_body:'.section-intro p',merch_title:'#merch-title',merch_accent:'#merch-title span',merch_body:'.merch-intro p',
                contact_title:'.contact-main h2',contact_title2:'.contact-main h2',contact_button:'.contact-button',
                contact_accent:'.contact-main em',contact_body:'.contact-main p',detail_kicker:'.eyebrow',parts_title:'.parts-section h2',
                info_title:'.information-note strong',info_body:'.information-note p',merch_kicker:'.merch-detail-hero .merch-overline',
                products_title:'.merch-products-heading h2',products_accent:'.merch-products-heading em',
                products_body:'.merch-products-heading p',products_note:'.merch-detail-note'
            };
            const {field,text}=e.data;
            if(!Object.hasOwn(targets,field))return;
            const node=document.querySelector(targets[field]);
            if(!node)return;
            if(node.matches('h2,a')){
                const target=[...node.childNodes].filter(n=>n.nodeType===3)[field==='contact_title2'?1:0];
                if(target)target.textContent=text+' ';
            }else node.textContent=text;
            return;
        }
        if(type==='canvas:text'){
            const {index,field,text}=e.data;
            const root=document.querySelectorAll('[data-preview-block]')[index];
            const target=root?.querySelector(field==='heading'?'h1,h2':'.tco-preserve');
            if(target&&target.matches('p,h1,h2'))target.textContent=text;
            return;
        }
        if(type!=='canvas:tool')return;
        if(action==='move'){
            moving=e.data.enabled;
            document.documentElement.classList.toggle('placing',moving);
            if(!moving)select(null);
            return;
        }
        if(action==='undo'||action==='redo'){
            const step=(action==='undo'?undo:redo).pop();
            if(!step?.node.isConnected)return clearHistory();
            select(step.node);
            commit(action==='undo'?step.before:step.after,false);
            (action==='undo'?redo:undo).push(step);
            historyState();
            return;
        }
        if(!picked?.isConnected)return;
        const value=read(picked);
        if(action==='front'||action==='back')value.z=clamp(value.z+(action==='front'?1:-1),0,99);
        if(action==='larger'||action==='smaller')value.scale=clamp(value.scale+(action==='larger'?5:-5),25,200);
        commit(action==='reset'?null:value);
    };
})();
