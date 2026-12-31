<?php
// Standalone integration test. Never uses the configured local MySQL database or real media.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Support\PublicCatalog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;

// The Laravel console exception renderer can return exit status zero in this script.
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, 'FAIL: '.$error.PHP_EOL);
    exit(1);
});

function check(bool $ok, string $message): void {
    if (!$ok) { fwrite(STDERR,'FAIL: '.$message.PHP_EOL); exit(1); }
    echo 'PASS: '.$message.PHP_EOL;
}

// Explicitly create a new in-memory connection; leave .env unchanged.
config([
    'database.default'=>'catalog_test',
    'database.connections.catalog_test'=>[
        'driver'=>'sqlite','database'=>':memory:','prefix'=>'','foreign_key_constraints'=>true,
    ],
    'app.key'=>'base64:'.base64_encode(random_bytes(32)),
    'session.driver'=>'array','cache.default'=>'array',
]);
DB::purge('catalog_test');
check(DB::connection()->getDriverName()==='sqlite' && DB::connection()->getDatabaseName()===':memory:', 'isolated database');
Storage::fake('local');
check(Artisan::call('migrate', ['--database'=>'catalog_test','--force'=>true])===0, 'migrations');
$missing = [];
$warn = function ($message) use (&$missing) { $missing[]=$message; };
$vehicles = app(\App\Support\VehicleCatalogImporter::class);
$accessories = app(\App\Support\AccessoryCatalogImporter::class);
$merchandise = app(\App\Support\MerchandiseCatalogImporter::class);
check($vehicles->import($warn)['created']===17, '17 vehicles imported');
check($accessories->import($warn)['created']===141, '141 accessories imported');
check($merchandise->import($warn)['created']===38, '38 products imported');
check($vehicles->import($warn)['created']===0 && $accessories->import($warn)['created']===0 && $merchandise->import($warn)['created']===0, 'imports are idempotent');
$catalog = app(PublicCatalog::class);
check(count($catalog->vehicles())===17 && count($catalog->merchandise())===9 && count($catalog->menus())===4, 'public collections and menus');
$agya = $catalog->unit('agya');
check($agya && count($agya['colors'])>1 && $agya['heroComposite'] && count($agya['parts'])>0, 'Agya detail with colors and parts');
$vehicle = DB::table('vehicles')->where('slug','agya')->first();
$part = DB::table('accessories')->where('vehicle_id',$vehicle->id)->where('part_key','gr-front-aeromudguard')->first();
$entry = DB::table('accessory_entries')->where('accessory_id',$part->id)->where('type','variant')->first();
$key = DB::table('vehicle_colors')->where('id',$entry->vehicle_color_id)->value('color_key');
DB::table('accessory_entries')->where('id',$entry->id)->update(['price'=>123456,'sku'=>'TEST-SKU']);
$partJson = collect($catalog->unit('agya')['parts'])->firstWhere('id',$part->part_key);
check($partJson['variants'][$key][0]['price']===123456 && $partJson['variants'][$key][0]['sku']==='TEST-SKU', 'edited variant is reflected in public JSON');
DB::table('accessories')->where('id',$part->id)->update(['is_active'=>false]);
check(!collect($catalog->unit('agya')['parts'])->contains('id',$part->part_key), 'inactive part hidden');
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$call = function ($path) use ($kernel) {
    $request = Request::create($path);
    $response = $kernel->handle($request);
    $kernel->terminate($request,$response);
    return $response;
};
if (getenv('GITHUB_ACTIONS')==='true' && PHP_OS_FAMILY==='Linux') {
    (static function ($call) {
        $chrome = trim((string)shell_exec('command -v google-chrome'));
        require __DIR__.'/navbar-smoke.php';
        require __DIR__.'/estimate-smoke.php';
        require __DIR__.'/merchandise-smoke.php';
    })($call);
}
foreach (['/','/index.html','/detail.html?unit=agya','/merchandise-detail.html','/catalog/units/agya'] as $path)
    check($call($path)->getStatusCode()===200, 'public GET '.$path);
$detailHtml=$call('/detail.html?unit=agya')->getContent();
check(str_contains($detailHtml,'rel="preload" as="image" fetchpriority="high"')
    && str_contains($detailHtml,'window.TCO_UNIT_DATA =') && str_contains($detailHtml,'w=1600&amp;v='), 'initial unit data and versioned hero preload');
DB::table('vehicles')->where('id',$vehicle->id)->update(['is_active'=>false]);
check($catalog->unit('agya')===null && count($catalog->vehicles())===16, 'inactive vehicle hidden');
check($call('/catalog/units/agya')->getStatusCode()===404, 'inactive vehicle endpoint returns 404');
check($call('/admin')->getStatusCode()===302, 'admin still requires login');
echo 'Import warnings (existing missing fixture images): '.count($missing).PHP_EOL;

// CMS menu workflow: real database mutations on the isolated test connection.
$cms = app(\App\Http\Controllers\CmsController::class);
$make = fn (array $data) => Request::create('/admin/cms/menus','POST',$data);
$saveMenu = fn (array $data, ?int $id=null) => $cms->save($make($data+['is_active'=>'1']),'menus',$id);
$saveMenu(['label'=>'Panduan','destination'=>'section:#home']);
$id = DB::table('menus')->where('label','Panduan')->value('id');
$item = DB::table('menus')->find($id);
check($item->url==='#home' && $item->page_id===null && (int)$item->sort_order===50, 'menu destination and automatic append');
$saveMenu(['label'=>'Panduan Baru','destination'=>'section:#katalog'],$id);
check((int)DB::table('menus')->where('id',$id)->value('sort_order')===50, 'editing preserves menu order');
$cms->moveMenu($make(['direction'=>'up']),$id);
check(collect($catalog->menus())->pluck('label')->all()===['Home','Aksesori Toyota','Merchandise','Panduan Baru','Hubungi Kami'], 'reordering reflected in public navigation');
$pageId=DB::table('pages')->insertGetId(['title'=>'Ban','slug'=>'ban','template'=>'content','created_at'=>now(),'updated_at'=>now()]);
$saveMenu(['label'=>'Ban','destination'=>'page:'.$pageId,'parent_id'=>$id]);
$child=DB::table('menus')->where('label','Ban')->first();
check((int)$child->parent_id===(int)$id && (int)$child->page_id===(int)$pageId && $child->url===null, 'submenu links to CMS page without manual URL');
check(collect($catalog->menus())->firstWhere('label','Panduan Baru')['children']===[], 'draft menu target hidden');
DB::table('pages')->where('id',$pageId)->update(['published_at'=>now()->subMinute()]);
check(count(collect($catalog->menus())->firstWhere('label','Panduan Baru')['children'])===1, 'published child menu visible');
$saveMenu(['label'=>'Tautan','destination'=>'custom','custom_url'=>'https://example.com','parent_id'=>$id]);
$custom=DB::table('menus')->where('label','Tautan')->first();
$cms->moveMenu($make(['direction'=>'up']),$custom->id);
check((int)DB::table('menus')->where('id',$custom->id)->value('sort_order')===10 && (int)DB::table('menus')->where('id',$id)->value('sort_order')===40, 'submenu ordering independent from root');
$cms->toggleMenu($make(['is_active'=>'0']),$id);
check(!collect($catalog->menus())->contains('label','Panduan Baru'), 'disabled parent hides descendants');
$cms->toggleMenu($make(['is_active'=>'1']),$id);
foreach ([
    ['label'=>'Invalid','destination'=>'custom','custom_url'=>'javascript:alert(1)'],
    ['label'=>'Invalid','destination'=>'section:#missing'],
    ['label'=>'Invalid','destination'=>'section:#home','parent_id'=>$child->id],
] as $invalid) {
    $rejected=false;
    try { $saveMenu($invalid); } catch (\Illuminate\Validation\ValidationException $e) { $rejected=true; }
    check($rejected,'invalid destination or hierarchy refused');
}
check($call('/admin/cms/menus')->getStatusCode()===302, 'menu manager requires authentication');
$user=\App\Models\User::create(['name'=>'Test Admin','email'=>'menu-test@example.test','password'=>'test12345','role'=>'admin']);
\Illuminate\Support\Facades\Auth::guard('web')->setUser($user);
foreach (['/admin/cms/menus','/admin/cms/menus/create','/admin/cms/menus/'.$id.'/edit','/admin/cms/pages'] as $path) {
    check($call($path)->getStatusCode()===200,'admin GET '.$path);
}

