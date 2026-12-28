<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class VehicleCatalogImporter
{
    public function import(callable $warn): array
    {
        $catalog = json_decode(file_get_contents(database_path('data/vehicles.json')), true, 512, JSON_THROW_ON_ERROR);
        $assetRoot = realpath(base_path('../assets'));
        if ($assetRoot === false) {
            throw new RuntimeException('Folder assets pada root repository tidak ditemukan.');
        }
        $created = $skipped = 0;
        foreach ($catalog as $index => $item) {
            if (DB::table('vehicles')->where('slug', $item['slug'])->exists()) {
                $skipped++;
                continue;
            }
            $newPaths = [];
            try {
                DB::transaction(function () use ($item, $index, $assetRoot, $warn, &$newPaths) {
                    // Use a regular closure to retain the reference for all newly written files.
                    $image = function ($path) use ($assetRoot, $warn, &$newPaths) {
                        return app(CatalogImageImporter::class)->importImage($path, $assetRoot, $warn, $newPaths, 'vehicle');
                    };
                    $id = DB::table('vehicles')->insertGetId([
                        'name' => $item['name'], 'slug' => $item['slug'], 'category' => $item['category'],
                        'title' => $item['title'] ?? null, 'tagline' => $item['tagline'] ?? null,
                        'source' => $item['source'] ?? null, 'visual_note' => $item['visualNote'] ?? null,
                        'grades' => json_encode($item['grades'], JSON_THROW_ON_ERROR),
                        'poster_media_id' => $image($item['poster'] ?? null),
                        'front_media_id' => $image($item['frontImage'] ?? null),
                        'rear_media_id' => $image($item['rearImage'] ?? null),
                        'hero_media_id' => $image($item['main'] ?? null),
                        'hero_composite' => $item['heroComposite'] ?? false,
                        'is_active' => true, 'sort_order' => $index + 1,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    foreach ($item['colors'] as $order => $color) {
                        DB::table('vehicle_colors')->insert([
                            'vehicle_id' => $id, 'color_key' => $color['key'],
                            'name' => $color['name'], 'hex' => $color['hex'],
                            'two_tone' => $color['twoTone'] ?? false,
                            'is_default' => $color['key'] === ($item['heroColor'] ?? null),
                            'front_media_id' => $image($color['front'] ?? null),
                            'rear_media_id' => $image($color['rear'] ?? null),
                            'sort_order' => $order + 1,
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                });
                $created++;
            } catch (Throwable $exception) {
                app(CatalogImageImporter::class)->cleanup($newPaths);
                throw $exception;
            }
        }
        return compact('created', 'skipped');
    }
}
