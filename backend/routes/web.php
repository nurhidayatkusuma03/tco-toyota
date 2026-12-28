<?php
use App\Http\Controllers\AdminAuthController;
use Illuminate\Support\Facades\Route;
Route::get('/', fn () => redirect()->route('admin.dashboard'));
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AdminAuthController::class,'show'])->name('login');
    Route::post('/admin/login', [AdminAuthController::class,'login'])->middleware('throttle:5,1')->name('login.submit');
});
Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('/', function () {
        abort_unless(in_array(auth()->user()->role, ['super_admin','admin'], true), 403);
        return view('admin.dashboard');
    })->name('admin.dashboard');
    Route::post('/logout', [AdminAuthController::class,'logout'])->name('logout');
});
