<?php

namespace App\Http\Controllers;

use App\Support\PublicCatalog;
use App\Support\BuiltinPages;
use Illuminate\Http\Request;

class PublicCatalogController
{
    public function home(PublicCatalog $catalog)
    {
        $pages=app(BuiltinPages::class);
        return $pages->render('home',$pages->get('home'));
    }

    public function detail(Request $request, PublicCatalog $catalog)
    {
        $vehicles = $catalog->vehicles();
        $slug = $request->query('unit');
        abort_if($slug !== null && (!is_string($slug) || !collect($vehicles)->contains('slug', $slug)), 404);
        $pages=app(BuiltinPages::class);
        return $pages->render('detail',$pages->get('detail'),false,$vehicles);
    }

    public function merchandise(PublicCatalog $catalog)
    {
        $pages=app(BuiltinPages::class);
        return $pages->render('merchandise-detail',$pages->get('merchandise-detail'));
    }

    public function unit(string $slug, PublicCatalog $catalog)
    {
        $unit = $catalog->unit($slug);
        abort_unless($unit, 404);
        $response = response()->json($unit)->header('Cache-Control', 'private, no-cache');
        $response->setEtag(hash('sha256', $response->getContent()));
        $response->isNotModified(request());
        return $response;
    }
}