// Builder: preserve legacy pages, manage safe block data, render exact preview and public content.
$builder=app(\App\Support\PageBuilder::class);
$photo=DB::table('media')->first();
$legacy=DB::table('pages')->insertGetId(['title'=>'Legacy','slug'=>'legacy','template'=>'content','sections'=>json_encode([['type'=>'text','body'=>'Legacy body']]),'media_id'=>$photo->id,'published_at'=>now()->subMinute(),'created_at'=>now(),'updated_at'=>now()]);
$oldPage=DB::table('pages')->find($legacy);
check($builder->editorBlocks($oldPage)[0]['media_id']===$photo->id && $builder->editorBlocks($oldPage)[1]['body']==='Legacy body','legacy page conversion retains cover and body');
check($call('/pages/legacy')->getStatusCode()===200 && str_contains($call('/pages/legacy')->getContent(),'Legacy body'),'legacy page still renders');
$standalone=(array)$photo;
unset($standalone['id']);
$standalone['path']='media/test-builder-only.png';
$standalone['name']='Builder only';
$standaloneId=DB::table('media')->insertGetId($standalone);
$photo=DB::table('media')->find($standaloneId);

$blocks=[
    ['type'=>'hero','heading'=>'Ban Toyota','body'=>'Katalog informasi','format'=>['kind'=>'quote','align'=>'center','size'=>'18px','weight'=>'700','leading'=>'1.5'],'media_id'=>$photo->id],
    ['type'=>'text','heading'=>'Informasi','body'=>'<script>alert(1)</script>','background'=>'#f0f0f0'],
    ['type'=>'image','media_id'=>$photo->id],['type'=>'split','heading'=>'Detail','image_side'=>'right','media_id'=>$photo->id],
    ['type'=>'gallery','media_ids'=>[$photo->id],'columns'=>2],
    ['type'=>'catalog','source'=>'vehicles','columns'=>3],
    ['type'=>'catalog','source'=>'merchandise','columns'=>3],
    ['type'=>'table','rows'=>[['left'=>'Ukuran','right'=>'185/65 R15']]],
    ['type'=>'faq','rows'=>[['left'=>'Apa itu TCO?','right'=>'Pilihan personalisasi.']]],
    ['type'=>'divider'],
];
$payload=['title'=>'Builder Test','slug'=>'builder-test','blocks'=>json_encode($blocks),'published'=>'0'];
$cms->save($make($payload),'pages');
$built=DB::table('pages')->where('slug','builder-test')->first();
check($built->template==='builder' && count(json_decode($built->sections,true))===10 && DB::table('page_block_media')->where('page_id',$built->id)->count()===1,'builder stores ordered JSON and unique protected media reference');
check($call('/pages/builder-test')->getStatusCode()===404,'draft builder page hidden');
$preview=$cms->previewPage($make($payload),$builder)->getContent();
check(str_contains($preview,'Ban Toyota') && str_contains($preview,'185/65 R15') && str_contains($preview,'Apa itu TCO?'),'preview renders hero, table and FAQ');
check(str_contains($preview,'<blockquote') && str_contains($preview,'text-align:center;font-size:18px;line-height:1.5;font-weight:700'),'formatted hero preview');
check(!str_contains($preview,'<script>alert(1)</script>') && str_contains($preview,'&lt;script&gt;'),'builder treats content as text, not executable HTML');
check(str_contains($preview,'merchandise-detail.html?category=') && str_contains($preview,'detail.html?unit='),'preview includes live catalog links');
$payload['published']='1';$cms->save($make($payload),'pages',$built->id);
check(str_contains($call('/pages/builder-test')->getContent(),'text-align:center;font-size:18px;line-height:1.5;font-weight:700'),'published typography survives reload');
check($call('/pages/builder-test')->getStatusCode()===200,'published builder page accessible');
$refused=false;
try { app(\App\Http\Controllers\MediaController::class)->destroy($photo->id); } catch (\Illuminate\Validation\ValidationException $e) { $refused=true; }
check($refused,'media still in use cannot be deleted');
foreach ([
    [['type'=>'unknown']],
    [['type'=>'text','positions'=>['desktop:block-p-0'=>['x'=>1000,'y'=>0,'z'=>1,'scale'=>100]]]],
    [['type'=>'text','format'=>['size'=>'url(invalid)']]],
    [['type'=>'text','format'=>['kind'=>'script']]],
    [['type'=>'catalog','source'=>'ban']],
    [['type'=>'image','media_id'=>9999999]],
    [['type'=>'text','background'=>'red;display:none']],
] as $bad) {
    $refused=false;
    try { $builder->validateBlocks(json_encode($bad)); } catch (\Illuminate\Validation\ValidationException $e) { $refused=true; }
    check($refused,'invalid block data rejected');
}
$payload['blocks']=json_encode([['type'=>'text','body'=>'Replaced']]);$cms->save($make($payload),'pages',$built->id);
check(DB::table('page_block_media')->where('page_id',$built->id)->count()===0,'removing block releases media reference');
foreach (['/admin/cms/pages/create','/admin/cms/pages/'.$built->id.'/edit','/admin/cms/pages/media-options'] as $path) {
    check($call($path)->getStatusCode()===200,'builder GET '.$path);
}

