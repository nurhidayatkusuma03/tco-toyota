<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class AccessoryCatalogImporter
{
    public function import(callable $warn): array
    {
        $catalog = json_decode(file_get_contents(database_path('data/accessories.json')), true, 512, JSON_THROW_ON_ERROR);
        $assetRoot = realpath(base_path('../assets'));
        if ($assetRoot === false) {
            throw new RuntimeException('Folder assets pada root repository tidak ditemukan.');
        }
        $images = app(CatalogImageImporter::class);
        $created = $skipped = $unmapped = 0;
        foreach ($catalog as $slug => $parts) {
            if (!$parts) continue;
            $vehicle = DB::table('vehicles')->where('slug', $slug)->first();
            if (!$vehicle) {
                $warn('Unit belum tersedia: '.$slug.'. Jalankan tco:import-vehicles terlebih dahulu.');
                $unmapped += count($parts);
                continue;
            }
            foreach ($parts as $order => $part) {
                if (DB::table('accessories')->where('vehicle_id', $vehicle->id)->where('part_key', $part['id'])->exists()) {
                    $skipped++;
                    continue;
                }
                // Missing color mappings must not silently turn color-specific SKUs into generic options.
                $colors = DB::table('vehicle_colors')->where('vehicle_id', $vehicle->id)->pluck('id', 'color_key');
                $requiredColors = array_unique(array_merge(array_keys($part['variants'] ?? []), array_keys($part['imagesByColor'] ?? [])));
                $missingColors = array_diff($requiredColors, $colors->keys()->all());
                if ($missingColors) {
                    $warn($slug.'/'.$part['id'].' dilewati: warna belum tersedia ('.implode(', ', $missingColors).').');
                    $unmapped++;
                    continue;
                }
                $newPaths = [];
                try {
                    DB::transaction(function () use ($vehicle, $colors, $part, $order, $images, $assetRoot, $warn, &$newPaths) {
                        $image = function ($path) use ($images, $assetRoot, $warn, &$newPaths) {
                            return $images->importImage($path, $assetRoot, $warn, $newPaths, 'accessory');
                        };
                        $id = DB::table('accessories')->insertGetId([
                            'vehicle_id' => $vehicle->id, 'part_key' => $part['id'],
                            'title' => $part['title'], 'kind' => $part['kind'],
                            'sku' => $part['sku'] ?? null, 'price' => $part['price'] ?? null,
                            'price_label' => $part['priceLabel'] ?? null, 'source_page' => $part['sourcePage'] ?? null,
                            'source_status' => $part['status'] ?? null, 'description' => $part['description'] ?? null,
                            'note' => $part['note'] ?? null, 'photo_status' => $part['photoStatus'] ?? null,
                            'components_note' => $part['componentsNote'] ?? null,
                            'reference_price' => $part['referencePrice'] ?? null, 'reference_name' => $part['referenceName'] ?? null,
                            'grades' => json_encode($part['grades'] ?? [], JSON_THROW_ON_ERROR),
                            'positions' => json_encode(array_merge($part['pos'] ?? [], $part['hotspot'] ?? []), JSON_THROW_ON_ERROR),
                            'legacy_meta' => json_encode(array_intersect_key($part, array_flip(['relatedSKUs'])), JSON_THROW_ON_ERROR),
                            'media_id' => $image($part['image'] ?? null),
                            'is_active' => true, 'sort_order' => $order + 1,
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                        $insert = function ($row, $type, $colorId, $position) use ($id) {
                            DB::table('accessory_entries')->insert([
                                'accessory_id' => $id, 'type' => $type, 'vehicle_color_id' => $colorId,
                                'name' => $row['name'], 'sku' => $row['sku'] ?? null,
                                'price' => $row['price'] ?? null, 'price_label' => $row['priceLabel'] ?? null,
                                'source_page' => $row['sourcePage'] ?? null, 'sort_order' => $position + 1,
                                'created_at' => now(), 'updated_at' => now(),
                            ]);
                        };
                        foreach ($part['variants'] ?? [] as $color => $variants) {
                            foreach ($variants as $index => $row) $insert($row, 'variant', $colors[$color], $index);
                        }
                        foreach (['components' => 'component', 'options' => 'option'] as $key => $type) {
                            foreach ($part[$key] ?? [] as $index => $row) $insert($row, $type, null, $index);
                        }
                        foreach ($part['imagesByColor'] ?? [] as $color => $path) {
                            $mediaId = $image($path);
                            if ($mediaId !== null) {
                                DB::table('accessory_images')->insert([
                                    'accessory_id' => $id, 'vehicle_color_id' => $colors[$color],
                                    'media_id' => $mediaId, 'created_at' => now(), 'updated_at' => now(),
                                ]);
                            }
                        }
                    });
                    $created++;
                } catch (Throwable $exception) {
                    $images->cleanup($newPaths);
                    throw $exception;
                }
            }
        }
        return compact('created', 'skipped', 'unmapped');
    }
}
