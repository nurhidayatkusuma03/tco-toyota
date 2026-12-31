<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PageBuilder
{
    public const TYPES = [
        'hero'=>'Banner / Hero','text'=>'Judul dan teks','image'=>'Gambar',
        'split'=>'Gambar dan teks','gallery'=>'Galeri gambar','catalog'=>'Katalog','collection'=>'Koleksi produk',
        'cards'=>'Card custom','table'=>'Tabel spesifikasi','faq'=>'FAQ','divider'=>'Pemisah',
    ];

    public static function collection(string $source='custom'): array
    {
        $merch = $source==='merchandise';
        $vehicles = $source==='vehicles';
        return [
            'type'=>'collection','source'=>$source,'variant'=>$merch?'brand':'count',
            'heading'=>'','accent'=>'','eyebrow'=>'Explore the collection'.($vehicles?' / 02':($merch?' / 03':'')),
            'body'=>$vehicles?'Temukan mobil pilihanmu dan lihat detail aksesori yang membuatnya berbeda.':
                ($merch?'Ekspresikan semangat Toyota Gazoo Racing melalui koleksi apparel dan gears untuk aktivitas sehari-hari.':''),
            'badge'=>'GR','caption'=>'Collection','unit'=>$vehicles?'unit':'produk',
            'placeholder'=>$vehicles?'Cari model Toyota...':($merch?'Cari merchandise...':'Cari produk...'),
            'width'=>'full','heading_size'=>'large','background'=>'#f4f7f4','color'=>'#16241d','columns'=>4,
            'cards'=>['columns'=>4,'radius'=>18,'items'=>[]],
        ];
    }

    public function editorBlocks(?object $page): array
    {
        if (!$page) return [];
        $blocks = json_decode($page->sections ?? '[]', true) ?? [];
        if ($page->template !== 'builder' && $page->media_id) {
            array_unshift($blocks,['type'=>'image','media_id'=>(int)$page->media_id]);
        }
        return $blocks;
    }

    public function validateBlocks(string $json): array
    {
        try { $blocks=json_decode($json,true,32,JSON_THROW_ON_ERROR); }
        catch (\JsonException $e) { throw ValidationException::withMessages(['blocks'=>'Susunan komponen tidak valid.']); }
        if (!is_array($blocks) || !array_is_list($blocks) || count($blocks)>50) {
            throw ValidationException::withMessages(['blocks'=>'Maksimal 50 komponen per halaman.']);
        }

        $result=[];
        foreach ($blocks as $index=>$block) {
            if (!is_array($block)) throw ValidationException::withMessages(['blocks'=>'Komponen '.($index+1).' tidak valid.']);
            $type=$block['type']??null;
            if (!is_string($type) || !isset(self::TYPES[$type])) {
                throw ValidationException::withMessages(['blocks'=>'Jenis komponen '.($index+1).' tidak didukung.']);
            }
            $rules=[
                'type'=>['required',Rule::in(array_keys(self::TYPES))],
                'heading'=>'nullable|string|max:255',
                'align'=>['nullable',Rule::in(['left','center','right'])],
                'width'=>['nullable',Rule::in(['normal','wide','full'])],
                'spacing'=>['nullable',Rule::in(['compact','normal','spacious'])],
                'heading_size'=>['nullable',Rule::in(['small','medium','large'])],
                'transparent'=>'sometimes|boolean',
                'background'=>'nullable|regex:/^#[0-9a-fA-F]{6}$/D',
                'color'=>'nullable|regex:/^#[0-9a-fA-F]{6}$/D',
            ];
            if (in_array($type,['hero','text','split'],true)) $rules += ['body'=>'nullable|string|max:50000'] + TextFormat::rules('format');
            if (in_array($type,['hero','image','split'],true)) {
                $rules['media_id']='nullable|integer|exists:media,id';
                $rules['alt']='nullable|string|max:255';
            }
            if ($type==='split') $rules['image_side']=['nullable',Rule::in(['left','right'])];
            if ($type==='gallery') {
                $rules['media_ids']='nullable|array|max:12';
                $rules['media_ids.*']='integer|distinct|exists:media,id';
            }
            if (in_array($type,['gallery','catalog','collection'],true)) $rules['columns']=['nullable','integer',Rule::in([2,3,4])];
            if (in_array($type,['catalog','cards','collection'],true)) {
                $rules['show_search']='sometimes|boolean';
                $rules['show_categories']='sometimes|boolean';
                $rules['placeholder']='nullable|string|max:255';
            }
            if ($type==='collection') {
                $rules += [
                    'source'=>'required|in:custom,vehicles,merchandise',
                    'variant'=>'required|in:count,brand',
                    'body'=>'nullable|string|max:2000',
                ];
                foreach (['accent','eyebrow','badge','caption','unit'] as $field) {
                    $rules[$field]='nullable|string|max:255';
                }
            }
            if ($type==='catalog') $rules['source']=['required',Rule::in(['vehicles','merchandise'])];
            if ($type==='table' || $type==='faq') {
                $rules['rows']='nullable|array|max:30';
                $rules['rows.*']='array:left,right';
                $rules['rows.*.left']='nullable|string|max:255';
                $rules['rows.*.right']='nullable|string|max:2000';
            }
            $validator=Validator::make($block,$rules);
            if ($validator->fails()) {
                throw ValidationException::withMessages(['blocks'=>'Komponen '.($index+1).' ('.self::TYPES[$type].'): '.$validator->errors()->first()]);
            }
            $clean=$validator->validated();
            if (isset($block['positions'])) $clean['positions']=CanvasPositions::parse($block['positions']);
            if (in_array($type,['cards','collection'],true)) $clean['cards']=CardComponents::validate($block['cards']??[]);
            $clean['align']=$clean['align']??'left';
            $clean['width']=$clean['width']??'wide';
            $clean['spacing']=$clean['spacing']??'normal';
            $clean['heading_size']=$clean['heading_size']??'medium';
            $clean['background']=$clean['background']??($type==='hero'?'#18382b':'#ffffff');
            $clean['color']=$clean['color']??($type==='hero'?'#ffffff':'#202923');
            if (isset($clean['media_id'])) $clean['media_id']=(int)$clean['media_id'];
            if (isset($clean['media_ids'])) $clean['media_ids']=array_map('intval',$clean['media_ids']);
            if (isset($clean['columns'])) $clean['columns']=(int)$clean['columns'];
            $result[]=$clean;
        }
        return $result;
    }

    public function mediaIds(array $blocks): array
    {
        $ids=[];
        foreach ($blocks as $block) {
            if (!empty($block['media_id'])) $ids[]=(int)$block['media_id'];
            foreach ($block['media_ids']??[] as $id) $ids[]=(int)$id;
            if (in_array($block['type']??null,['cards','collection'],true)) $ids=array_merge($ids,CardComponents::mediaIds($block['cards']??[]));
        }
        return array_values(array_unique($ids));
    }

    public function renderData(object $page, array $blocks, array $context = []): array
    {
        $ids=$this->mediaIds($blocks);
        if (!empty($page->media_id)) $ids[]=(int)$page->media_id;
        $sources=array_column($blocks,'source');
        $catalog=app(PublicCatalog::class);
        return [
            'page'=>$page,'blocks'=>$blocks,
            'blockMedia'=>DB::table('media')->whereIn('id',$ids)->get(['id','name','alt_text'])->keyBy('id'),
            'vehicles'=>$context['vehicles'] ?? (in_array('vehicles',$sources,true)?$catalog->vehicles():[]),
            'merchandise'=>$context['merchandise'] ?? (in_array('merchandise',$sources,true)?$catalog->merchandise():[]),
            'menus'=>$context['menus'] ?? $catalog->menus(),'section'=>isset($page->id)?'page-'.$page->id:null,
        ];
    }
}
