<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
                        return $this->importImage($path, $assetRoot, $warn, $newPaths);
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
                foreach ($newPaths as $path) {
                    try {
                        if (!DB::table('media')->where('path', $path)->exists()) {
                            Storage::disk('local')->delete($path);
                        }
                    } catch (Throwable $cleanupError) {
                        report($cleanupError);
                    }
                }
                throw $exception;
            }
        }
        return compact('created', 'skipped');
    }

    private function importImage(?string $relative, string $assetRoot, callable $warn, array &$newPaths): ?int
    {
        if (!$relative) {
            return null;
        }
        if (!str_starts_with($relative, 'assets/')) {
            $warn('Path bukan aset katalog: '.$relative);
            return null;
        }
        $file = realpath($assetRoot.DIRECTORY_SEPARATOR.substr($relative, 7));
        if (!$file || !str_starts_with($file, $assetRoot.DIRECTORY_SEPARATOR) || !is_file($file)) {
            $warn('Foto tidak tersedia: '.$relative);
            return null;
        }
        $size = filesize($file);
        $info = @getimagesize($file);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!$info || !isset($extensions[$info['mime']]) || !$size || $size > 5120 * 1024 || $info[0] > 6000 || $info[1] > 6000) {
            $warn('Foto di luar batas Media Library: '.$relative);
            return null;
        }
        $contents = file_get_contents($file);
        if ($contents === false) {
            throw new RuntimeException('Tidak dapat membaca '.$relative);
        }
        $path = 'media/imported-'.hash('sha256', $contents).'.'.$extensions[$info['mime']];
        $existing = DB::table('media')->where('path', $path)->first();
        $disk = Storage::disk('local');
        if (!$disk->exists($path)) {
            if (!$disk->put($path, $contents)) {
                throw new RuntimeException('Gagal mengimpor '.$relative);
            }
            $newPaths[] = $path;
        }
        if ($existing) {
            return $existing->id;
        }
        return DB::table('media')->insertGetId([
            'name' => pathinfo($relative, PATHINFO_FILENAME),
            'original_name' => basename($relative),
            'category' => 'vehicle', 'alt_text' => null, 'path' => $path,
            'mime_type' => $info['mime'], 'size' => $size,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
