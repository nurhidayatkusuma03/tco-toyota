<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class CmsController {
    private const SECTIONS = [
        '#home'=>'Home', '#katalog'=>'Aksesori Toyota',
        '#merchandise'=>'Merchandise', '#contact'=>'Hubungi Kami',
    ];

    private function menuForm($editing = null) {
        $parents = DB::table('menus')->whereNull('parent_id')->orderBy('sort_order')->orderBy('id');
        if ($editing) $parents->where('id','!=',$editing->id);
        return view('admin.menus.form', [
            'editing'=>$editing,'sections'=>self::SECTIONS,
            'pages'=>DB::table('pages')->orderBy('title')->get(),
            'parents'=>$parents->get(),
            'hasChildren'=>$editing && DB::table('menus')->where('parent_id',$editing->id)->exists(),
        ]);
    }

    public function createMenu() {
        return $this->menuForm();
    }

    private function menuList() {
        return view('admin.menus.index', [
            'menus'=>DB::table('menus')->orderBy('sort_order')->orderBy('id')->get()->groupBy(fn ($m) => $m->parent_id ?? 0),
            'pages'=>DB::table('pages')->get()->keyBy('id'),
            'sections'=>self::SECTIONS,
        ]);
    }

    public function moveMenu(Request $request, int $id) {
        $data=$request->validate(['direction'=>['required',Rule::in(['up','down'])]]);
        DB::transaction(function () use ($id,$data) {
            DB::table('menus')->orderBy('id')->lockForUpdate()->get();
            $item=DB::table('menus')->find($id); abort_unless($item,404);
            $siblings=DB::table('menus')->where('parent_id',$item->parent_id)->orderBy('sort_order')->orderBy('id')->lockForUpdate()->get()->all();
            $ids=array_column($siblings,'id');
            $position=array_search($item->id,$ids,true);
            if ($position===false) return;
            $other=$position+($data['direction']==='up'?-1:1);
            if (!isset($siblings[$other])) return;
            [$siblings[$position],$siblings[$other]]=[$siblings[$other],$siblings[$position]];
            foreach ($siblings as $index=>$sibling) {
                DB::table('menus')->where('id',$sibling->id)->update(['sort_order'=>($index+1)*10,'updated_at'=>now()]);
            }
        });
        return redirect()->route('admin.cms.index','menus')->with('status','Urutan menu diperbarui.');
    }

    public function toggleMenu(Request $request, int $id) {
        $request->validate(['is_active'=>'required|boolean']);
        abort_unless(DB::table('menus')->find($id),404);
        DB::table('menus')->where('id',$id)->update(['is_active'=>$request->boolean('is_active'),'updated_at'=>now()]);
        return redirect()->route('admin.cms.index','menus')->with('status','Status menu diperbarui.');
    }

    public function index(string $kind) {
        if ($kind==='menus') return $this->menuList();
        return view('admin.cms', ['kind'=>$kind,'items'=>DB::table('pages')->orderBy('id')->paginate(20),'media'=>DB::table('media')->orderBy('name')->get(['id','name','category']),'editing'=>null]);
    }
    public function edit(string $kind, int $id) {
        $item=DB::table($kind)->find($id); abort_unless($item,404);
        if ($kind==='menus') return $this->menuForm($item);
        return view('admin.cms',['kind'=>$kind,'items'=>DB::table('pages')->orderBy('id')->paginate(20),'media'=>DB::table('media')->orderBy('name')->get(['id','name','category']),'editing'=>$item]);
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
            $data=$request->validate([
                'label'=>'required|string|max:255',
                'destination'=>'required|string|max:300',
                'parent_id'=>'nullable|integer|exists:menus,id',
                'is_active'=>'required|boolean',
                'custom_url'=>'nullable|string|max:2048',
            ]);
            $destination=$data['destination'];
            $parent=isset($data['parent_id'])?(int)$data['parent_id']:null;
            $page=null; $url=null;
            if (str_starts_with($destination,'section:') && isset(self::SECTIONS[substr($destination,8)])) {
                $url=substr($destination,8);
            } elseif (preg_match('/^page:([1-9][0-9]*)$/D',$destination,$match) && DB::table('pages')->where('id',$match[1])->exists()) {
                $page=(int)$match[1];
            } elseif ($destination==='custom') {
                $url=$data['custom_url']??null;
                if (!$url || !preg_match('~^(?:https://[^\\s]+|/(?![/\\\\])[^\\s\\\\]*|#[a-zA-Z0-9_-]+)$~D',$url))
                    throw ValidationException::withMessages(['custom_url'=>'Masukkan URL HTTPS, path lokal /, atau anchor # yang valid.']);
            } else {
                throw ValidationException::withMessages(['destination'=>'Pilih tujuan menu yang tersedia.']);
            }

            return DB::transaction(function () use ($id,$parent,$page,$url,$data,$request) {
                // Keep ordering and hierarchy consistent even when several admins edit menus.
                DB::table('menus')->orderBy('id')->lockForUpdate()->get();
                $existing=$id!==null?DB::table('menus')->find($id):null;
                if ($id!==null) abort_unless($existing,404);
                if ($parent && ($parent===$id ||
                    !DB::table('menus')->where('id',$parent)->whereNull('parent_id')->exists() ||
                    ($id && DB::table('menus')->where('parent_id',$id)->exists()))) {
                    throw ValidationException::withMessages(['parent_id'=>'Menu dengan submenu harus tetap menjadi menu utama. Submenu hanya mendukung satu tingkat.']);
                }
                $order=$existing && ($existing->parent_id===null?null:(int)$existing->parent_id)===$parent
                    ? $existing->sort_order
                    : ((int)DB::table('menus')->where('parent_id',$parent)->max('sort_order'))+10;
                $values=['label'=>$data['label'],'page_id'=>$page,'url'=>$url,'parent_id'=>$parent,
                    'sort_order'=>$order,'is_active'=>$request->boolean('is_active'),'updated_at'=>now()];
                if ($existing) DB::table('menus')->where('id',$id)->update($values);
                else DB::table('menus')->insert($values+['created_at'=>now()]);
                return redirect()->route('admin.cms.index','menus')->with('status','Menu berhasil disimpan.');
            });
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
