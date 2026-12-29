<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class MediaController
{
    private const CATEGORIES = [
        'vehicle' => 'Kendaraan',
        'accessory' => 'Aksesori',
        'merchandise' => 'Merchandise',
        'tire' => 'Ban',
        'banner' => 'Banner',
        'other' => 'Lainnya',
    ];

    private const IMAGE_RULES = ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'];

    // Keep this map aligned with every foreign-key reference to media.
    private const REFERENCES = [
        'pages'=>['media_id'], 'page_block_media'=>['media_id'], 'builtin_page_layouts'=>['hero_media_id'], 'builtin_card_media'=>['media_id'],
        'vehicles'=>['poster_media_id','front_media_id','rear_media_id','hero_media_id'],
        'vehicle_colors'=>['front_media_id','rear_media_id'], 'accessories'=>['media_id'],
        'accessory_images'=>['media_id'], 'merchandise_products'=>['media_id'],
        'merchandise_groups'=>['media_id','model_media_id'],
    ];

    private function usedIds(array $ids): array
    {
        $used=[];
        if (!$ids) return $used;
        foreach (self::REFERENCES as $table=>$columns) {
            foreach ($columns as $column) {
                foreach (DB::table($table)->whereIn($column,$ids)->distinct()->pluck($column) as $id) $used[(int)$id]=true;
            }
        }
        return $used;
    }

    public function index(Request $request, ?int $id = null)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:150',
            'category' => ['nullable', Rule::in(array_keys(self::CATEGORIES))],
        ]);
        $query = DB::table('media')->orderByDesc('id');
        if (!empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('original_name', 'like', $term));
        }
        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }
        $editing = $id === null ? null : DB::table('media')->find($id);
        abort_if($id !== null && !$editing, 404);

        $items=$query->paginate(24)->withQueryString();
        return view('admin.media', [
            'items' => $items,
            'used' => $this->usedIds($items->pluck('id')->all()),
            'categories' => self::CATEGORIES,
            'filters' => $filters,
            'editing' => $editing,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'files' => 'required|array|min:1|max:10',
            'files.*' => ['required', ...self::IMAGE_RULES],
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
        ]);
        $paths = []; $created = [];
        try {
            DB::transaction(function () use ($data, &$paths, &$created) {
                foreach ($data['files'] as $file) {
                    $record = $this->putImage($file);
                    $paths[] = $record['path'];
                    $name=Str::limit(pathinfo($record['original_name'], PATHINFO_FILENAME), 255, '');
                    $id=DB::table('media')->insertGetId($record + [
                        'name' => $name,
                        'category' => $data['category'],
                        'alt_text' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $created[]=['id'=>(int)$id,'name'=>$name,'category'=>$data['category'],'alt'=>null,'url'=>route('public.media',$id)];
                }
            });
        } catch (Throwable $exception) {
            foreach ($paths as $path) {
                $this->cleanup($path);
            }
            throw $exception;
        }

        if ($request->expectsJson()) return response()->json(['media'=>$created],201);
        return redirect()->route('admin.media.index')->with('status', count($paths).' gambar berhasil diunggah.');
    }

    public function update(Request $request, int $id)
    {
        abort_unless(DB::table('media')->where('id', $id)->exists(), 404);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'alt_text' => 'nullable|string|max:255',
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'file' => ['nullable', ...self::IMAGE_RULES],
        ]);
        $replacement = $request->hasFile('file') ? $this->putImage($request->file('file')) : [];
        try {
            $oldPath = DB::transaction(function () use ($id, $data, $replacement) {
                $item = DB::table('media')->where('id', $id)->lockForUpdate()->first();
                abort_unless($item, 404);
                DB::table('media')->where('id', $id)->update($replacement + [
                    'name' => $data['name'],
                    'alt_text' => $data['alt_text'] ?? null,
                    'category' => $data['category'],
                    'updated_at' => now(),
                ]);
                return $item->path;
            });
        } catch (Throwable $exception) {
            if ($replacement) {
                $this->cleanup($replacement['path']);
            }
            throw $exception;
        }
        if ($replacement) {
            $this->cleanup($oldPath);
        }
        return redirect()->route('admin.media.index')->with('status', 'Media berhasil diperbarui.');
    }

    private function deleteUnused(array $ids): void
    {
        $ids=array_values(array_unique(array_map('intval',$ids)));
        $paths=DB::transaction(function () use ($ids) {
            $items=DB::table('media')->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get();
            abort_unless($items->count()===count($ids),404);
            if ($this->usedIds($ids)) {
                throw ValidationException::withMessages(['media'=>'Ada gambar yang masih digunakan. Tidak ada gambar yang dihapus; lepaskan referensinya terlebih dahulu.']);
            }
            DB::table('media')->whereIn('id',$ids)->delete();
            return $items->pluck('path')->all();
        });
        foreach ($paths as $path) $this->cleanup($path);
    }

    public function destroy(int $id)
    {
        $this->deleteUnused([$id]);
        return redirect()->route('admin.media.index')->with('status', 'Media berhasil dihapus.');
    }

    public function bulkDestroy(Request $request)
    {
        $data=$request->validate(['ids'=>'required|array|min:1|max:100','ids.*'=>'required|integer|distinct|exists:media,id']);
        $this->deleteUnused($data['ids']);
        return redirect()->route('admin.media.index')->with('status', count($data['ids']).' gambar berhasil dihapus.');
    }

    public function show(int $id)
    {
        $item = DB::table('media')->find($id);
        abort_unless($item && Storage::disk('local')->exists($item->path), 404);
        $path = $item->path;
        $mime = $item->mime_type;
        $width = (int) request()->query('w', 0);
        if (in_array($width, [480, 960, 1600], true)) {
            $variant = $this->variant($item, $width);
            if ($variant !== null) {
                $path = $variant;
                $mime = 'image/webp';
            }
        }
        $response = Storage::disk('local')->response($path, null, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, no-cache',
        ]);
        $response->setEtag(hash('sha256', $path));
        $response->isNotModified(request());
        return $response;
    }

    private function variant(object $item, int $width): ?string
    {
        if (!function_exists('imagewebp') || !function_exists('imagecreatefromstring')) return null;
        $disk = Storage::disk('local');
        $target = 'media-variants/'.hash('sha256', $item->path).'/'.$width.'.webp';
        if ($disk->exists($target)) return $target;
        $source = $disk->path($item->path);
        $info = @getimagesize($source);
        if (!$info || $info[0]*$info[1] > 36000000) return null;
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
            if (!imagewebp($scaled,$temp,84) || !is_file($temp) || filesize($temp) === 0 || filesize($temp) >= $item->size) return null;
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

    private function putImage(UploadedFile $file): array
    {
        $mime = $file->getMimeType();
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extensions[$mime])) {
            throw ValidationException::withMessages(['files' => 'Format gambar tidak didukung.']);
        }
        $path = $file->storeAs('media', Str::uuid().'.'.$extensions[$mime], 'local');
        if (!$path) {
            throw new RuntimeException('Gagal menyimpan gambar.');
        }
        return [
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
            'mime_type' => $mime,
            'size' => $file->getSize(),
        ];
    }

    private function cleanup(string $path): void
    {
        try {
            Storage::disk('local')->deleteDirectory('media-variants/'.hash('sha256', $path));
            if (!Storage::disk('local')->delete($path)) {
                report(new RuntimeException('Gagal membersihkan file media: '.$path));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}