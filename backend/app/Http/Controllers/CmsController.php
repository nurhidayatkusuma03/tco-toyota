<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class CmsController {
    public function index(string $kind) {
        return view('admin.cms', ['kind'=>$kind,'items'=>DB::table($kind)->orderBy($kind==='menus'?'sort_order':'id')->paginate(20),'pages'=>DB::table('pages')->orderBy('title')->get(),'parents'=>DB::table('menus')->whereNull('parent_id')->orderBy('label')->get(),'media'=>$kind==='pages'?DB::table('media')->orderBy('name')->get(['id','name','category']):collect(),'editing'=>null]);
    }
    public function edit(string $kind, int $id) {
        $item=DB::table($kind)->find($id); abort_unless($item,404);
        return view('admin.cms',['kind'=>$kind,'items'=>DB::table($kind)->orderBy($kind==='menus'?'sort_order':'id')->paginate(20),'pages'=>DB::table('pages')->orderBy('title')->get(),'parents'=>DB::table('menus')->whereNull('parent_id')->where('id','!=',$id)->orderBy('label')->get(),'media'=>$kind==='pages'?DB::table('media')->orderBy('name')->get(['id','name','category']):collect(),'editing'=>$item]);
    }
    public function save(Request $request,string $kind, ?int $id=null) {
        if($id!==null) abort_unless(DB::table($kind)->find($id),404);
        if($kind==='pages') {
            $data=$request->validate(['title'=>'required|string|max:255','slug'=>['required','max:255','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',Rule::unique('pages','slug')->ignore($id)],'body'=>'nullable|string|max:50000','media_id'=>'nullable|integer|exists:media,id','published'=>'nullable|boolean']);
            $data['media_id']=$data['media_id']??null;
            $data['sections']=json_encode([['type'=>'text','body'=>$data['body']??'']],JSON_THROW_ON_ERROR);
            $data['published_at']=$request->boolean('published')?now():null;
            unset($data['body'],$data['published']);
        } else {
            $data=$request->validate(['label'=>'required|string|max:255','page_id'=>'nullable|exists:pages,id','parent_id'=>'nullable|exists:menus,id','url'=>'nullable|string|max:2048','sort_order'=>'required|integer|min:0|max:100000','is_active'=>'nullable|boolean']);
            $page=$data['page_id']??null; $url=$data['url']??null; $parent=$data['parent_id']??null;
            if((bool)$page===(bool)$url) throw ValidationException::withMessages(['url'=>'Pilih satu halaman atau masukkan satu URL tujuan.']);
            if($url && !preg_match('~^(?:https://[^\\s]+|/(?![/\\\\])[^\\s\\\\]*|#[a-zA-Z0-9_-]+)$~D',$url)) throw ValidationException::withMessages(['url'=>'Gunakan HTTPS, path lokal /, atau anchor #.']);
            if($parent && ((int)$parent===$id || DB::table('menus')->where('id',$parent)->whereNotNull('parent_id')->exists() || ($id && DB::table('menus')->where('parent_id',$id)->exists()))) throw ValidationException::withMessages(['parent_id'=>'Submenu hanya mendukung satu tingkat dan tidak boleh melingkar.']);
            $data['page_id']=$page; $data['url']=$url; $data['parent_id']=$parent; $data['is_active']=$request->boolean('is_active');
        }
        $data['updated_at']=now();
        if($id===null) DB::table($kind)->insert($data+['created_at'=>now()]); else DB::table($kind)->where('id',$id)->update($data);
        return redirect()->route('admin.cms.index',$kind)->with('status','Data berhasil disimpan.');
    }
    public function destroy(string $kind,int $id) {
        abort_unless(DB::table($kind)->find($id),404);
        if($kind==='pages' && DB::table('menus')->where('page_id',$id)->exists()) return back()->withErrors(['delete'=>'Lepaskan halaman dari menu sebelum menghapus.']);
        if($kind==='menus' && DB::table('menus')->where('parent_id',$id)->exists()) return back()->withErrors(['delete'=>'Hapus atau pindahkan submenu terlebih dahulu.']);
        DB::table($kind)->where('id',$id)->delete();
        return redirect()->route('admin.cms.index',$kind)->with('status','Data berhasil dihapus.');
    }
}
