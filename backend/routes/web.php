<?php
use Illuminate\Support\Facades\Route;
Route::get('/', fn () => response()->json(['application' => 'TCO Toyota', 'stage' => 'foundation']));
