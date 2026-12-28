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

        return view('admin.media', [
            'items' => $query->paginate(18)->withQueryString(),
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
        $paths = [];
        try {
            DB::transaction(function () use ($data, &$paths) {
                foreach ($data['files'] as $file) {
                    $record = $this->putImage($file);
                    $paths[] = $record['path'];
                    DB::table('media')->insert($record + [
                        'name' => Str::limit(pathinfo($record['original_name'], PATHINFO_FILENAME), 255, ''),
                        'category' => $data['category'],
                        'alt_text' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
        } catch (Throwable $exception) {
            foreach ($paths as $path) {
                $this->cleanup($path);
            }
            throw $exception;
        }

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

    public function destroy(int $id)
    {
        $path = DB::transaction(function () use ($id) {
            $item = DB::table('media')->where('id', $id)->lockForUpdate()->first();
            abort_unless($item, 404);
            if (DB::table('pages')->where('media_id', $id)->exists() || DB::table('page_block_media')->where('media_id',$id)->exists() || DB::table('builtin_page_layouts')->where('hero_media_id',$id)->exists()) {
                throw ValidationException::withMessages(['media' => 'Gambar masih digunakan oleh halaman. Lepaskan gambar dari halaman terlebih dahulu.']);
            }
            $usedByVehicle = DB::table('vehicles')->where(function ($query) use ($id) {
                $query->where('poster_media_id', $id)->orWhere('front_media_id', $id)
                    ->orWhere('rear_media_id', $id)->orWhere('hero_media_id', $id);
            })->exists();
            $usedByColor = DB::table('vehicle_colors')->where(fn ($query) => $query->where('front_media_id', $id)->orWhere('rear_media_id', $id))->exists();
            if ($usedByVehicle || $usedByColor) {
                throw ValidationException::withMessages(['media' => 'Gambar masih digunakan oleh unit kendaraan atau warna. Lepaskan gambar terlebih dahulu.']);
            }
            if (DB::table('accessories')->where('media_id', $id)->exists() || DB::table('accessory_images')->where('media_id', $id)->exists()) {
                throw ValidationException::withMessages(['media' => 'Gambar masih digunakan oleh aksesori. Lepaskan gambar terlebih dahulu.']);
            }
            if (DB::table('merchandise_products')->where('media_id',$id)->exists() ||
                DB::table('merchandise_groups')->where(fn ($q)=>$q->where('media_id',$id)->orWhere('model_media_id',$id))->exists()) {
                throw ValidationException::withMessages(['media'=>'Gambar masih digunakan oleh merchandise. Lepaskan gambar terlebih dahulu.']);
            }
            DB::table('media')->where('id', $id)->delete();
            return $item->path;
        });
        $this->cleanup($path);
        return redirect()->route('admin.media.index')->with('status', 'Media berhasil dihapus.');
    }

    public function show(int $id)
    {
        $item = DB::table('media')->find($id);
        abort_unless($item && Storage::disk('local')->exists($item->path), 404);
        return Storage::disk('local')->response($item->path, null, [
            'Content-Type' => $item->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, no-cache',
        ]);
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
            if (!Storage::disk('local')->delete($path)) {
                report(new RuntimeException('Gagal membersihkan file media: '.$path));
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}