// Existing website layouts remain public, editable, and independent from custom-page rows.
$native=app(\App\Support\BuiltinPages::class);
$nativeController=app(\App\Http\Controllers\BuiltinPageController::class);
$listing=$call('/admin/cms/pages')->getContent();
foreach (['Home','Aksesori Toyota','Detail Aksesori Toyota','Merchandise','Detail Merchandise','Hubungi Kami'] as $name)
    check(str_contains($listing,$name),'built-in page listed: '.$name);
foreach (array_keys(\App\Support\BuiltinPages::PAGES) as $key)
    check($call('/admin/cms/builtin/'.$key.'/edit')->getStatusCode()===200,'built-in editor '.$key);
$original=$call('/')->getContent();
check(str_contains($original,'MORE STYLE') && strpos($original,'id="katalog"')<strpos($original,'id="merchandise"'),'default home layout preserved');
// Exercise both ordering directions without disturbing the remaining catalog fixtures.
DB::beginTransaction();
try {
    foreach (['home','menus','pages'] as $tab) {
        $html=$call('/admin/cms/'.$tab)->getContent();
        check(substr_count($html,'id="ws-create"')===1 && str_contains($html,'data-new-page'),'shared page dialog on '.$tab);
    }
    $start=$call('/admin/cms/pages/create?placement=home&title=Panduan%20Ban&show_menu=1')->getContent();
    check(str_contains($start,'value="panduan-ban"') && preg_match('/value="home"\s+selected/', $start)
        && preg_match('/name="show_menu" value="1"\s+checked/', $start),'wizard preselects Home and navbar in builder');
    $payloadHome=['title'=>'Panduan Ban','slug'=>'panduan-ban','placement'=>'home','show_menu'=>'1',
        'published'=>'1','blocks'=>json_encode([['type'=>'text','body'=>'Konten uji ban','transparent'=>true,'background'=>'#123456']])];
    $publishedHome=$cms->save($make($payloadHome),'pages');
    check($publishedHome->getTargetUrl()===route('admin.cms.home'),'Home publication returns to ordering');
    $pid=DB::table('pages')->where('slug','panduan-ban')->value('id');
    $sid='page-'.$pid;
    $mid=DB::table('menus')->where('page_id',$pid)->value('id');
    $target=DB::table('menus')->where('url','#katalog')->value('id');
    $cms->moveMenu($make(['target'=>$target]),$mid);
    $front=$call('/')->getContent();
    check(str_contains($front,'Konten uji ban') && str_contains($front,'data-jump="'.$sid.'"')
        && strpos($front,'id="'.$sid.'"')<strpos($front,'id="katalog"'),'menu drag reorders published Home content and progress');
    check($call('/pages/panduan-ban')->getStatusCode()===302 && collect($catalog->menus())->firstWhere('label','Panduan Ban')['section']===$sid,'Home menu uses an anchor');
    check(str_contains($call('/admin/cms/builtin/home/edit')->getContent(),'native-'.$sid),'embedded page in Home editor');
    $cms->save($make(array_replace($payloadHome,['placement'=>'both'])),'pages',$pid);
    check($call('/pages/panduan-ban')->getStatusCode()===200 && DB::table('menus')->where('page_id',$pid)->count()===1,'dual placement reuses one menu');
    $active='class="nav-link active" data-section="'.$sid.'"';
    $previewBan=$cms->previewPage($make($payloadHome+['page_id'=>$pid]),$builder)->getContent();
    $publicBan=$call('/pages/panduan-ban')->getContent();
    check(str_contains($previewBan,$active) && str_contains($publicBan,$active),'active menu in editor and dual-placement page');
    foreach ([$previewBan,$front,$publicBan] as $output)
        check(str_contains($output,'--block-bg:transparent;'),'transparent background in preview, Home and published page');
    check(json_decode(DB::table('pages')->where('id',$pid)->value('sections'),true)[0]['background']==='#123456','background swatch retained');
    $newPreview=$cms->previewPage($make($payloadHome),$builder)->getContent();
    check(str_contains($newPreview,'class="nav-link active" data-section="page-preview"'),'unsaved page with navbar enabled');
    $layoutTest=$native->defaults('home');
    $layoutTest['order']=['home','merchandise',$sid,'katalog','contact'];
    $cms->saveHome($make(['order'=>$layoutTest['order'],'visible'=>array_slice($layoutTest['order'],1)]));
    check(collect($catalog->menus())->pluck('section')->unique()->values()->all()===['home','merchandise',$sid,'katalog','contact'],'builder reorders navbar');
    $layoutTest['hidden']=[$sid,'katalog'];
    $native->save('home',$layoutTest);
    $front=$call('/')->getContent();
    check(!str_contains($front,'Konten uji ban') && !str_contains($front,'id="katalog"') && $call('/pages/panduan-ban')->getStatusCode()===200,'hiding sections preserves standalone content');
    $cms->save($make(array_replace($payloadHome,['placement'=>'standalone'])),'pages',$pid);
    check(str_contains($call('/pages/panduan-ban')->getContent(),$active),'active navbar on standalone page');
    $cms->save($make(array_replace($payloadHome,['published'=>'0'])),'pages',$pid);
    check(!in_array($sid,$native->get('home')['order']) && !collect($catalog->menus())->contains('label','Panduan Ban'),'draft removed from outline and navbar');
    foreach (['custom','vehicles','merchandise'] as $preset) {
        $newPage=$call('/admin/cms/pages/create?title=Ban%20Luar&preset='.$preset)->getContent();
        preg_match('/id="builder-data" value="([^"]*)"/',$newPage,$matches);
        $seed=json_decode(html_entity_decode($matches[1]??'',ENT_QUOTES),true);
        check(($seed[0]['type']??null)==='collection' && ($seed[0]['source']??null)===$preset,'collection template '.$preset);
        $output=$cms->previewPage($make(['title'=>'Ban Luar','blocks'=>json_encode($seed)]),$builder)->getContent();
        check(str_contains($output,'data-collection>') && !str_contains($output,'class="tco-page-title"')
            && ($preset==='custom' || str_contains($output,'data-collection-item')),'collection preview '.$preset);
    }
    $collection=$builder->collection();
    $collection['cards']['items']=[
        ['title'=>'Touring 185','category'=>'MPV','media_id'=>$photo->id],
        ['title'=>'Terrain 215','category'=>'SUV'],
        ['title'=>'City 195','category'=>'MPV'],
    ];
    $previewBlocks=fn($items)=>$cms->previewPage($make(['title'=>'Koleksi Baru','blocks'=>json_encode($items)]),$builder)->getContent();
    $blank=$previewBlocks([]);
    check(str_contains($blank,'<h1 class="collection-title">Koleksi <span>Baru</span></h1>')
        && !str_contains($blank,'collection-tools-row') && !str_contains($blank,'Belum ada konten'),'blank page uses collection title only');
    $cards=['type'=>'cards','cards'=>$collection['cards']];
    $plain=$previewBlocks([$cards,['type'=>'catalog','source'=>'vehicles']]);
    check(substr_count($plain,'class="tco-block ')===2,'automatic heading stays outside preview block indexes');
    check(!str_contains($plain,'collection-tools-row') && str_contains($plain,'Touring 185'),'item lists default to no filters');
    $optional=[$cards+['show_categories'=>true],$cards+['show_search'=>true],
        ['type'=>'catalog','source'=>'vehicles','show_search'=>true,'show_categories'=>true],
        $collection+['show_search'=>false,'show_categories'=>false]];
    $filtered=$previewBlocks($optional);
    check(substr_count($filtered,'class="collection-tabs"')===2 && substr_count($filtered,'class="collection-search"')===2,
        'independent collection controls');
    $cms->save($make(['title'=>'Ban Luar','slug'=>'ban-luar-test','placement'=>'both',
        'published'=>'1','blocks'=>json_encode([$collection])]),'pages');
    foreach (['/','/pages/ban-luar-test'] as $route) {
        $output=$call($route)->getContent();
        check(substr_count($output,'data-filter="MPV"')===1 && str_contains($output,'data-filter="SUV"')
            && str_contains($output,'Touring 185') && str_contains($output,'assets/js/collection.js'),'collection filters on '.$route);
    }
    if (getenv('GITHUB_ACTIONS')==='true' && PHP_OS_FAMILY==='Linux') {
        $output=$previewBlocks(array_merge([$collection],$optional));
        $browser=trim((string)shell_exec('command -v google-chrome'));
        $probe=<<<'JS'
<script>
window.addEventListener('load',()=>{
    const root=document.querySelector('[data-collection]');
    const search=root.querySelector('input[type=search]');
    const count=()=>root.querySelector('[data-count]').textContent;
    root.querySelector('[data-filter="MPV"]').click();
    if(count()!=='2') throw Error('category');
    search.value='city';search.dispatchEvent(new Event('input'));
    if(count()!=='1'||root.querySelector('[data-collection-item]:not([hidden]) h3').textContent!=='City 195')throw Error('search');
    root.querySelector('[data-filter="SUV"]').click();
    if(count()!=='0'||root.querySelector('[data-empty]').hidden)throw Error('empty');
    search.value='';search.dispatchEvent(new Event('input'));
    root.querySelector('[data-filter=""]').click();
    const [,tabsOnly,searchOnly,both,neither]=document.querySelectorAll('[data-collection]');
    tabsOnly.querySelector('[data-filter="SUV"]').click();
    const input=searchOnly.querySelector('input');
    input.value='city';input.dispatchEvent(new Event('input'));
    const visible=list=>Array.from(list.querySelectorAll('[data-collection-item]:not([hidden]) h3'),el=>el.textContent).join();
    if(visible(tabsOnly)!=='Terrain 215'||visible(searchOnly)!=='City 195'||!both.querySelector('input')||
       !both.querySelector('[data-filter]')||neither.querySelector('.collection-tools-row'))throw Error('independent filters');
    if(count()==='3')document.body.dataset.collectionCheck='passed';
});
</script>
JS;
        $fixture=tempnam(sys_get_temp_dir(),'collection-');
        rename($fixture,$fixture.'.html');
        $fixture.='.html';
        try {
            $markup=preg_replace('~(src|href)="https?://[^"]*/assets/~','$1="file://'.public_path('assets').'/',$output);
            $markup=preg_replace('~<link[^>]*fonts\.google[^>]*>~','',$markup);
            file_put_contents($fixture,str_replace('</head>',$probe.'</head>',$markup));
            $dom=shell_exec(escapeshellarg($browser).' --headless --disable-gpu --window-size=390,850 --virtual-time-budget=1500 --dump-dom '.escapeshellarg('file://'.$fixture));
            check(str_contains((string)$dom,'data-collection-check="passed"'),'collection search and category interaction');
        } finally { unlink($fixture); }
    }
} finally {
    DB::rollBack();
}
$home=$native->defaults('home');
$home['fields']['hero_title']='Layout Test <script>alert(9)</script>';
$home['positions']=json_encode(['desktop:katalog-record-1'=>['x'=>10,'y'=>20,'scale'=>100,'z'=>2]]);
$home['formats']['catalog_body']=['align'=>'right','kind'=>'ordered'];
$home['order']=['home','merchandise','katalog','contact'];
$home['columns']['katalog']='2';
$home['hero_media_id']=$photo->id;
$preview=$nativeController->preview($make($home),'home',$native)->getContent();
check(str_contains($preview,'Layout Test &lt;script&gt;') && !str_contains($preview,'<script>alert(9)</script>') && str_contains($preview,'native-cols-2'),'built-in preview escapes content and applies columns');
check(!str_contains($call('/')->getContent(),'Layout Test'),'preview does not publish');
$nativeController->update($make($home),'home',$native);
$html=$call('/index.html')->getContent();
check(str_contains($html,'desktop:katalog-record-1') && $native->get('home')['positions']['desktop:katalog-record-1']['z']===2,'built-in positions survive reload');
check(str_contains($html,'<ol ') && str_contains($html,'text-align:right') && $native->get('home')['formats']['catalog_body']['kind']==='ordered','built-in text formatting survives reload');
check(str_contains($html,'Layout Test') && strpos($html,'id="merchandise"')<strpos($html,'id="katalog"') && str_contains($html,'id="model-grid"'),'saved native layout changes live homepage without removing catalog');
$rejected=false;
try { $native->validate('home',array_replace($home,['order'=>['home','contact','contact','katalog']])); } catch (\Illuminate\Validation\ValidationException $e) { $rejected=true; }
check($rejected,'mandatory built-in sections cannot be removed or duplicated');
$rejected=false;
try { app(\App\Http\Controllers\MediaController::class)->destroy($photo->id); } catch (\Illuminate\Validation\ValidationException $e) { $rejected=true; }
check($rejected,'built-in banner media protected');
foreach (['detail'=>'detail_kicker','merchandise-detail'=>'merch_kicker'] as $key=>$field) {
    $data=$native->defaults($key); $data['fields'][$field]='Custom detail header';
    $nativeController->update($make($data),$key,$native);
    check(str_contains($call($native->definition($key)['path'])->getContent(),'Custom detail header'),'existing dynamic template editable '.$key);
}
check(count($catalog->vehicles())===16 && count($catalog->merchandise())===9,'native editor preserves product database');

