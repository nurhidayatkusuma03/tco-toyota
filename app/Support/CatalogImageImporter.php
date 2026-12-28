<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class CatalogImageImporter
{
    public function importImage(?string $relative, string $assetRoot, callable $warn, array &$newPaths, string $category): ?int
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
            'category' => $category, 'alt_text' => null, 'path' => $path,
            'mime_type' => $info['mime'], 'size' => $size,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function cleanup(array $newPaths): void
    {
        foreach ($newPaths as $path) {
            try {
                if (!DB::table('media')->where('path', $path)->exists()) {
                    Storage::disk('local')->delete($path);
                }
            } catch (Throwable $cleanupError) {
                report($cleanupError);
            }
        }
    }
}
