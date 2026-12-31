<?php
namespace App\Support;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

final class MediaVariants
{
    public const WIDTHS = [480, 960, 1600];
    // Upload replacements get a new storage path even when the media ID stays fixed.
    public static function version(string $path): string
    {
        return substr(hash('sha256', $path), 0, 16);
    }

    public function warm(object $item): int
    {
        $count = 0;
        foreach (self::WIDTHS as $width) if ($this->variant($item, $width)) $count++;
        return $count;
    }
    public function variant(object $item, int $width): ?string
    {
        if (!function_exists('imagewebp') || !function_exists('imagecreatefromstring')) return null;
        $disk = Storage::disk('local');
        $target = 'media-variants/'.hash('sha256', $item->path).'/'.$width.'.webp';
        if ($disk->exists($target)) return $target;
        if ($disk->exists($target.'.skip')) return null;
        $source = $disk->path($item->path);
        $info = @getimagesize($source);
        if (!$info || $info[0]*$info[1] > 36000000) return null;
        $limit = ini_get('memory_limit');
        if ($limit !== '-1' && function_exists('ini_parse_quantity') && memory_get_usage(true) + $info[0]*$info[1]*8 + $width*$width*8 + 16777216 > ini_parse_quantity($limit)) return null;
        $image = $scaled = null;
        $temp = null;
        try {
            $image = @imagecreatefromstring($disk->get($item->path));
            if (!$image) return null;
            $ratio = min(1, $width / max($info[0], $info[1]));
            $scaled = imagecreatetruecolor(max(1,(int)round($info[0]*$ratio)), max(1,(int)round($info[1]*$ratio)));
            if (!$scaled) return null;
            imagealphablending($scaled, false);
            imagesavealpha($scaled, true);
            imagecopyresampled($scaled,$image,0,0,0,0,imagesx($scaled),imagesy($scaled),$info[0],$info[1]);
            $disk->makeDirectory(dirname($target));
            $temp = $disk->path($target).'.'.Str::uuid().'.tmp';
            if (!imagewebp($scaled,$temp,84) || !is_file($temp) || filesize($temp) === 0) return null;
            if (filesize($temp) >= $item->size) { $disk->put($target.'.skip', 'original smaller'); return null; }
            if (!@rename($temp,$disk->path($target)) && !$disk->exists($target)) return null;
            return $target;
        } catch (Throwable $exception) {
            report($exception);
            return null;
        } finally {
            if ($temp && is_file($temp)) @unlink($temp);
            if ($image) imagedestroy($image);
            if ($scaled) imagedestroy($scaled);
        }
    }

}