// Built-in workspace: persisted banner positioning uses bounded numbers only.
$home['position']=['x'=>-7,'y'=>9,'scale'=>115];
$nativeController->update($make($home),'home',$native);
$layout=$native->get('home');
check($layout['position']===['x'=>-7,'y'=>9,'scale'=>115],'banner position persists in existing layout JSON');
$positioned=$call('/')->getContent();
check(str_contains($positioned,'translate: -7% 9%; scale: 1.15;') && !str_contains($positioned,'builtin-preview.js'),'public banner placement is rendered without admin drag script');
$nativePreview=$nativeController->preview($make($home),'home',$native)->getContent();
check(str_contains($nativePreview,'builtin-preview.js'),'admin preview receives drag bridge');
$rejected=false;
try { $native->validate('home',array_replace($home,['position'=>['x'=>100,'y'=>0,'scale'=>100]])); } catch (\Illuminate\Validation\ValidationException $e) { $rejected=true; }
check($rejected,'out-of-range banner position rejected');
$editor=$call('/admin/cms/builtin/home/edit')->getContent();
check(str_contains($editor,'data-grip') && str_contains($editor,'name="position[x]"') && str_contains($editor,'form="builtin-editor"'),'compact native editor exposes drag handle, slider and toolbar save');

// Shared media picker: upload a real PNG, retain stable URLs and protect bulk deletes.
$mediaController=app(\App\Http\Controllers\MediaController::class);
$png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jNocAAAAASUVORK5CYII=');
$uploadRequest=Request::create('/admin/media','POST',['category'=>'banner'],[],['files'=>[
    \Illuminate\Http\UploadedFile::fake()->createWithContent('inline-a.png',$png),
    \Illuminate\Http\UploadedFile::fake()->createWithContent('inline-b.png',$png),
]],['HTTP_ACCEPT'=>'application/json']);
$uploaded=$mediaController->store($uploadRequest);
check($uploaded->getStatusCode()===201 && count($uploaded->getData(true)['media'])===2,'direct upload returns selectable media records');
[$a,$b]=$uploaded->getData(true)['media'];
check($a['category']==='banner' && str_contains($a['url'],'/media/'.$a['id']),'direct upload retains category and stable media URL');
$paths=DB::table('media')->whereIn('id',[$a['id'],$b['id']])->pluck('path','id');
$mediaUrl='/media/'.$a['id'].'?w=480';
$version=\App\Support\MediaVariants::version($paths[$a['id']]);
check($call($mediaUrl.'&v='.$version)->headers->getCacheControlDirective('immutable')
    && !$call($mediaUrl.'&v=outdated')->headers->getCacheControlDirective('immutable')
    && !$call($mediaUrl)->headers->getCacheControlDirective('immutable'), 'only matching image versions are immutable');
