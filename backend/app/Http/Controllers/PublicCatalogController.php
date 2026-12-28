<?php

namespace App\Http\Controllers;

use App\Support\PublicCatalog;
use Illuminate\Http\Request;

class PublicCatalogController
{
    public function home(PublicCatalog $catalog)
    {
        return response()->view('frontend.index', [
            'vehicles'=>$catalog->vehicles(), 'merchandise'=>$catalog->merchandise(),
            'menus'=>$catalog->menus(), 'section'=>'home',
        ])->header('Cache-Control', 'no-store');
    }

    public function detail(Request $request, PublicCatalog $catalog)
    {
        $vehicles = $catalog->vehicles();
        $slug = $request->query('unit');
        abort_if($slug !== null && (!is_string($slug) || !collect($vehicles)->contains('slug', $slug)), 404);
        return response()->view('frontend.detail', [
            'vehicles'=>$vehicles, 'menus'=>$catalog->menus(), 'section'=>'katalog',
        ])->header('Cache-Control', 'no-store');
    }

    public function merchandise(PublicCatalog $catalog)
    {
        return response()->view('frontend.merchandise-detail', [
            'merchandise'=>$catalog->merchandise(), 'menus'=>$catalog->menus(), 'section'=>'merchandise',
        ])->header('Cache-Control', 'no-store');
    }

    public function unit(string $slug, PublicCatalog $catalog)
    {
        $unit = $catalog->unit($slug);
        abort_unless($unit, 404);
        return response()->json($unit)->header('Cache-Control', 'no-store');
    }
}
