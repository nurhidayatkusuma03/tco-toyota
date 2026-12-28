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