check(Storage::disk('local')->exists($paths[$a['id']]) && Storage::disk('local')->exists($paths[$b['id']]),'inline upload writes files to shared media storage');
$state=$native->get('home');$state['hero_media_id']=$a['id'];$native->save('home',$state);
$refused=false;
try { $mediaController->bulkDestroy($make(['ids'=>[$a['id'],$b['id']]])); } catch (\Illuminate\Validation\ValidationException $e) { $refused=true; }
check($refused && DB::table('media')->whereIn('id',[$a['id'],$b['id']])->count()===2 && Storage::disk('local')->exists($paths[$b['id']]),'bulk deletion refuses entire selection when one image is in use');
$mediaController->bulkDestroy($make(['ids'=>[$b['id']]]));
check(!DB::table('media')->where('id',$b['id'])->exists() && !Storage::disk('local')->exists($paths[$b['id']]),'unused media deleted from database and storage');
$gallery=$call('/admin/media')->getContent();
check(str_contains($gallery,'inline-a') && str_contains($gallery,'Digunakan') && str_contains($gallery,'media-upload-dialog'),'library lists usage and upload dialog');
// Shared numbered pagination: active, disabled endpoints, preserved filter URLs.
check(str_contains($gallery,'class="admin-pagination"') && str_contains($gallery,'aria-current="page" aria-label="Halaman 1"') && str_contains($gallery,'aria-label="Halaman sebelumnya" aria-disabled="true"') && str_contains($gallery,'rel="next"'), 'media pagination renders numbered boxes and disabled previous chevron');
$largestCategory=DB::table('media')->select('category',DB::raw('COUNT(*) as total'))->groupBy('category')->orderByDesc('total')->first();
$lastPage=(int)ceil($largestCategory->total/24);
check($lastPage>1,'media pagination has multiple filtered pages');
$filteredGallery=$call('/admin/media?category='.$largestCategory->category.'&page='.$lastPage)->getContent();
check(str_contains($filteredGallery,'aria-current="page" aria-label="Halaman '.$lastPage.'"') && str_contains($filteredGallery,'category='.$largestCategory->category.'&amp;page=') && str_contains($filteredGallery,'rel="prev"') && str_contains($filteredGallery,'aria-label="Halaman berikutnya" aria-disabled="true"'), 'filtered last media page keeps category and disables next chevron');
$accessoryList=$call('/admin/accessories')->getContent();
check(str_contains($accessoryList,'class="admin-pagination"'),'accessory list uses shared numbered pagination');
$largePaginator=new \Illuminate\Pagination\LengthAwarePaginator([], 1000, 20, 25, ['path'=>'/admin/media']);
$largePagination=view('admin.partials.pagination',['items'=>$largePaginator])->render();
check(substr_count($largePagination,'class="pagination-gap"')===2 && str_contains($largePagination,'aria-current="page" aria-label="Halaman 25"'),'large pagination keeps compact window with first and last page');
$nativeEditor=$call('/admin/cms/builtin/home/edit')->getContent();
check(str_contains($nativeEditor,'data-media-upload') && str_contains($nativeEditor,'data-media-pick'),'native builder has shared image picker');

