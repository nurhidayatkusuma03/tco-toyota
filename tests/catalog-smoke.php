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

function check(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException('FAIL: '.$message);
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
foreach (['/','/index.html','/detail.html?unit=agya','/merchandise-detail.html','/catalog/units/agya'] as $path)
    check($call($path)->getStatusCode()===200, 'public GET '.$path);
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
