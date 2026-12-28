<?php
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\CmsController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\AccessoryController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
Route::get('/', fn () => redirect()->route('admin.dashboard'));
Route::get('/media/{id}', [MediaController::class, 'show'])->whereNumber('id')->name('public.media');
Route::get('/pages/{slug}',function(string $slug){
    $page=DB::table('pages')->where('slug',$slug)->where('published_at','<=',now())->first(); abort_unless($page,404);
    $mediaAlt=$page->media_id ? DB::table('media')->where('id',$page->media_id)->value('alt_text') : null;
    return view('public.page',compact('page','mediaAlt'));
})->name('public.page');
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AdminAuthController::class,'show'])->name('login');
    Route::post('/admin/login', [AdminAuthController::class,'login'])->name('login.submit');
});
Route::middleware('auth')->prefix('admin')->group(function () {
    Route::post('/logout', [AdminAuthController::class,'logout'])->name('logout');
    Route::middleware(\App\Http\Middleware\EnsureAdmin::class)->group(function(){
        Route::get('/',fn()=>view('admin.dashboard'))->name('admin.dashboard');
        Route::get('/media', [MediaController::class, 'index'])->name('admin.media.index');
        Route::get('/media/{id}/edit', [MediaController::class, 'index'])->whereNumber('id')->name('admin.media.edit');
        Route::post('/media', [MediaController::class, 'store'])->name('admin.media.store');
        Route::put('/media/{id}', [MediaController::class, 'update'])->whereNumber('id')->name('admin.media.update');
        Route::delete('/media/{id}', [MediaController::class, 'destroy'])->whereNumber('id')->name('admin.media.destroy');
        Route::get('/vehicles', [VehicleController::class, 'index'])->name('admin.vehicles.index');
        Route::get('/vehicles/create', [VehicleController::class, 'edit'])->name('admin.vehicles.create');
        Route::get('/vehicles/{id}/edit', [VehicleController::class, 'edit'])->whereNumber('id')->name('admin.vehicles.edit');
        Route::post('/vehicles', [VehicleController::class, 'save'])->name('admin.vehicles.store');
        Route::put('/vehicles/{id}', [VehicleController::class, 'save'])->whereNumber('id')->name('admin.vehicles.update');
        Route::delete('/vehicles/{id}', [VehicleController::class, 'destroy'])->whereNumber('id')->name('admin.vehicles.destroy');
        Route::post('/vehicles/{vehicleId}/colors', [VehicleController::class, 'saveColor'])->whereNumber('vehicleId')->name('admin.vehicles.colors.store');
        Route::put('/vehicles/{vehicleId}/colors/{colorId}', [VehicleController::class, 'saveColor'])->whereNumber(['vehicleId','colorId'])->name('admin.vehicles.colors.update');
        Route::delete('/vehicles/{vehicleId}/colors/{colorId}', [VehicleController::class, 'destroyColor'])->whereNumber(['vehicleId','colorId'])->name('admin.vehicles.colors.destroy');
        Route::get('/accessories', [AccessoryController::class,'index'])->name('admin.accessories.index');
        Route::get('/accessories/create', [AccessoryController::class,'edit'])->name('admin.accessories.create');
        Route::get('/accessories/{id}/edit', [AccessoryController::class,'edit'])->whereNumber('id')->name('admin.accessories.edit');
        Route::post('/accessories', [AccessoryController::class,'save'])->name('admin.accessories.store');
        Route::put('/accessories/{id}', [AccessoryController::class,'save'])->whereNumber('id')->name('admin.accessories.update');
        Route::delete('/accessories/{id}', [AccessoryController::class,'destroy'])->whereNumber('id')->name('admin.accessories.destroy');
        Route::post('/accessories/{id}/entries', [AccessoryController::class,'saveEntry'])->whereNumber('id')->name('admin.accessories.entries.store');
        Route::put('/accessories/{id}/entries/{entryId}', [AccessoryController::class,'saveEntry'])->whereNumber(['id','entryId'])->name('admin.accessories.entries.update');
        Route::delete('/accessories/{id}/entries/{entryId}', [AccessoryController::class,'destroyEntry'])->whereNumber(['id','entryId'])->name('admin.accessories.entries.destroy');
        Route::post('/accessories/{id}/images', [AccessoryController::class,'saveImage'])->whereNumber('id')->name('admin.accessories.images.save');
        Route::get('/cms/{kind}',[CmsController::class,'index'])->whereIn('kind',['menus','pages'])->name('admin.cms.index');
        Route::get('/cms/{kind}/{id}/edit',[CmsController::class,'edit'])->whereIn('kind',['menus','pages'])->whereNumber('id')->name('admin.cms.edit');
        Route::post('/cms/{kind}',[CmsController::class,'save'])->whereIn('kind',['menus','pages'])->name('admin.cms.store');
        Route::put('/cms/{kind}/{id}',[CmsController::class,'save'])->whereIn('kind',['menus','pages'])->whereNumber('id')->name('admin.cms.update');
        Route::delete('/cms/{kind}/{id}',[CmsController::class,'destroy'])->whereIn('kind',['menus','pages'])->whereNumber('id')->name('admin.cms.destroy');
    });
});