// Card editor: keep database catalog intact, protect media and render the same in preview/public.
$cardFixture=(array)$photo;unset($cardFixture['id']);
$cardFixture['path']='media/test-custom-card.png';
$cardFixture['name']='Card media only';
$cardMediaId=DB::table('media')->insertGetId($cardFixture);
$cardConfig=['enabled'=>true,'radius'=>23,'gap'=>9,'ratio'=>'16:9','columns'=>2,'placement'=>'before','items'=>[
    ['title'=>'Card custom <script>','body'=>'Info katalog','media_id'=>$cardMediaId,'link'=>'/pages/ban','label'=>'Lihat','image_position'=>'left'],
    ['title'=>'Card kedua','link'=>'https://example.com'],
]];
$home['card_config']=['katalog'=>json_encode($cardConfig)];
$preview=$nativeController->preview($make($home),'home',$native)->getContent();
check(str_contains($preview,'--card-radius:23px') && str_contains($preview,'Card custom &lt;script&gt;') && strpos($preview,'Card custom &lt;script&gt;')<strpos($preview,'id="model-grid"'),'card preview applies design, escapes text and positions custom cards before catalog');
check(!str_contains($call('/')->getContent(),'Card custom &lt;script&gt;'),'card preview does not publish');
$nativeController->update($make($home),'home',$native);
$homeHtml=$call('/')->getContent();
check(str_contains($homeHtml,'data-card-style') && str_contains($homeHtml,'Card custom &lt;script&gt;') && str_contains($homeHtml,'id="model-grid"') && DB::table('builtin_card_media')->where('media_id',$cardMediaId)->count()===1,'card settings persist with catalog and protected media');
$refused=false;
try { $mediaController->destroy($cardMediaId); } catch (\Illuminate\Validation\ValidationException $e) { $refused=true; }
check($refused,'built-in custom card media cannot be deleted');
foreach (['detail'=>'parts','merchandise-detail'=>'products'] as $key=>$section) {
    $layout=$native->defaults($key);$layout['columns'][$section]='2';$layout['card_config']=[$section=>json_encode($cardConfig)];
    $nativeController->update($make($layout),$key,$native);
    check(str_contains($call($native->definition($key)['path'])->getContent(),'Card custom &lt;script&gt;'),'card editor renders on '.$key);
}
foreach (['javascript:alert(1)','//example.com','/\\example.com'] as $badLink) {
    $invalid=$cardConfig;$invalid['items'][0]['link']=$badLink;
    $refused=false;
    try { \App\Support\CardComponents::validate($invalid); } catch (\Illuminate\Validation\ValidationException $e) { $refused=true; }
    check($refused,'unsafe card link rejected');
}
$payload['blocks']=json_encode([['type'=>'cards','heading'=>'Card manual','cards'=>$cardConfig]]);
$cms->save($make($payload),'pages',$built->id);
check(str_contains($call('/pages/builder-test')->getContent(),'Card kedua') && DB::table('page_block_media')->where('page_id',$built->id)->where('media_id',$cardMediaId)->exists(),'new custom page renders card block and tracks media');
foreach (['home'=>'katalog','detail'=>'parts','merchandise-detail'=>'products'] as $key=>$section) {
    $layout=$native->get($key);$layout['card_config']=[$section=>json_encode(['items'=>[]])];
    $nativeController->update($make($layout),$key,$native);
}
$payload['blocks']=json_encode([['type'=>'text','body'=>'Replaced']]);$cms->save($make($payload),'pages',$built->id);
check(!DB::table('builtin_card_media')->where('media_id',$cardMediaId)->exists()&&!DB::table('page_block_media')->where('media_id',$cardMediaId)->exists(),'removing cards releases media references');
check(str_contains($call('/admin/cms/builtin/home/edit')->getContent(),'data-builtin-card-editor') && str_contains($call('/admin/cms/pages/create')->getContent(),'Card custom'),'both editors expose custom card controls');

// Visual editor uses an isolated full-width workspace; preview bridge never ships to public pages.
foreach (['/admin/cms/builtin/home/edit','/admin/cms/pages/create','/admin/cms/pages/'.$built->id.'/edit'] as $path) {
    $editorHtml=$call($path)->getContent();
    check(str_contains($editorHtml,'class="admin-page builder-mode"') &&
        strpos($editorHtml,'data-builder-pane="outline"')<strpos($editorHtml,'data-builder-pane="canvas"') &&
        strpos($editorHtml,'data-builder-pane="canvas"')<strpos($editorHtml,'data-builder-pane="properties"') &&
        str_contains($editorHtml,'id="pb-tablet"') && str_contains($editorHtml,'admin-builder-shell.js'),
        'three-panel builder plus tablet viewport '.$path);
}
$editorHtml=$call('/admin/cms/pages/create')->getContent();
check(str_contains($editorHtml,'data-add-block="cards"') && str_contains($editorHtml,'id="builder-properties"') &&
    str_contains($editorHtml,'form="page-editor" name="published"'),'custom builder has palette, inspector and toolbar publish');
$customPreview=$cms->previewPage($make($payload),$builder)->getContent();
check(str_contains($customPreview,'data-preview-block="0"') && str_contains($customPreview,'custom-builder-preview.js'),'custom canvas preview has selection markers and bridge');
$customPublic=$call('/pages/builder-test')->getContent();
check(!str_contains($customPublic,'data-preview-block') && !str_contains($customPublic,'custom-builder-preview.js'),'public page does not expose visual editor bridge');

// Existing and custom card designs are independent, and responsive columns persist.
$separate=$cardConfig;
$separate['radius']=7;
$separate['tablet']='2';
$separate['mobile']='1';
$separate['catalog']=['enabled'=>true,'radius'=>31,'tablet'=>'3','mobile'=>'2'];
$home['columns']['katalog']='1';
$home['card_config']=['katalog'=>json_encode($separate)];
$responsivePreview=$nativeController->preview($make($home),'home',$native)->getContent();
check(str_contains($responsivePreview,'native-cols-1') &&
    str_contains($responsivePreview,'data-catalog-tablet="3" data-catalog-mobile="2"') &&
    str_contains($responsivePreview,'data-custom-tablet="2" data-custom-mobile="1"') &&
    str_contains($responsivePreview,'--card-radius:31px') && str_contains($responsivePreview,'--card-radius:7px') &&
    str_contains($responsivePreview,'data-custom-card-index="0"'),'independent catalog and custom responsive designs in preview');
$nativeController->update($make($home),'home',$native);
$stored=$native->get('home');
check((string)$stored['columns']['katalog']==='1' && $stored['cards']['katalog']['catalog']['radius']===31 &&
    $stored['cards']['katalog']['radius']===7,'responsive design persists independently');
$published=$call('/')->getContent();
check(str_contains($published,'data-catalog-tablet="3"') && !str_contains($published,'data-custom-card-index'),'responsive design published without editor-only card marker');
check(\App\Support\CardComponents::catalog($cardConfig)['radius']===23,'legacy shared card settings preserved');
$invalid=$separate;$invalid['catalog']['mobile']='4';$refused=false;
try { \App\Support\CardComponents::validate($invalid); } catch (\Illuminate\Validation\ValidationException $e) { $refused=true; }
check($refused,'invalid mobile column count refused');
check(isset($catalog->vehicles()[0]['recordId'], $catalog->merchandise()[0]['recordId'], $catalog->merchandise()[0]['products'][0]['recordId']),'catalog records can be linked to their admin edit forms');
$editor=$call('/admin/cms/builtin/home/edit')->getContent();
check(str_contains($editor,'/admin/vehicles/__ID__/edit') && str_contains($editor,'/admin/merchandise/groups/__ID__/edit') && str_contains($editor,'data-card-device="1100"'),'catalog editor exposes item edit routes and desktop grid control');

// Compact vehicle manager: paginated list preserves filters and grants public preview only for active units.
$vehicleIndex=$call('/admin/vehicles');
$vehicleIndexHtml=$vehicleIndex->getContent();
check($vehicleIndex->getStatusCode()===200 && str_contains($vehicleIndexHtml,'vehicle-list-table') &&
    str_contains($vehicleIndexHtml,'Menampilkan 1–10 dari 17 unit') &&
    str_contains($vehicleIndexHtml,'aria-current="page" aria-label="Halaman 1"') &&
    str_contains($vehicleIndexHtml,'aria-label="Edit Agya"') &&
    str_contains($vehicleIndexHtml,'aria-label="Unit Agya nonaktif"') &&
    str_contains($vehicleIndexHtml,'aria-label="Lihat Calya di website (tab baru)"'),
    'vehicle listing has compact layout, page controls and status-aware actions');
