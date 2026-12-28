<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccessoryController
{
    private const KINDS = ['exterior' => 'Eksterior', 'interior' => 'Interior'];
    private const TYPES = ['variant' => 'Varian warna', 'component' => 'Komponen', 'option' => 'Pilihan'];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:150', 'vehicle_id' => 'nullable|integer|exists:vehicles,id',
            'kind' => ['nullable', Rule::in(array_keys(self::KINDS))],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $query = DB::table('accessories')->join('vehicles', 'vehicles.id', '=', 'accessories.vehicle_id')
            ->select('accessories.*', 'vehicles.name as vehicle_name')->orderBy('vehicles.sort_order')->orderBy('accessories.sort_order')->orderBy('accessories.id');
        if (!empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(function ($q) use ($term) {
                $q->where('accessories.title', 'like', $term)->orWhere('accessories.sku', 'like', $term)
                    ->orWhereExists(fn ($sub) => $sub->selectRaw('1')->from('accessory_entries')
                        ->whereColumn('accessory_entries.accessory_id', 'accessories.id')
                        ->where(fn ($entry) => $entry->where('sku', 'like', $term)->orWhere('name', 'like', $term)));
            });
        }
        if (!empty($filters['vehicle_id'])) $query->where('accessories.vehicle_id', $filters['vehicle_id']);
        if (!empty($filters['kind'])) $query->where('accessories.kind', $filters['kind']);
        if (!empty($filters['status'])) $query->where('accessories.is_active', $filters['status'] === 'active');

        return view('admin.accessories.index', [
            'items' => $query->paginate(20)->withQueryString(), 'vehicles' => DB::table('vehicles')->orderBy('sort_order')->get(),
            'kinds' => self::KINDS, 'filters' => $filters,
        ]);
    }

    public function edit(?int $id = null)
    {
        $part = $id === null ? null : $this->part($id);
        return view('admin.accessories.form', [
            'part' => $part, 'vehicles' => DB::table('vehicles')->orderBy('sort_order')->get(), 'kinds' => self::KINDS, 'types' => self::TYPES,
            'media' => DB::table('media')->orderBy('name')->get(['id','name','category']),
            'colors' => $part ? DB::table('vehicle_colors')->where('vehicle_id', $part->vehicle_id)->orderBy('sort_order')->get() : collect(),
            'entries' => $part ? DB::table('accessory_entries')->where('accessory_id', $id)->orderBy('type')->orderBy('sort_order')->orderBy('id')->get() : collect(),
            'colorImages' => $part ? DB::table('accessory_images')->where('accessory_id', $id)->get()->keyBy('vehicle_color_id') : collect(),
        ]);
    }

    public function save(Request $request, ?int $id = null)
    {
        $part = $id === null ? null : $this->part($id);
        $vehicleId = $part ? $part->vehicle_id : $request->validate(['vehicle_id'=>'required|integer|exists:vehicles,id'])['vehicle_id'];
        $rules = [
            'part_key' => ['required','string','max:120','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',Rule::unique('accessories')->where('vehicle_id',$vehicleId)->ignore($id)],
            'title' => 'required|string|max:255', 'kind' => ['required',Rule::in(array_keys(self::KINDS))],
            'sku' => 'nullable|string|max:100', 'price' => 'nullable|integer|min:0|max:999999999999',
            'price_label' => 'nullable|string|max:255', 'source_page' => 'nullable|integer|min:1|max:100000',
            'source_status' => 'nullable|string|max:255', 'description' => 'nullable|string|max:50000',
            'note' => 'nullable|string|max:10000', 'photo_status' => 'nullable|string|max:10000',
            'components_note' => 'nullable|string|max:10000', 'reference_price' => 'nullable|integer|min:0|max:999999999999',
            'reference_name' => 'nullable|string|max:255', 'grades' => 'nullable|string|max:1000',
            'media_id' => 'nullable|integer|exists:media,id', 'is_active' => 'required|boolean', 'sort_order' => 'required|integer|min:0|max:100000',
        ];
        foreach (['front','rear','composite'] as $position) {
            $rules[$position.'_x'] = 'nullable|required_with:'.$position.'_y|numeric|min:0|max:100';
            $rules[$position.'_y'] = 'nullable|required_with:'.$position.'_x|numeric|min:0|max:100';
        }
        $data = $request->validate($rules);
        $grades = array_values(array_unique(array_filter(array_map('trim', explode(',', $data['grades'] ?? '')), fn ($grade) => $grade !== '')));
        if (count($grades)>50 || collect($grades)->contains(fn ($grade) => mb_strlen($grade)>100)) {
            throw ValidationException::withMessages(['grades'=>'Maksimal 50 grade, masing-masing 100 karakter.']);
        }
        $data['grades'] = json_encode($grades, JSON_THROW_ON_ERROR);
        $positions = json_decode($part->positions ?? '[]', true) ?? [];
        foreach (['front','rear','composite'] as $position) {
            $x = $data[$position.'_x'] ?? null; $y = $data[$position.'_y'] ?? null;
            if ($x !== null && $y !== null) $positions[$position] = [(float)$x,(float)$y];
            else unset($positions[$position]);
            unset($data[$position.'_x'], $data[$position.'_y']);
        }
        $data['positions'] = json_encode($positions, JSON_THROW_ON_ERROR);
        $data['updated_at'] = now();
        if ($part) {
            DB::table('accessories')->where('id',$id)->update($data);
        } else {
            $id = DB::table('accessories')->insertGetId($data + ['vehicle_id'=>$vehicleId,'created_at'=>now()]);
        }
        return redirect()->route('admin.accessories.edit',$id)->with('status','Aksesori berhasil disimpan.');
    }

    public function destroy(int $id)
    {
        abort_unless(DB::table('accessories')->where('id',$id)->delete(),404);
        return redirect()->route('admin.accessories.index')->with('status','Aksesori berhasil dihapus. Media tetap tersimpan.');
    }

    public function saveEntry(Request $request, int $id, ?int $entryId = null)
    {
        $part = $this->part($id);
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'vehicle_color_id' => ['nullable','required_if:type,variant','integer',Rule::exists('vehicle_colors','id')->where('vehicle_id',$part->vehicle_id)],
            'name' => 'required|string|max:255','sku'=>'nullable|string|max:100','price'=>'nullable|integer|min:0|max:999999999999',
            'price_label'=>'nullable|string|max:255','source_page'=>'nullable|integer|min:1|max:100000','sort_order'=>'required|integer|min:0|max:100000',
        ]);
        if ($data['type'] !== 'variant') $data['vehicle_color_id'] = null;
        $data['updated_at'] = now();
        if ($entryId === null) {
            DB::table('accessory_entries')->insert($data + ['accessory_id'=>$id,'created_at'=>now()]);
        } else {
            $query = DB::table('accessory_entries')->where('accessory_id',$id)->where('id',$entryId);
            abort_unless($query->exists(),404);
            $query->update($data);
        }
        return redirect()->route('admin.accessories.edit',$id)->with('status','Rincian SKU berhasil disimpan.');
    }

    public function destroyEntry(int $id, int $entryId)
    {
        abort_unless(DB::table('accessory_entries')->where('accessory_id',$id)->where('id',$entryId)->delete(),404);
        return redirect()->route('admin.accessories.edit',$id)->with('status','Rincian SKU berhasil dihapus.');
    }

    public function saveImage(Request $request, int $id)
    {
        $part = $this->part($id);
        $data = $request->validate([
            'vehicle_color_id'=>['required','integer',Rule::exists('vehicle_colors','id')->where('vehicle_id',$part->vehicle_id)],
            'media_id'=>'nullable|integer|exists:media,id',
        ]);
        $key = ['accessory_id'=>$id,'vehicle_color_id'=>$data['vehicle_color_id']];
        if (empty($data['media_id'])) {
            DB::table('accessory_images')->where($key)->delete();
        } else {
            DB::table('accessory_images')->upsert([$key + ['media_id'=>$data['media_id'],'created_at'=>now(),'updated_at'=>now()]], ['accessory_id','vehicle_color_id'], ['media_id','updated_at']);
        }
        return redirect()->route('admin.accessories.edit',$id)->with('status','Foto warna berhasil diperbarui.');
    }

    private function part(int $id): object
    {
        $part = DB::table('accessories')->find($id);
        abort_unless($part,404);
        return $part;
    }
}
