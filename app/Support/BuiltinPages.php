<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class BuiltinPages
{
    // [label, default, input type]. Keep original content and markup on a fresh install.
    public const PAGES = [
        'home'=>['title'=>'Home','view'=>'frontend.index','path'=>'/','sections'=>[
            'home'=>['label'=>'Home / Banner','fields'=>[
                'hero_kicker'=>['Teks pembuka','TOYOTA CUSTOMIZATION OPTION','text'],
                'hero_title'=>['Judul baris pertama','MORE STYLE','text'],
                'hero_accent'=>['Judul baris kedua','MORE YOU','text'],
                'hero_body'=>['Deskripsi','Lengkapi perjalananmu dengan berbagai pilihan aksesori original Toyota, dirancang untuk gaya, kenyamanan, dan pengalaman berkendara yang lebih maksimal.','textarea'],
            ]],
            'katalog'=>['label'=>'Aksesori Toyota','fields'=>[
                'catalog_title'=>['Judul','Aksesori','text'],'catalog_accent'=>['Judul aksen','Toyota.','text'],
                'catalog_body'=>['Deskripsi','Temukan mobil pilihanmu dan lihat detail aksesori yang membuatnya berbeda.','textarea'],
            ]],
            'merchandise'=>['label'=>'Merchandise','fields'=>[
                'merch_title'=>['Judul','GR','text'],'merch_accent'=>['Judul aksen','Merchandise.','text'],
                'merch_body'=>['Deskripsi','Ekspresikan semangat Toyota Gazoo Racing melalui koleksi apparel dan gears untuk aktivitas sehari-hari.','textarea'],
            ]],
            'contact'=>['label'=>'Hubungi Kami','fields'=>[
                'contact_title'=>['Judul baris pertama','Make every','text'],'contact_title2'=>['Judul baris kedua','detail','text'],'contact_accent'=>['Judul aksen','count.','text'],
                'contact_body'=>['Deskripsi','Sudah menemukan aksesori yang cocok? Beritahu kami pilihanmu melalui formulir dan lanjutkan eksplorasi personalisasi Toyota.','textarea'],
                'contact_button'=>['Teks tombol','Saya Tertarik','text'],'contact_url'=>['URL formulir','https://forms.gle/zAGeV5SVQxKqUwxP8','url'],
            ]],
        ]],
        'detail'=>['title'=>'Detail Aksesori Toyota','view'=>'frontend.detail','path'=>'/detail.html','sections'=>[
            'hero'=>['label'=>'Detail kendaraan','fields'=>['detail_kicker'=>['Teks pembuka','TOYOTA CUSTOMIZATION OPTION','text']]],
            'parts'=>['label'=>'Daftar sparepart dan harga','fields'=>[
                'parts_title'=>['Judul daftar','Daftar sparepart & harga','text'],
                'info_title'=>['Judul informasi harga','Informasi harga TCO','text'],
                'info_body'=>['Informasi harga','Harga dan kecocokan grade mengikuti tabel sumber. Jika harga belum tercantum atau nama part berbeda antara tabel paket dan satuan, statusnya ditampilkan apa adanya. Tidak tersedia keranjang, checkout, maupun pembayaran.','textarea'],
            ]],
        ]],
        'merchandise-detail'=>['title'=>'Detail Merchandise','view'=>'frontend.merchandise-detail','path'=>'/merchandise-detail.html','sections'=>[
            'hero'=>['label'=>'Detail kategori','fields'=>['merch_kicker'=>['Teks pembuka','TOYOTA GAZOO RACING / OFFICIAL COLLECTION','text']]],
            'products'=>['label'=>'Daftar produk','fields'=>[
                'products_title'=>['Judul','Daftar','text'],'products_accent'=>['Judul aksen','Produk.','text'],
                'products_body'=>['Deskripsi','Pilih dan pelajari detail setiap produk dalam kategori ini.','textarea'],
                'products_note'=>['Informasi produk','Informasi harga, material, warna, dan Part Number mengikuti katalog GR Apparel & Merchandise yang menjadi referensi. Ketersediaan stok aktual perlu dikonfirmasi kepada GR Places.','textarea'],
            ]],
        ]],
    ];

    public function definition(string $key): array {
        abort_unless(isset(self::PAGES[$key]),404);
        $definition = self::PAGES[$key];
        if ($key === 'home') {
            foreach (HomeSections::pages() as $id => $page) {
                $definition['sections'][$id] = ['label'=>$page->title, 'pageId'=>$page->id, 'fields'=>[]];
            }
        }
        return $definition;
    }
    public function defaults(string $key): array {
        $def=$this->definition($key); $fields=[];
        foreach ($def['sections'] as $section) foreach ($section['fields'] as $name=>$spec) $fields[$name]=$spec[1];
        return ['hidden'=>[],'positions'=>[],'formats'=>[],'order'=>array_keys($def['sections']),'fields'=>$fields,'columns'=>['katalog'=>'default','merchandise'=>'default','products'=>'default','parts'=>'default'],'cards'=>[],'hero_media_id'=>null,'position'=>['x'=>0,'y'=>0,'scale'=>100]];
    }
    public function get(string $key): array {
        abort_unless(isset(self::PAGES[$key]),404);
        return PublicCache::remember('layout.'.$key, fn () => $this->loadLayout($key));
    }
    private function loadLayout(string $key): array {
        $defaults=$this->defaults($key);
        $row=Schema::hasTable('builtin_page_layouts') ? DB::table('builtin_page_layouts')->where('key',$key)->first() : null;
        $data=json_decode($row->settings??'{}',true)?:[];
        if ($key==='home') {
            $data['order']=HomeSections::order($data['order']??[], $defaults['order']);
        } elseif (!$row) return $defaults;
        return ['hidden'=>$data['hidden']??[],'positions'=>$data['positions']??[],'formats'=>$data['formats']??[],'order'=>$data['order']??$defaults['order'],'fields'=>array_replace($defaults['fields'],$data['fields']??[]),'columns'=>array_replace($defaults['columns'],$data['columns']??[]),'cards'=>$data['cards']??[],'hero_media_id'=>$row->hero_media_id??null,'position'=>array_replace($defaults['position'],$data['position']??[])];
    }
    public function validate(string $key, array $input): array {
        $def=$this->definition($key); $sections=array_keys($def['sections']);
        $rules=['order'=>'required|array|size:'.count($sections),'order.*'=>'required|distinct|in:'.implode(',',$sections),'fields'=>'required|array'];
        foreach ($def['sections'] as $section) foreach ($section['fields'] as $name=>$spec)
            $rules['fields.'.$name]=['required','string','max:'.($spec[2]==='textarea'?5000:($spec[2]==='url'?2048:255)),...($spec[2]==='url'?['regex:~^https://[^\s]+$~D']:[])];
        foreach (array_intersect(['katalog','merchandise','products','parts'],$sections) as $id)
            $rules['columns.'.$id]='nullable|in:default,1,2,3,4';
        if ($key==='home') {
            $rules['hidden']='sometimes|array';
            $rules['hidden.*']='string|distinct|in:'.implode(',',array_slice($sections,1));
            $rules['hero_media_id']='nullable|integer|exists:media,id';
            $rules['position']='sometimes|array:x,y,scale';
            $rules['position.x']='required_with:position|integer|between:-15,15';
            $rules['position.y']='required_with:position|integer|between:-15,15';
            $rules['position.scale']='required_with:position|integer|between:80,120';
        }
        $rules['card_config']='sometimes|array';
        foreach (array_intersect(['katalog','merchandise','products','parts'],$sections) as $id) $rules['card_config.'.$id]='sometimes|string|max:180000';
        foreach ($def['sections'] as $section) foreach ($section['fields'] as $name=>$spec) {
            if ($spec[2]==='textarea') $rules += TextFormat::rules('formats.'.$name);
        }
        $validated=Validator::make($input,$rules)->validate();
        if (!array_is_list($validated['order'])) throw ValidationException::withMessages(['order'=>'Urutan tidak valid.']);
        // Hero must remain first; navigation and detail interactions depend on its role.
        if ($validated['order'][0]!==$sections[0]) throw ValidationException::withMessages(['order'=>'Banner harus tetap pada posisi pertama.']);
        $fields=array_intersect_key($validated['fields'],$this->defaults($key)['fields']);
        $cards=[];
        foreach (array_intersect(['katalog','merchandise','products','parts'],$sections) as $id) {
            if (isset($validated['card_config'][$id])) $cards[$id]=CardComponents::decode($validated['card_config'][$id]);
        }
        return ['hidden'=>$validated['hidden']??[],'positions'=>CanvasPositions::parse($input['positions']??[]),'formats'=>$validated['formats']??[],'cards'=>$cards,'order'=>$validated['order'],'fields'=>$fields,'columns'=>array_replace($this->defaults($key)['columns'],$validated['columns']??[]),'hero_media_id'=>$validated['hero_media_id']??null,'position'=>array_map('intval',array_replace($this->defaults($key)['position'],$validated['position']??[]))];
    }
    public function save(string $key,array $layout): void {
        DB::transaction(function() use($key,$layout) {
            $ids=[];
            foreach ($layout['cards']??[] as $config) $ids=array_merge($ids,CardComponents::mediaIds($config));
            $ids=array_values(array_unique($ids));
            $lockIds=array_values(array_unique(array_merge($ids,array_filter([$layout['hero_media_id']]))));
            if (DB::table('media')->whereIn('id',$lockIds)->orderBy('id')->lockForUpdate()->get()->count()!==count($lockIds))
                throw ValidationException::withMessages(['cards'=>'Gambar tidak tersedia.']);
            if ($key==='home') HomeSections::syncMenu($layout['order']);
            $values=['settings'=>json_encode(['hidden'=>$layout['hidden']??[],'positions'=>$layout['positions']??[],'formats'=>$layout['formats']??[],'order'=>$layout['order'],'fields'=>$layout['fields'],'columns'=>$layout['columns'],'position'=>$layout['position'],'cards'=>$layout['cards']??[]],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),
                'hero_media_id'=>$layout['hero_media_id'],'updated_at'=>now()];
            if (DB::table('builtin_page_layouts')->where('key',$key)->exists()) DB::table('builtin_page_layouts')->where('key',$key)->update($values);
            else DB::table('builtin_page_layouts')->insert(['key'=>$key,'created_at'=>now()]+$values);
            DB::table('builtin_card_media')->where('layout_key',$key)->delete();
            foreach ($ids as $id) DB::table('builtin_card_media')->insert(['layout_key'=>$key,'media_id'=>$id]);
        });
    }
    public function render(string $key,array $layout, bool $preview=false, ?array $vehicles=null) {
        $catalog=app(PublicCatalog::class);
        $data=['layout'=>$layout,'copy'=>$layout['fields'],'layoutPreview'=>$preview,'menus'=>$catalog->menus($key==='home'?($layout['hidden']??[]):null),'section'=>match($key){'home'=>'home','detail'=>'katalog',default=>'merchandise'}];
        if ($key!=='merchandise-detail') $data['vehicles']=$vehicles??$catalog->vehicles();
        if ($key!=='detail') $data['merchandise']=$catalog->merchandise();
        if ($key==='home') {
            $data['sectionLabels']=array_map(fn($s)=>$s['label'],$this->definition('home')['sections']);
            $data['layout']['order']=array_values(array_diff($layout['order'],$layout['hidden']??[]));
            if ($preview) {
                $order=$data['layout']['order'];
                $slots=[]; $links=[];
                foreach ($data['menus'] as $i=>$menu) {
                    $rank=array_search($menu['section'],$order,true);
                    if ($rank===false || isset($links[$rank])) continue;
                    $slots[]=$i;
                    $links[$rank]=$menu;
                }
                ksort($links);
                foreach ($slots as $i) $data['menus'][$i]=array_shift($links);
            }
            $data['embedded']=[];
            foreach (HomeSections::pages() as $id=>$page) {
                if (!in_array($id,$data['layout']['order'],true)) continue;
                $data['embedded'][$id]=app(PageBuilder::class)->renderData($page,json_decode($page->sections??'[]',true)??[], $data);
            }
        }
        if ($key==='detail' && !empty($data['vehicles'])) {
            $first = $data['vehicles'][0];
            $slug = $preview ? $first['slug'] : request()->query('unit', $first['slug']);
            $model = collect($data['vehicles'])->firstWhere('slug', $slug) ?? $first;
            $unit = $catalog->unit($model['slug']);
            if ($unit) {
                $data['initialUnit'] = [$model['slug'] => $unit];
                $color = collect($unit['colors'])->firstWhere('key', $unit['heroColor']);
                $data['heroPhotos'] = array_unique(array_filter([
                    ($color['front']??null) ?: ($model['frontImage'] ?: $model['main']),
                    $unit['heroComposite'] ? null : (($color['rear']??null) ?: $model['rearImage']),
                ]));
            }
        }
        return response()->view($this->definition($key)['view'],$data)->header('Cache-Control','no-store');
    }
    public function publicUrl(string $key): string {
        $catalog=app(PublicCatalog::class);
        return match($key) {
            'detail'=>route('public.detail',['unit'=>$catalog->vehicles()[0]['slug']??'']),
            'merchandise-detail'=>route('public.merchandise',['category'=>$catalog->merchandise()[0]['id']??'']),
            default=>route('public.home'),
        };
    }
}
