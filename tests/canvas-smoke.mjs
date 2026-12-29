// A local, isolated origin exercises the sandboxed MessageChannel in real Chrome.
import {createServer} from 'node:http';
import {readFileSync} from 'node:fs';
import {spawn} from 'node:child_process';
let finish;

const test = `<!doctype html><meta charset="utf-8"><body class="admin-page builder-mode">
<link rel="stylesheet" href="/admin-select.css">
<label>Kategori<select id="choices">${Array.from({length:15},(_,i)=>'<option>'+i+' pilihan</option>').join('')}</select></label>

<button data-canvas="move">Move</button><button data-canvas="front" disabled>Front</button>
<p id="pb-preview-status"></p>
<iframe width="600" height="350" sandbox="allow-scripts" id="pb-preview-frame"></iframe>
<script src="/admin-select.js"></script><script src="/admin-builder-shell.js"></script>
<script>
window.onerror=msg=>fetch('/progress?'+encodeURIComponent(msg));
const trigger=document.querySelector('.choice-trigger');
trigger.click();
const query=document.querySelector('.choice-query');
query.value='12';query.dispatchEvent(new Event('input'));
query.dispatchEvent(new KeyboardEvent('keydown',{key:'Enter',bubbles:true}));
if(document.querySelector('#choices').selectedIndex!==12)throw Error('select');
let loads=0;

const frame=document.querySelector('iframe');
function verify(){
    document.body.dataset.loads=loads;
    if(loads===1&&window.saved?.z===2&&window.saved.x>0)fetch('/passed');
    else fetch('/progress?'+encodeURIComponent(JSON.stringify([loads,window.saved])));
}
frame.onload=()=>{loads++;verify();};
document.addEventListener('canvas:save',e=>{
    window.saved=e.detail.value;
    document.body.dataset.last=JSON.stringify(e.detail);
    verify();
    if(window.saved.z===1)document.querySelector('[data-canvas=front]').click();
});
const html=name=>'<base href="'+location.origin+'/"><link rel="stylesheet" href="/public-page.css"><body class="tco-content-page"><main class="tco-page-main"><section class="tco-block" data-preview-block="0"><h2>'+name+'</h2><img class="tco-block-photo" width="6000" height="900" style="scale:2;translate:100% 0"></section></main>'+
    '<script src="/custom-builder-preview.js"><\\/script><script src="/canvas-layout.js"><\\/script><script src="/check.js"><\\/script>';
window.addEventListener('message',e=>{
    if(e.data==='loaded'){
        document.querySelector('[data-canvas=move]').click();
        TCOCanvas.render(html('Calya'));
    }
});
TCOCanvas.render(html('Agya'));
</script>`;
const probe=`
window.onload=()=>{
    const watch=new MutationObserver(()=>{
        const node=document.querySelector('h2');
        if(node?.textContent!=='Calya')return;
        watch.disconnect();
        if(document.documentElement.scrollWidth>innerWidth)throw Error('Transformed image widened the page');
        node.setPointerCapture=()=>{};
        for(const [type,x] of [['pointerdown',12],['pointermove',84],['pointerup',84]])
            node.dispatchEvent(new PointerEvent(type,{bubbles:true,isPrimary:true,clientX:x,clientY:15}));

    });
    watch.observe(document.querySelector('main'),{childList:true,subtree:true});
    parent.postMessage('loaded','*');
};`;
const server=createServer((req,res)=>{
    const file=req.url.slice(1);
    if(file==='passed'){res.end('ok');finish(true);return;}
    if(file.startsWith('progress?')){console.log('Canvas state:',decodeURIComponent(file.slice(9)));res.end();return;}
    if(!file)return res.setHeader('Content-Type','text/html').end(test);
    if(!['public-page.css','admin-select.css','admin-select.js','admin-builder-shell.js','custom-builder-preview.js','canvas-layout.js','check.js'].includes(file)){
        res.writeHead(404);return res.end();
    }
    const ext=file.endsWith('.css')?'css':'js';
    res.setHeader('Content-Type',ext==='css'?'text/css':'application/javascript');
    res.end(file==='check.js'?probe:readFileSync('public/assets/'+ext+'/'+file));
});
server.listen(0,'127.0.0.1',()=>{
    const chrome=spawn('google-chrome',['--headless','--disable-gpu','--disable-dev-shm-usage','--no-first-run','--user-data-dir='+process.env.RUNNER_TEMP+'/tco-test-'+process.pid,'http://127.0.0.1:'+server.address().port],{stdio:'ignore'});
    const timeout=setTimeout(()=>finish(false),20000);
    let done=false;
    finish=passed=>{
        if(done)return;
        done=true;
        clearTimeout(timeout);
        chrome.kill();
        server.close();
        server.closeAllConnections();
        if(!passed){console.error('FAIL: Chrome did not confirm the layout change');process.exitCode=1;}
        else console.log('PASS: searchable dropdown, single iframe load, drag and layer change');
    };
    chrome.on('exit',()=>finish(false));
});