$activeVehicles=$call('/admin/vehicles?status=active&page=2')->getContent();
check(str_contains($activeVehicles,'Menampilkan 11–16 dari 16 unit') &&
    str_contains($activeVehicles,'status=active&amp;page=1') &&
    str_contains($activeVehicles,'aria-current="page" aria-label="Halaman 2"') &&
    !str_contains($activeVehicles,'aria-label="Unit Agya nonaktif"'),
    'vehicle pagination preserves status filter');
$emptyVehicles=$call('/admin/vehicles?q=nonexistent-test-unit')->getContent();
check(str_contains($emptyVehicles,'Belum ada unit yang sesuai.') && str_contains($emptyVehicles,'Menampilkan 0–0 dari 0 unit') &&
    str_contains($emptyVehicles,'vehicle-filter-reset'),'vehicle empty result has reset filter');

// Unit detail editor: preserve all existing forms while moving them into focused panels.
$vehicleEdit=$call('/admin/vehicles/'.$vehicle->id.'/edit');
$vehicleEditHtml=$vehicleEdit->getContent();
check($vehicleEdit->getStatusCode()===200 && str_contains($vehicleEditHtml,'data-vehicle-tab="info"') &&
    str_contains($vehicleEditHtml,'data-vehicle-tab="photos"') && str_contains($vehicleEditHtml,'data-vehicle-tab="colors"') &&
    str_contains($vehicleEditHtml,'form="vehicle-edit-form"') && str_contains($vehicleEditHtml,'menu-back-chevron') &&
    str_contains($vehicleEditHtml,'admin-vehicle-editor.js'), 'unit detail has focused tabs, back chevron and external save action');
check(str_contains($vehicleEditHtml,'name="poster_media_id"') && str_contains($vehicleEditHtml,'name="hero_media_id"') &&
    str_contains($vehicleEditHtml,'name="hero_composite"') && str_contains($vehicleEditHtml,'name="visual_note"') &&
    str_contains($vehicleEditHtml,'name="grades"') && str_contains($vehicleEditHtml,'name="is_active"') &&
    str_contains($vehicleEditHtml,'data-media-pick') && str_contains($vehicleEditHtml,'data-media-upload'),
    'unit editor retains fields and shared media picker');
$colorCount=DB::table('vehicle_colors')->where('vehicle_id',$vehicle->id)->count();
check(substr_count($vehicleEditHtml,'class="vehicle-color-editor"')===$colorCount &&
    substr_count($vehicleEditHtml,'class="vehicle-color-form"')===$colorCount+1 &&
    str_contains($vehicleEditHtml,'name="is_default"') && str_contains($vehicleEditHtml,'name="two_tone"') &&
    str_contains($vehicleEditHtml,'id="vehicle-new-color"'),
    'existing colors have independent collapsible edit forms and add form');
$newUnit=$call('/admin/vehicles/create')->getContent();
foreach ([$newUnit,$vehicleEditHtml] as $initialUnit) {
    check(str_contains($initialUnit,'class="vehicle-editor studio-ready"') &&
        str_contains($initialUnit,'aria-label="Pratinjau kendaraan">') &&
        str_contains($initialUnit,'data-angle="hero_media_id"') &&
        strpos($initialUnit,'unit-studio.css')<strpos($initialUnit,'</head>'),
        'initial vehicle HTML includes the three-pane layout before deferred scripts');
}
check(str_contains($newUnit,'data-vehicle-tab="info"') && str_contains($newUnit,'data-vehicle-tab="photos"') &&
    !str_contains($newUnit,'data-vehicle-tab="colors"') && str_contains($newUnit,'Simpan unit terlebih dahulu'),
    'new unit has photo and info panels before color creation');

check(str_contains($vehicleEditHtml,'unit-studio.css') && str_contains($vehicleEditHtml,'studio-stage-tools') &&
    str_contains($vehicleEditHtml,'data-studio-colors') && str_contains($newUnit,'studio-inspector'),
    'vehicle studio includes preview and property controls on edit and create');

// Shared shell and visual editors, with actual authenticated pages.
foreach (['/admin','/admin/cms/menus','/admin/cms/pages','/admin/media','/admin/vehicles','/admin/accessories','/admin/merchandise','/admin/merchandise/groups','/admin/accessories/create','/admin/merchandise/create'] as $path) {
    $screen=$call($path);
    check($screen->getStatusCode()===200 && str_contains($screen->getContent(),'admin-studio.css') &&
        str_contains($screen->getContent(),'aria-current="page"'), 'admin workspace and active navigation '.$path);
}
foreach (['/admin/cms/builtin/home/edit','/admin/cms/builtin/detail/edit','/admin/cms/builtin/merchandise-detail/edit','/admin/cms/pages/create','/admin/cms/pages/'.$built->id.'/edit'] as $path) {
    $markup=$call($path)->getContent();
    check(str_contains($markup,'data-expand-canvas') && str_contains($markup,'sandbox="allow-scripts"') &&
        substr_count($markup,'page-builder.css')===1 && strpos($markup,'page-builder.css')<strpos($markup,'admin-studio.css'),
        'shared studio controls and isolated public preview '.$path);
}
check(str_contains($call('/admin/cms/pages/create')->getContent(),'data-component-search'),'custom editor has component search');
check(!str_contains($call('/')->getContent(),'admin-studio.css'),'public home excludes admin styles');

