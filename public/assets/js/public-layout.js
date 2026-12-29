(() => {
    'use strict';
    if(![...document.querySelectorAll('[data-positions]')].some(node=>Object.keys(JSON.parse(node.dataset.positions||'{}')).length))return;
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
    let lastDevice=device();
    window.addEventListener('resize',()=>{const next=device();if(next!==lastDevice){lastDevice=next;queue();}},{passive:true});
    const observer=new MutationObserver(records=>{
        for(const record of records){
            const scope=scopeOf(record.target);
            if(scope && Object.keys(positions(scope)).length && [...record.addedNodes,...record.removedNodes].some(n=>n.nodeType===1 && (n.matches(selector)||n.querySelector(selector)))){queue();break;}
        }
    });
    for(const grid of document.querySelectorAll('#model-grid,#merch-grid,#merch-product-grid,#tab-content')) observer.observe(grid,{childList:true});
})();
