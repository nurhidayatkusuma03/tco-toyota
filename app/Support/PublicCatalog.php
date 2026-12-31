<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class PublicCatalog
{
    private function rows(string $table)
    {
        return DB::table($table)->orderBy('sort_order')->orderBy('id');
    }

    // Resolve all image versions for a catalog in one query, never per card.
    private function versionedMedia(array $ids): callable
    {
        $versions = DB::table('media')->whereIn('id', array_unique(array_filter($ids)))
            ->pluck('path','id')->map(fn ($path) => MediaVariants::version($path))->all();
        return fn ($id, $width) => $this->media($id, $width, $versions[$id]??null);
    }

    private function media($id, int $width = 960, ?string $version = null): ?string
    {
        return $id ? route('public.media', ['id'=>$id, 'w'=>$width, 'v'=>$version]) : null;
    }

    private function json($value): array
    {
        return json_decode($value ?? '[]', true) ?? [];
    }

    private function price($value): ?int
    {
        return $value === null ? null : (int) $value;
    }

    public function vehicles(): array
    {
        return PublicCache::remember('vehicles', fn () => $this->loadvehicles());
    }

    private function loadvehicles(): array
    {
        $vehicles = $this->rows('vehicles')->where('is_active', true)->get();
        $media = $this->versionedMedia($vehicles->flatMap(fn ($v) => [
            $v->poster_media_id, $v->front_media_id, $v->rear_media_id, $v->hero_media_id,
        ])->all());
        return $vehicles->map(fn ($v) => [
            'recordId'=>(int)$v->id, 'slug'=>$v->slug, 'name'=>$v->name, 'category'=>$v->category,
            'poster'=>$media($v->poster_media_id, 480), 'frontImage'=>$media($v->front_media_id, 1600),
            'rearImage'=>$media($v->rear_media_id, 1600), 'main'=>$media($v->hero_media_id, 1600),
            'source'=>$v->source, 'visualNote'=>$v->visual_note,
        ])->all();
    }

    public function unit(string $slug): ?array
    {
        return PublicCache::remember('unit.'.hash('sha256', $slug), fn () => $this->loadunit($slug));
    }

    private function loadunit(string $slug): ?array
    {
        $v = DB::table('vehicles')->where('slug', $slug)->where('is_active', true)->first();
        if (!$v) return null;
        $colors = $this->rows('vehicle_colors')->where('vehicle_id', $v->id)->get();
        $colorKeys = $colors->pluck('color_key', 'id');
        $parts = $this->rows('accessories')->where('vehicle_id', $v->id)->where('is_active', true)->get();
        $ids = $parts->pluck('id');
        $entries = $this->rows('accessory_entries')->whereIn('accessory_id', $ids)->get()->groupBy('accessory_id');
        $images = DB::table('accessory_images')->whereIn('accessory_id', $ids)->get()->groupBy('accessory_id');
        $media = $this->versionedMedia(array_merge(
            $colors->pluck('front_media_id')->all(), $colors->pluck('rear_media_id')->all(),
            $parts->pluck('media_id')->all(), $images->flatten(1)->pluck('media_id')->all()
        ));
        return [
            'slug'=>$v->slug, 'name'=>$v->name, 'title'=>$v->title, 'tagline'=>$v->tagline,
            'heroColor'=>$colors->firstWhere('is_default', true)?->color_key ?? $colors->first()?->color_key,
            'heroComposite'=>(bool) $v->hero_composite, 'grades'=>$this->json($v->grades),
            'colors'=>$colors->map(fn ($c) => [
                'key'=>$c->color_key, 'name'=>$c->name, 'hex'=>$c->hex, 'twoTone'=>(bool) $c->two_tone,
                'front'=>$media($c->front_media_id, 1600), 'rear'=>$media($c->rear_media_id, 1600),
            ])->all(),
            'parts'=>$parts->map(function ($p) use ($entries, $images, $colorKeys, $media) {
                $part = [
                    'recordId'=>(int)$p->id, 'id'=>$p->part_key, 'title'=>$p->title, 'kind'=>$p->kind, 'sku'=>$p->sku,
                    'price'=>$this->price($p->price), 'priceLabel'=>$p->price_label, 'sourcePage'=>$p->source_page,
                    'status'=>$p->source_status, 'description'=>$p->description, 'note'=>$p->note,
                    'photoStatus'=>$p->photo_status, 'componentsNote'=>$p->components_note,
                    'referencePrice'=>$this->price($p->reference_price), 'referenceName'=>$p->reference_name,
                    'grades'=>$this->json($p->grades), 'pos'=>$this->json($p->positions),
                    'image'=>$media($p->media_id, 960),
                ];
                foreach ($entries->get($p->id, []) as $e) {
                    $entry = ['recordId'=>(int)$e->id, 'name'=>$e->name, 'sku'=>$e->sku, 'price'=>$this->price($e->price),
                        'priceLabel'=>$e->price_label, 'sourcePage'=>$e->source_page];
                    if ($e->type === 'variant' && isset($colorKeys[$e->vehicle_color_id])) {
                        $part['variants'][$colorKeys[$e->vehicle_color_id]][] = $entry;
                    } elseif ($e->type === 'component') {
                        $part['components'][] = $entry;
                    } elseif ($e->type === 'option') {
                        $part['options'][] = $entry;
                    }
                }
                foreach ($images->get($p->id, []) as $i) {
                    if (isset($colorKeys[$i->vehicle_color_id])) {
                        $part['imagesByColor'][$colorKeys[$i->vehicle_color_id]] = $media($i->media_id, 960);
                    }
                }
                return $part;
            })->all(),
        ];
    }

    public function merchandise(): array
    {
        return PublicCache::remember('merchandise', fn () => $this->loadmerchandise());
    }

    private function loadmerchandise(): array
    {
        $groups = $this->rows('merchandise_groups')->where('is_active', true)->get();
        $products = $this->rows('merchandise_products')->where('is_active', true)
            ->whereIn('merchandise_group_id', $groups->pluck('id'))->get();
        $skus = $this->rows('merchandise_skus')->whereIn('merchandise_product_id', $products->pluck('id'))->get()->groupBy('merchandise_product_id');
        $byGroup = $products->groupBy('merchandise_group_id');
        return $groups->map(fn ($g) => [
            'recordId'=>(int)$g->id, 'id'=>$g->slug, 'title'=>$g->title, 'category'=>$g->category,
            'image'=>$this->media($g->media_id, 480), 'modelImage'=>$this->media($g->model_media_id, 1600),
            'products'=>$byGroup->get($g->id, collect())->map(fn ($p) => [
                'recordId'=>(int)$p->id, 'name'=>$p->name, 'price'=>$this->price($p->price), 'colors'=>$this->json($p->colors),
                'material'=>$p->material, 'note'=>$p->note, 'source'=>$p->source, 'image'=>$this->media($p->media_id),
                'skus'=>$skus->get($p->id, collect())->map(fn ($s) => [
                    'type'=>$s->type, 'label'=>$s->label, 'sku'=>$s->sku, 'price'=>$this->price($s->price),
                ])->values()->all(),
            ])->values()->all(),
        ])->all();
    }

    public function menus(?array $hidden = null): array
    {
        return PublicCache::remember('menus.'.hash('sha256', json_encode($hidden)), fn () => $this->loadmenus($hidden));
    }

    private function loadmenus(?array $hidden = null): array
    {
        $rows = $this->rows('menus')->where('is_active', true)->get();
        $pages = DB::table('pages')->where('published_at', '<=', now())->get()->keyBy('id');
        $paths = $pages->mapWithKeys(fn($page)=>[route('public.page',$page->slug)=>'page-'.$page->id]);
        $hidden ??= HomeSections::hidden();
        $map = function ($m) use ($pages, $hidden, $paths) {
            $section = null;
            if ($m->page_id) {
                if (!isset($pages[$m->page_id])) return null;
                $page = $pages[$m->page_id];
                if (in_array($page->placement ?? 'standalone', ['home','both'], true)) {
                    $section = 'page-'.$page->id;
                    if (in_array($section,$hidden,true)) {
                        if ($page->placement === 'home') return null;
                        $section = null;
                    }
                }
                $url = $section ? route('public.home').'#'.$section : route('public.page',$page->slug);
                // Keep a stable identity even when the link has no Home fragment.
                $section = 'page-'.$page->id;
            } else {
                $url = $m->url;
                if (!$url || !preg_match('~^(?:https://[^\s]+|/(?![/\\\\])[^\s\\\\]*|#[a-zA-Z0-9_-]+)$~D', $url)) return null;
                if (str_starts_with($url, '#')) {
                    $section = substr($url,1);
                    if (in_array($section,$hidden,true)) return null;
                    $url = route('public.home').$url;
                }
                elseif (str_starts_with($url, '/')) $url = url($url);
                $section ??= $paths->get(rtrim(preg_split('/[?#]/',$url,2)[0],'/'));
            }
            return ['label'=>$m->label, 'url'=>$url, 'section'=>$section];
        };
        $result = [];
        foreach ($rows->whereNull('parent_id') as $row) {
            $menu = $map($row);
            if (!$menu) continue;
            $menu['children'] = $rows->where('parent_id', $row->id)->map($map)->filter()->values()->all();
            $result[] = $menu;
        }
        return $result;
    }
}