// GitHub's Ubuntu runner provides Chrome. Exercise the actual rendered builder UI
// with local assets, without submitting forms or connecting to the user's database.
if (getenv('GITHUB_ACTIONS')==='true' && PHP_OS_FAMILY==='Linux') {
    passthru('node tests/canvas-smoke.mjs',$canvasExit);
    check($canvasExit===0,'canvas interaction probe');
    $chrome=trim((string)shell_exec('command -v google-chrome'));
    check($chrome!=='','Chrome available for editor checks');
    foreach (['/admin/cms/menus','/admin/media','/admin/cms/pages/create','/admin/cms/pages/'.$built->id.'/edit','/admin/cms/builtin/home/edit','/admin/vehicles/'.$vehicle->id.'/edit','/admin/vehicles/create'] as $path) {
        $html=$call($path)->getContent();
        $html=preg_replace('~(src|href)="https?://[^"]*/assets/(css|js)/~', '$1="file://'.realpath(__DIR__.'/../public/assets').'/$2/', $html);
        $probe=<<<'JS'
<script>
window.addEventListener('error',event=>{document.body.dataset.probeError=event.message+' '+event.lineno;});
window.fetch=async()=>new Response('<p>Preview</p>',{status:200});
document.addEventListener('DOMContentLoaded',()=>{
    const dialog=document.querySelector('#admin-confirm');
    if (!dialog || !window.TCODialog) throw Error('Missing dialog controller');
    const upload=document.querySelector('#media-open-upload');
    if(upload) {
        upload.focus();
        upload.click();
        const modal=document.querySelector('#media-upload-dialog');
        if(!modal.open || !modal.offsetWidth)throw Error('Upload dialog hidden');
        modal.querySelector('[data-dialog-close]').click();
        if(modal.open || document.activeElement!==upload)throw Error('Upload focus');
        document.body.dataset.studioCheck='passed';
        return;
    }
    const remove=document.querySelector('.menu-delete-button');
    if(remove) {
        let submissions=0;
        window.addEventListener('submit',e=>{
            if(!e.defaultPrevented && e.submitter===remove)submissions++;
            e.preventDefault();
        });
        remove.focus();
        remove.click();
        if(!dialog.open || !dialog.offsetWidth || document.activeElement.textContent!=='Batal' ||
            document.querySelector('#confirm-name').textContent!==remove.form.dataset.subject)throw Error('Delete dialog');
        dialog.querySelector('[autofocus]').click();
        setTimeout(()=>{
            if(submissions || dialog.open || document.activeElement!==remove)throw Error('Delete cancel');
            remove.click();
            if(!dialog.open)throw Error('Delete reopen');
            dialog.querySelector('#confirm-action').click();
            setTimeout(()=>{
                if(submissions!==1 || dialog.open)throw Error('Delete authorization count='+submissions+' open='+dialog.open);
                document.body.dataset.studioCheck='passed';
            },150);
        },150);
        return;
    }
    const unit=document.querySelector('[data-vehicle-editor]');
    if(unit){
        if(!unit.matches('.studio-ready')||!unit.querySelector('.studio-stage').offsetWidth)throw Error('Unit initialization');
        unit.querySelector('[data-vehicle-tab="photos"]').click();
        if(!unit.querySelector('#vehicle-panel-photos').offsetWidth||unit.querySelector('#vehicle-panel-info').offsetWidth)throw Error('Photos');
        const colors=unit.querySelector('[data-vehicle-tab="colors"]');
        if(colors){
            colors.click();
            unit.querySelector('[data-studio-colors] button:last-child').click();
            if(!unit.querySelector('#vehicle-new-color input[name=name]').offsetWidth)throw Error('Color form');
        }
        unit.querySelector('[data-vehicle-tab="info"]').click();
        if(!unit.querySelector('#vehicle-panel-info').offsetWidth)throw Error('Info');
        const category=unit.querySelector('select[name=category]');
        if(category.offsetWidth||!category.nextElementSibling?.matches('.choice-trigger:enabled'))throw Error('Category dropdown');
        category.nextElementSibling.click();
        if(!document.querySelector('.choice-panel [role=option]'))throw Error('Category choices');
        document.body.dataset.studioCheck='passed';
        return;
    }
    const toggle=document.querySelector('[data-expand-canvas]');
    const frame=document.querySelector('#pb-preview-frame');
    const width=()=>frame.parentElement.clientWidth;
    const before=width();
    if(!before||!frame.style.width)throw Error('No canvas');
    toggle.click();
    if(width()<=before)throw Error('Expand');
    toggle.click();
    if(width()!==before)throw Error('Restore');
    const search=document.querySelector('[data-component-search]');
    if(search){
        document.querySelector('[data-add-block="text"]').click();
        document.querySelector('#builder-properties [data-format=align][value=right]').click();
        const transparent=document.querySelector('.pb-transparent input');
        const swatch=document.querySelector('#builder-properties [data-inline=background]');
        transparent.click();
        if (!swatch.disabled || !JSON.parse(document.querySelector('#builder-data').value).at(-1).transparent) throw Error('Transparent background');
        transparent.click();
        if (swatch.disabled || swatch.value!=='#ffffff') throw Error('Restore color');
        const kind=document.querySelector('#builder-properties [data-format=kind]');
        kind.value='bullets';kind.dispatchEvent(new Event('change'));
        const format=JSON.parse(document.querySelector('#builder-data').value).at(-1).format;
        if(format.align!=='right'||format.kind!=='bullets')throw Error('Text controls');
        search.value='custom';search.dispatchEvent(new Event('input'));
        const visible=[...document.querySelectorAll('[data-add-block]')].filter(b=>b.offsetWidth);
        if(visible.length!==1||visible[0].dataset.addBlock!=='cards')throw Error('Filter');
        visible[0].click();
        if(!document.querySelector('#builder-properties .card-editor-list'))throw Error('Insert');
        const countBefore=document.querySelectorAll('.pb-remove').length;
        document.querySelector('.pb-remove').click();
        if(!dialog.open)throw Error('Block dialog');
        dialog.querySelector('[data-dismiss]').click();
        if(dialog.open || document.querySelectorAll('.pb-remove').length!==countBefore)throw Error('Block cancel');
    }else{
        document.querySelector('[data-select="katalog"]').click();
        const desktop=document.querySelector('#native-columns-katalog');
        if(desktop.offsetWidth||!desktop.nextElementSibling?.offsetWidth)throw Error('Catalog trigger');
        const editor=desktop.closest('[data-builtin-card-editor]');
        const mobile=()=>editor.querySelector('select[data-card-device="390"]');
        const choose=mobile();
        if(choose.offsetWidth||!choose.nextElementSibling.matches('button.choice-trigger'))throw Error('Native mobile select visible');
        const saved=document.querySelector('input[name="card_config[katalog]"]');
        for(const count of ['1','2']){
            choose.nextElementSibling.click();
            const option=[...document.querySelectorAll('.choice-panel [role=option]')].find(el=>el.textContent===count+' kolom');
            if(!option)throw Error('Mobile menu missing');
            option.click();
            if(JSON.parse(saved.value).catalog.mobile!==count||document.querySelector('.choice-panel'))throw Error('Mobile column state');
        }
        const tab=name=>[...editor.querySelectorAll('.native-property-tabs button')].find(b=>b.textContent===name).click();
        tab('Custom');tab('Katalog');
        if(mobile().offsetWidth||mobile().nextElementSibling.textContent!=='2 kolom')throw Error('Mobile dropdown after remount');
    }
    document.body.dataset.studioCheck='passed';
});
</script>
JS;
        $file=tempnam(sys_get_temp_dir(),'studio-');
        rename($file,$file.'.html');$file.='.html';
        try {
            file_put_contents($file,str_replace('</head>',$probe.'</head>',$html));
            $dom=shell_exec(escapeshellarg($chrome).' --headless --disable-gpu --disable-dev-shm-usage --window-size=1366,850 --virtual-time-budget=1500 --dump-dom '.escapeshellarg('file://'.$file));
            if(preg_match('/data-probe-error="([^"]*)"/',(string)$dom,$failure)) echo 'Chrome error '.$failure[1].PHP_EOL;
            check(str_contains((string)$dom,'data-studio-check="passed"'),'Chrome builder interactions '.$path);
        } finally { unlink($file); }
    }
}
