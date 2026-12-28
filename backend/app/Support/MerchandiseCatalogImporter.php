<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class MerchandiseCatalogImporter
{
    public function import(callable $warn): array
    {
        $catalog = json_decode(file_get_contents(database_path('data/merchandise.json')), true, 512, JSON_THROW_ON_ERROR);
        $assetRoot = realpath(base_path('../assets'));
        if ($assetRoot === false) throw new RuntimeException('Folder assets pada root repository tidak ditemukan.');
        $images = app(CatalogImageImporter::class);
        $groups = $created = $skipped = 0;
        foreach ($catalog as $index => $item) {
            $newPaths = [];
            try {
                $result = DB::transaction(function () use ($item, $index, $assetRoot, $images, $warn, &$newPaths) {
                    $image = function ($path) use ($images, $assetRoot, $warn, &$newPaths) {
                        return $images->importImage($path, $assetRoot, $warn, $newPaths, 'merchandise');
                    };
                    $group = DB::table('merchandise_groups')->where('legacy_key', $item['id'])->first()
                        ?? DB::table('merchandise_groups')->where('slug', $item['id'])->first();
                    $newGroup = 0;
                    if ($group) {
                        $groupId = $group->id;
                        if (!$group->legacy_key) DB::table('merchandise_groups')->where('id',$groupId)->update(['legacy_key'=>$item['id']]);
                    } else {
                        $groupId = DB::table('merchandise_groups')->insertGetId([
                            'legacy_key'=>$item['id'], 'slug'=>$item['id'], 'title'=>$item['title'], 'category'=>$item['category'],
                            'media_id'=>$image($item['image']??null), 'model_media_id'=>$image($item['modelImage']??null),
                            'is_active'=>true, 'sort_order'=>$index+1, 'created_at'=>now(), 'updated_at'=>now(),
                        ]);
                        $newGroup = 1;
                    }
                    $newProducts = $existingProducts = 0;
                    foreach ($item['products'] as $order => $product) {
                        $key = $item['id'].':'.($order+1);
                        if (DB::table('merchandise_products')->where('legacy_key',$key)->exists()) {
                            $existingProducts++;
                            continue;
                        }
                        $id = DB::table('merchandise_products')->insertGetId([
                            'merchandise_group_id'=>$groupId, 'legacy_key'=>$key, 'name'=>$product['name'],
                            'price'=>$product['price']??null, 'colors'=>json_encode($product['colors']??[], JSON_THROW_ON_ERROR),
                            'material'=>$product['material']??null, 'source'=>'GR Apparel & Merchandise Catalog',
                            'media_id'=>$image($product['image']??null), 'is_active'=>true, 'sort_order'=>$order+1,
                            'created_at'=>now(), 'updated_at'=>now(),
                        ]);
                        $skuOrder = 0;
                        foreach ($product['partNumbers']??[] as $label=>$sku) {
                            $label = (string)$label;
                            $type = $label==='-' ? 'single' : (in_array($label,$product['colors']??[],true) ? 'color' : 'size');
                            DB::table('merchandise_skus')->insert([
                                'merchandise_product_id'=>$id, 'type'=>$type, 'label'=>$label, 'sku'=>$sku,
                                'price'=>null, 'sort_order'=>++$skuOrder, 'created_at'=>now(), 'updated_at'=>now(),
                            ]);
                        }
                        $newProducts++;
                    }
                    return [$newGroup,$newProducts,$existingProducts];
                });
                $groups += $result[0]; $created += $result[1]; $skipped += $result[2];
            } catch (Throwable $exception) {
                $images->cleanup($newPaths);
                throw $exception;
            }
        }
        return compact('groups','created','skipped');
    }
}
