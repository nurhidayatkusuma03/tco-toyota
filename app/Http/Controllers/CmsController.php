<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Support\PageBuilder;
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
        $data=$request->validate(['direction'=>['required_without:target',Rule::in(['up','down'])], 'target'=>'sometimes|integer|min:1']);
        DB::transaction(function () use ($id,$data) {
            DB::table('menus')->orderBy('id')->lockForUpdate()->get();
            $item=DB::table('menus')->find($id); abort_unless($item,404);
            $siblings=DB::table('menus')->where('parent_id',$item->parent_id)->orderBy('sort_order')->orderBy('id')->lockForUpdate()->get()->all();
            $ids=array_column($siblings,'id');
            $position=array_search($item->id,$ids,true);
            if ($position===false) return;
            $other=isset($data['target']) ? array_search((int)$data['target'],$ids,true)
                : $position+($data['direction']==='up'?-1:1);
            if ($other===false || !isset($siblings[$other]) || $other===$position) return;
            // The first Home shortcut is pinned, just like the banner in the builder.
            $pinned=$item->parent_id===null && ($siblings[0]->url??null)==='#home';
            if ($pinned && ($position===0 || $other===0)) return;
            array_splice($siblings,$position,1);
            array_splice($siblings,$other,0,[$item]);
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

    private function pageForm(?object $page=null) {
        $builder=app(PageBuilder::class);
        $blocks=$builder->editorBlocks($page);
        $preset=request()->query('preset');
        if (!$page && in_array($preset,['custom','vehicles','merchandise'],true)) {
            $blocks=[PageBuilder::collection($preset)];
        }
        return view('admin.pages.form',[
            'menuLink'=>$page ? DB::table('menus')->where('page_id',$page->id)->orderByRaw('parent_id IS NOT NULL')->orderBy('id')->first() : null,
            'editing'=>$page,'blocks'=>$blocks,
            'types'=>PageBuilder::TYPES,
            'media'=>$this->builderMedia(),
        ]);
    }

    private function builderMedia(): array {
        return DB::table('media')->orderBy('name')->get(['id','name','category','alt_text'])->map(fn($m)=>[
            'id'=>(int)$m->id,'name'=>$m->name,'category'=>$m->category,'alt'=>$m->alt_text,'url'=>route('public.media',$m->id),
        ])->all();
    }

    public function pageMediaOptions() {
        return response()->json($this->builderMedia())->header('Cache-Control','no-store');
    }

    public function home() {
        $builder=app(\App\Support\BuiltinPages::class);
        return view('admin.cms.home',['layout'=>$builder->get('home'),'sections'=>$builder->definition('home')['sections']]);
    }
    public function saveHome(Request $request) {
        $builder=app(\App\Support\BuiltinPages::class);
        $layout=$builder->get('home');
        $keys=array_keys($builder->definition('home')['sections']);
        $data=$request->validate(['order'=>'required|array|size:'.count($keys),'order.*'=>['required','distinct',Rule::in($keys)],
            'visible'=>'sometimes|array','visible.*'=>['distinct',Rule::in(array_slice($keys,1))]]);
        if (!array_is_list($data['order']) || $data['order'][0]!=='home') throw ValidationException::withMessages(['order'=>'Banner harus tetap pertama.']);
        $layout['order']=$data['order'];
        $layout['hidden']=array_values(array_diff($keys,['home'],$data['visible']??[]));
        $builder->save('home',$layout);
        return redirect()->route('admin.cms.home')->with('status','Susunan Home berhasil disimpan.');
    }
    public function createPage() {
        return $this->pageForm();
    }

    public function previewPage(Request $request, PageBuilder $builder) {
        $data=$request->validate(['title'=>'nullable|string|max:255','blocks'=>'required|string|max:500000',
            'page_id'=>'nullable|integer|min:1','show_menu'=>'sometimes|boolean']);
        $page=(object)['id'=>$data['page_id']??null,'title'=>$data['title']??'Pratinjau Halaman','template'=>'builder','media_id'=>null];
        $view=$builder->renderData($page,$builder->validateBlocks($data['blocks']));
        if (isset($data['show_menu'])) {
            $view['section'] ??= 'page-preview';
            $visible=$request->boolean('show_menu');
            $found=false;
            $filter=function ($menu) use ($view,$visible,&$found) {
                if ($menu['section']!==$view['section']) return true;
                $found=true;
                return $visible;
            };
            $view['menus']=array_values(array_filter($view['menus'],$filter));
            foreach ($view['menus'] as $i=>$menu) {
                $view['menus'][$i]['children']=array_values(array_filter($menu['children'],$filter));
            }
            if ($visible && !$found) {
                $view['menus'][]=['label'=>$page->title,'section'=>$view['section'],'url'=>'#','children'=>[]];
            }
        }
        return response()->view('public.page',$view+['builderPreview'=>true])->header('Cache-Control','no-store');
    }

    public function index(string $kind) {
        if ($kind==='menus') return $this->menuList();
        return view('admin.pages.index', ['items'=>DB::table('pages')->orderBy('id')->paginate(20)]);
    }
    public function edit(string $kind, int $id) {
        $item=DB::table($kind)->find($id); abort_unless($item,404);
        if ($kind==='menus') return $this->menuForm($item);
        return $this->pageForm($item);
    }
    public function save(Request $request,string $kind, ?int $id=null) {
        if($id!==null) abort_unless(DB::table($kind)->find($id),404);
        if($kind==='pages') {
            $data=$request->validate([
                'title'=>'required|string|max:255',
                'slug'=>['required','max:255','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',Rule::unique('pages','slug')->ignore($id)],
                'placement'=>'sometimes|required|in:home,both,standalone',
                'show_menu'=>'sometimes|boolean',
                'blocks'=>'required|string|max:500000','published'=>'required|boolean',
            ]);
            $builder=app(PageBuilder::class);
            $blocks=$builder->validateBlocks($data['blocks']);
            if ($request->boolean('published') && !$blocks) {
                throw ValidationException::withMessages(['blocks'=>'Tambahkan minimal satu komponen sebelum publikasi.']);
            }
            return DB::transaction(function () use($id,$data,$blocks,$builder,$request) {
                $ids=$builder->mediaIds($blocks);
                $available=DB::table('media')->whereIn('id',$ids)->lockForUpdate()->pluck('id');
                if ($available->count()!==count($ids)) throw ValidationException::withMessages(['blocks'=>'Salah satu gambar sudah tidak tersedia.']);
                $values=['title'=>$data['title'],'slug'=>$data['slug'],'template'=>'builder','media_id'=>null,
                    'sections'=>json_encode($blocks,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),
                    'published_at'=>$request->boolean('published')?now():null,'updated_at'=>now()];
                if (isset($data['placement'])) $values['placement']=$data['placement'];
                if ($id===null) $id=DB::table('pages')->insertGetId($values+['created_at'=>now()]);
                else {
                    abort_unless(DB::table('pages')->where('id',$id)->lockForUpdate()->first(),404);
                    DB::table('pages')->where('id',$id)->update($values);
                }
                if (isset($data['show_menu'])) {
                    $menu=DB::table('menus')->where('page_id',$id)->orderByRaw('parent_id IS NOT NULL')->orderBy('id')->lockForUpdate()->first();
                    $enabled=$request->boolean('show_menu');
                    if ($menu) {
                        DB::table('menus')->where('id',$menu->id)->update(['is_active'=>$enabled,'updated_at'=>now()]);
                    } elseif ($enabled) {
                        DB::table('menus')->insert(['label'=>$data['title'],'page_id'=>$id,'is_active'=>true,
                            'sort_order'=>DB::table('menus')->whereNull('parent_id')->max('sort_order')+10,
                            'created_at'=>now(),'updated_at'=>now()]);
                    }
                }
                DB::table('page_block_media')->where('page_id',$id)->delete();
                foreach ($ids as $mediaId) DB::table('page_block_media')->insert(['page_id'=>$id,'media_id'=>$mediaId]);
                if ($request->boolean('published') && in_array($data['placement']??null,['home','both'],true)) {
                    return redirect()->route('admin.cms.home')->with('status',
                        $data['title'].' sudah diterbitkan. Periksa posisi dan visibilitasnya di susunan Home.');
                }
                return redirect()->route('admin.cms.edit',['pages',$id])->with('status',
                    $request->boolean('published')?'Halaman berhasil diterbitkan.':'Draf disimpan. Publikasikan agar tampil di website.');
            });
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
    }
    public function destroy(string $kind,int $id) {
        abort_unless(DB::table($kind)->find($id),404);
        if($kind==='pages' && DB::table('menus')->where('page_id',$id)->exists()) return back()->withErrors(['delete'=>'Lepaskan halaman dari menu sebelum menghapus.']);
        if($kind==='menus' && DB::table('menus')->where('parent_id',$id)->exists()) return back()->withErrors(['delete'=>'Hapus atau pindahkan submenu terlebih dahulu.']);
        DB::table($kind)->where('id',$id)->delete();
        return redirect()->route('admin.cms.index',$kind)->with('status','Data berhasil dihapus.');
    }
}
