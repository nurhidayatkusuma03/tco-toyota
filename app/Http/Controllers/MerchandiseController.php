<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MerchandiseController
{
    private const CATEGORIES = ['Apparel','Gears'];
    private const TYPES = ['size'=>'Ukuran','color'=>'Warna','single'=>'Part Number tunggal'];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q'=>'nullable|string|max:150', 'group_id'=>'nullable|integer|exists:merchandise_groups,id',
            'category'=>['nullable',Rule::in(self::CATEGORIES)], 'status'=>['nullable',Rule::in(['active','inactive'])],
        ]);
        $query = DB::table('merchandise_products as p')->join('merchandise_groups as g','g.id','=','p.merchandise_group_id')
            ->select('p.*','g.title as group_title','g.category','g.is_active as group_active')->orderBy('g.sort_order')->orderBy('p.sort_order')->orderBy('p.id');
        if (!empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn ($q) => $q->where('p.name','like',$term)->orWhere('p.material','like',$term)->orWhere('p.colors','like',$term)
                ->orWhereExists(fn ($s) => $s->selectRaw('1')->from('merchandise_skus')->whereColumn('merchandise_product_id','p.id')->where('sku','like',$term)));
        }
        if (!empty($filters['group_id'])) $query->where('p.merchandise_group_id',$filters['group_id']);
        if (!empty($filters['category'])) $query->where('g.category',$filters['category']);
        if (!empty($filters['status'])) {
            if ($filters['status']==='active') $query->where('p.is_active',true)->where('g.is_active',true);
            else $query->where(fn ($q) => $q->where('p.is_active',false)->orWhere('g.is_active',false));
        }
        return view('admin.merchandise.index',[
            'items'=>$query->paginate(20)->withQueryString(),'groups'=>$this->groups(),'categories'=>self::CATEGORIES,'filters'=>$filters,
        ]);
    }

    public function groupIndex(?int $id = null)
    {
        $group = $id === null ? null : DB::table('merchandise_groups')->find($id);
        abort_if($id !== null && !$group,404);
        return view('admin.merchandise.groups',[
            'groups'=>$this->groups(),'editing'=>$group,'categories'=>self::CATEGORIES,'media'=>$this->media(),
        ]);
    }

    public function saveGroup(Request $request, ?int $id = null)
    {
        if ($id !== null) abort_unless(DB::table('merchandise_groups')->where('id',$id)->exists(),404);
        $data = $request->validate([
            'title'=>'required|string|max:255','slug'=>['required','string','max:100','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',Rule::unique('merchandise_groups','slug')->ignore($id)],
            'category'=>['required',Rule::in(self::CATEGORIES)],'media_id'=>'nullable|integer|exists:media,id','model_media_id'=>'nullable|integer|exists:media,id',
            'is_active'=>'required|boolean','sort_order'=>'required|integer|min:0|max:100000',
        ]);
        $data['updated_at']=now();
        if ($id===null) DB::table('merchandise_groups')->insert($data+['created_at'=>now()]);
        else DB::table('merchandise_groups')->where('id',$id)->update($data);
        return redirect()->route('admin.merchandise.groups')->with('status','Grup merchandise berhasil disimpan.');
    }

    public function destroyGroup(int $id)
    {
        if (DB::table('merchandise_products')->where('merchandise_group_id',$id)->exists()) {
            return back()->withErrors(['group'=>'Grup masih memiliki produk. Pindahkan atau hapus produk terlebih dahulu.']);
        }
        abort_unless(DB::table('merchandise_groups')->where('id',$id)->delete(),404);
        return redirect()->route('admin.merchandise.groups')->with('status','Grup berhasil dihapus.');
    }

    public function edit(?int $id = null)
    {
        $product = $id===null ? null : $this->product($id);
        return view('admin.merchandise.form',[
            'product'=>$product,'groups'=>$this->groups(),'media'=>$this->media(),'types'=>self::TYPES,
            'skus'=>$product ? DB::table('merchandise_skus')->where('merchandise_product_id',$id)->orderBy('sort_order')->orderBy('id')->get() : collect(),
        ]);
    }

    public function save(Request $request, ?int $id = null)
    {
        if ($id !== null) $this->product($id);
        $data = $request->validate([
            'merchandise_group_id'=>'required|integer|exists:merchandise_groups,id','name'=>'required|string|max:255',
            'price'=>'nullable|integer|min:0|max:999999999999','colors'=>'nullable|string|max:1000',
            'material'=>'nullable|string|max:10000','note'=>'nullable|string|max:10000','source'=>'nullable|string|max:255',
            'media_id'=>'nullable|integer|exists:media,id','is_active'=>'required|boolean','sort_order'=>'required|integer|min:0|max:100000',
        ]);
        $colors = array_values(array_unique(array_filter(array_map('trim',explode(',',$data['colors']??'')),fn ($v)=>$v!=='')));
        if (count($colors)>50 || collect($colors)->contains(fn ($v)=>mb_strlen($v)>100)) {
            throw ValidationException::withMessages(['colors'=>'Maksimal 50 warna, masing-masing 100 karakter.']);
        }
        if ($id !== null && DB::table('merchandise_skus')->where('merchandise_product_id',$id)->where('type','color')->pluck('label')->diff($colors)->isNotEmpty()) {
            throw ValidationException::withMessages(['colors'=>'Warna masih memiliki Part Number. Ubah atau hapus SKU warna terlebih dahulu.']);
        }
        $data['colors']=json_encode($colors, JSON_THROW_ON_ERROR);
        $data['updated_at']=now();
        if ($id===null) $id=DB::table('merchandise_products')->insertGetId($data+['created_at'=>now()]);
        else DB::table('merchandise_products')->where('id',$id)->update($data);
        return redirect()->route('admin.merchandise.edit',$id)->with('status','Produk berhasil disimpan.');
    }

    public function destroy(int $id)
    {
        abort_unless(DB::table('merchandise_products')->where('id',$id)->delete(),404);
        return redirect()->route('admin.merchandise.index')->with('status','Produk dan Part Number berhasil dihapus. Media tetap tersimpan.');
    }

    public function saveSku(Request $request,int $id,?int $skuId=null)
    {
        $this->product($id);
        $data=$request->validate([
            'type'=>['required',Rule::in(array_keys(self::TYPES))],'label'=>'nullable|required_unless:type,single|string|max:100',
            'sku'=>'required|string|max:100','price'=>'nullable|integer|min:0|max:999999999999','sort_order'=>'required|integer|min:0|max:100000',
        ]);
        $data['label']=$data['type']==='single'?'-':$data['label'];
        if ($data['type']!=='single' && $data['label']==='-') throw ValidationException::withMessages(['label'=>'Masukkan nama warna atau ukuran.']);
        DB::transaction(function () use ($data,$id,$skuId) {
            $product=DB::table('merchandise_products')->where('id',$id)->lockForUpdate()->first();
            abort_unless($product,404);
            if ($data['type']==='color' && !in_array($data['label'],json_decode($product->colors??'[]',true)??[],true)) {
                throw ValidationException::withMessages(['label'=>'Warna harus terdaftar pada produk.']);
            }
            $query=DB::table('merchandise_skus')->where('merchandise_product_id',$id);
            if ($skuId!==null) abort_unless((clone $query)->where('id',$skuId)->exists(),404);
            $duplicate=(clone $query)->where('type',$data['type'])->where('label',$data['label']);
            if ($skuId!==null) $duplicate->where('id','!=',$skuId);
            if ($duplicate->exists()) throw ValidationException::withMessages(['label'=>'Part Number untuk jenis dan label ini sudah terdaftar.']);
            $data['updated_at']=now();
            if ($skuId===null) DB::table('merchandise_skus')->insert($data+['merchandise_product_id'=>$id,'created_at'=>now()]);
            else $query->where('id',$skuId)->update($data);
        });
        return redirect()->route('admin.merchandise.edit',$id)->with('status','Part Number berhasil disimpan.');
    }

    public function destroySku(int $id,int $skuId)
    {
        abort_unless(DB::table('merchandise_skus')->where('merchandise_product_id',$id)->where('id',$skuId)->delete(),404);
        return redirect()->route('admin.merchandise.edit',$id)->with('status','Part Number berhasil dihapus.');
    }

    private function product(int $id): object
    {
        $product=DB::table('merchandise_products')->find($id);
        abort_unless($product,404);
        return $product;
    }
    private function groups() { return DB::table('merchandise_groups')->orderBy('sort_order')->orderBy('title')->get(); }
    private function media() { return DB::table('media')->orderBy('name')->get(['id','name','category']); }
}
