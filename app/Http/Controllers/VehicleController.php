<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VehicleController
{
    public const CATEGORIES = ['LCGC', 'MPV', 'SUV', 'Commercial'];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:150',
            'category' => ['nullable', Rule::in(self::CATEGORIES)],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $query = DB::table('vehicles')->orderBy('sort_order')->orderBy('id');
        if (!empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('slug', 'like', $term));
        }
        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }
        if (!empty($filters['status'])) {
            $query->where('is_active', $filters['status'] === 'active');
        }
        return view('admin.vehicles.index', [
            'items' => $query->paginate(10)->withQueryString(),
            'categories' => self::CATEGORIES,
            'filters' => $filters,
        ]);
    }

    public function edit(?int $id = null)
    {
        $vehicle = $id === null ? null : DB::table('vehicles')->find($id);
        abort_if($id !== null && !$vehicle, 404);
        return view('admin.vehicles.form', [
            'vehicle' => $vehicle,
            'categories' => self::CATEGORIES,
            'media' => DB::table('media')->orderBy('name')->get(['id', 'name', 'category']),
            'colors' => $vehicle ? DB::table('vehicle_colors')->where('vehicle_id', $id)->orderBy('sort_order')->orderBy('id')->get() : collect(),
        ]);
    }

    public function save(Request $request, ?int $id = null)
    {
        if ($id !== null) {
            abort_unless(DB::table('vehicles')->where('id', $id)->exists(), 404);
        }
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => ['required','string','max:100','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('vehicles', 'slug')->ignore($id)],
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'title' => 'nullable|string|max:255',
            'tagline' => 'nullable|string|max:255',
            'source' => 'nullable|string|max:4000',
            'visual_note' => 'nullable|string|max:4000',
            'grades' => 'nullable|string|max:1000',
            'poster_media_id' => 'nullable|integer|exists:media,id',
            'front_media_id' => 'nullable|integer|exists:media,id',
            'rear_media_id' => 'nullable|integer|exists:media,id',
            'hero_media_id' => 'nullable|integer|exists:media,id',
            'hero_composite' => 'required|boolean',
            'is_active' => 'required|boolean',
            'sort_order' => 'required|integer|min:0|max:100000',
        ]);
        $grades = array_values(array_unique(array_filter(array_map('trim', explode(',', $data['grades'] ?? '')), fn ($grade) => $grade !== '')));
        if (count($grades) > 50 || collect($grades)->contains(fn ($grade) => mb_strlen($grade) > 100)) {
            throw ValidationException::withMessages(['grades' => 'Maksimal 50 grade, masing-masing 100 karakter.']);
        }
        $data['grades'] = json_encode($grades, JSON_THROW_ON_ERROR);
        $data['updated_at'] = now();
        if ($id === null) {
            $id = DB::table('vehicles')->insertGetId($data + ['created_at' => now()]);
        } else {
            DB::table('vehicles')->where('id', $id)->update($data);
        }
        return redirect()->route('admin.vehicles.edit', $id)->with('status', 'Unit berhasil disimpan.')->with('vehicle_editor_tab', $request->input('editor_tab') === 'photos' ? 'photos' : 'info');
    }

    public function destroy(int $id)
    {
        if (DB::table('accessories')->where('vehicle_id', $id)->exists()) {
            return back()->withErrors(['vehicle'=>'Unit masih memiliki aksesori. Nonaktifkan unit atau hapus aksesori terlebih dahulu.']);
        }
        abort_unless(DB::table('vehicles')->where('id', $id)->delete(), 404);
        return redirect()->route('admin.vehicles.index')->with('status', 'Unit dan data warnanya berhasil dihapus.');
    }

    public function saveColor(Request $request, int $vehicleId, ?int $colorId = null)
    {
        abort_unless(DB::table('vehicles')->where('id', $vehicleId)->exists(), 404);
        $unique = Rule::unique('vehicle_colors', 'color_key')->where('vehicle_id', $vehicleId);
        if ($colorId !== null) {
            $unique->ignore($colorId);
        }
        $data = $request->validate([
            'color_key' => ['required','string','max:64','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $unique],
            'name' => 'required|string|max:255',
            'hex' => ['required','regex:/^#[0-9a-fA-F]{6}$/'],
            'two_tone' => 'required|boolean',
            'is_default' => 'required|boolean',
            'front_media_id' => 'nullable|integer|exists:media,id',
            'rear_media_id' => 'nullable|integer|exists:media,id',
            'sort_order' => 'required|integer|min:0|max:100000',
        ]);
        DB::transaction(function () use ($vehicleId, $colorId, $data) {
            abort_unless(DB::table('vehicles')->where('id', $vehicleId)->lockForUpdate()->first(), 404);
            $colors = DB::table('vehicle_colors')->where('vehicle_id', $vehicleId);
            if ($colorId !== null) {
                abort_unless((clone $colors)->where('id', $colorId)->exists(), 404);
            }
            $data['updated_at'] = now();
            if ($data['is_default']) {
                (clone $colors)->update(['is_default' => false]);
            }
            if ($colorId === null) {
                DB::table('vehicle_colors')->insert($data + ['vehicle_id' => $vehicleId, 'created_at' => now()]);
            } else {
                (clone $colors)->where('id', $colorId)->update($data);
            }
        });
        return redirect()->route('admin.vehicles.edit', $vehicleId)->with('status', 'Warna berhasil disimpan.')->with('vehicle_editor_tab', 'colors');
    }

    public function destroyColor(int $vehicleId, int $colorId)
    {
        abort_unless(DB::table('vehicle_colors')->where('vehicle_id', $vehicleId)->where('id', $colorId)->exists(), 404);
        if (DB::table('accessory_entries')->where('vehicle_color_id', $colorId)->exists() || DB::table('accessory_images')->where('vehicle_color_id', $colorId)->exists()) {
            return back()->withErrors(['color'=>'Warna masih digunakan oleh aksesori. Lepaskan varian dan foto terkait terlebih dahulu.'])->with('vehicle_editor_tab', 'colors');
        }
        DB::table('vehicle_colors')->where('vehicle_id', $vehicleId)->where('id', $colorId)->delete();
        return redirect()->route('admin.vehicles.edit', $vehicleId)->with('status', 'Warna berhasil dihapus.')->with('vehicle_editor_tab', 'colors');
    }
}
