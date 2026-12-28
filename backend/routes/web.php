<?php
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\CmsController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
Route::get('/', fn () => redirect()->route('admin.dashboard'));
Route::get('/pages/{slug}',function(string $slug){
    $page=DB::table('pages')->where('slug',$slug)->where('published_at','<=',now())->first(); abort_unless($page,404);
    return view('public.page',compact('page'));
})->name('public.page');
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AdminAuthController::class,'show'])->name('login');
    Route::post('/admin/login', [AdminAuthController::class,'login'])->name('login.submit');
});
Route::middleware('auth')->prefix('admin')->group(function () {
    Route::post('/logout', [AdminAuthController::class,'logout'])->name('logout');
    Route::middleware(\App\Http\Middleware\EnsureAdmin::class)->group(function(){
        Route::get('/',fn()=>view('admin.dashboard'))->name('admin.dashboard');
        Route::get('/cms/{kind}',[CmsController::class,'index'])->whereIn('kind',['menus','pages'])->name('admin.cms.index');
        Route::get('/cms/{kind}/{id}/edit',[CmsController::class,'edit'])->whereIn('kind',['menus','pages'])->whereNumber('id')->name('admin.cms.edit');
        Route::post('/cms/{kind}',[CmsController::class,'save'])->whereIn('kind',['menus','pages'])->name('admin.cms.store');
        Route::put('/cms/{kind}/{id}',[CmsController::class,'save'])->whereIn('kind',['menus','pages'])->whereNumber('id')->name('admin.cms.update');
        Route::delete('/cms/{kind}/{id}',[CmsController::class,'destroy'])->whereIn('kind',['menus','pages'])->whereNumber('id')->name('admin.cms.destroy');
    });
});
