<?php
namespace App\Http\Controllers;

use App\Support\BuiltinPages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BuiltinPageController
{
    public function edit(string $key,BuiltinPages $pages) {
        return view('admin.pages.builtin',['key'=>$key,'definition'=>$pages->definition($key),'layout'=>$pages->get($key),
            'availablePages'=>$key==='home'?DB::table('pages')->orderBy('title')->get()->filter(fn($p)=>($p->placement??'standalone')==='standalone'):collect(),
            'publicUrl'=>$pages->publicUrl($key),'media'=>$key==='home'?DB::table('media')->orderBy('name')->get(['id','name']):collect()]);
    }
    public function update(Request $request,string $key,BuiltinPages $pages) {
        $pages->save($key,$pages->validate($key,$request->all()));
        return redirect()->route('admin.builtin.edit',$key)->with('status','Layout halaman berhasil disimpan.');
    }
    public function preview(Request $request,string $key,BuiltinPages $pages) {
        return $pages->render($key,$pages->validate($key,$request->all()),true);
    }
}
