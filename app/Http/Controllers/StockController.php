<?php

namespace App\Http\Controllers;

use App\Support\WorkshopStock;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockController
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'kind'=>'sometimes|in:part,merch,history', 'branch'=>'sometimes|integer|min:1',
            'q'=>'nullable|string|max:120', 'state'=>'nullable|in:low,empty,new,ready',
            'page'=>'sometimes|integer|min:1|max:100000',
        ]);
        $kind = $filters['kind'] ?? 'part';
        $branches = DB::table('stock_branches')->orderBy('name')->get();
        $branch = $branches->firstWhere('id', $filters['branch'] ?? $branches->first()?->id);
        abort_if(isset($filters['branch']) && !$branch, 404);
        $id = $branch?->id;
        $term = $filters['q'] ?? '';
        $counts = ['ready'=>0, 'low'=>0, 'empty'=>0, 'new'=>0];
        if ($kind === 'history') {
            $items = DB::table('stock_movements as m')->join('stock_balances as b','b.id','=','m.balance_id')
                ->leftJoin('users as u','u.id','=','m.user_id')->where('b.branch_id',$id)
                ->select('m.*','b.item','u.name as operator')->orderByDesc('m.id')->paginate(20)->withQueryString();
        } else {
            $balances = DB::table('stock_balances')->where('branch_id',$id)->get()->keyBy('item');
            $list = [];
            foreach (WorkshopStock::products($kind) as $key=>$name) {
                if ($term !== '' && mb_stripos("$name $key", $term) === false) continue;
                $row = $balances->get($key);
                $state = !$row ? 'new' : (!$row->qty ? 'empty' : ($row->qty <= $row->minimum ? 'low' : 'ready'));
                $counts[$state]++;
                if (!empty($filters['state']) && $state !== $filters['state']) continue;
                $list[] = compact('key','name','row','state');
            }
            $page = (int)($filters['page'] ?? 1);
            $items = (new LengthAwarePaginator(array_slice($list,($page-1)*20,20),count($list),20,$page,
                ['path'=>$request->url()]))->withQueryString();
        }
        return view('admin.stock',compact('branches','branch','kind','items','counts','term'));
    }

    public function branch(Request $request)
    {
        $data = $request->validate(['name'=>'required|string|max:100|unique:stock_branches,name']);
        $id = DB::table('stock_branches')->insertGetId($data);
        return redirect()->route('admin.stock.index',['branch'=>$id])->with('status','Cabang ditambahkan.');
    }

    public function opening(Request $request)
    {
        $data = $request->validate([
            'branch'=>'required|integer|exists:stock_branches,id',
            'kind'=>'required|in:part,merch', 'rows'=>'required|string|max:60000',
        ]);
        $products = WorkshopStock::products($data['kind']);
        $lines = preg_split('/\R/u', trim($data['rows']));
        if (count($lines) > 500) {
            throw ValidationException::withMessages(['rows'=>'Maksimal 500 baris per impor.']);
        }
        $entries = [];
        foreach ($lines as $i=>$line) {
            $cells = array_map('trim',explode("\t",$line));
            $key = $data['kind'].':sku:'.mb_strtoupper($cells[0]);
            if (count($cells)!==2 || !isset($products[$key]) || isset($entries[$key])
                || !ctype_digit($cells[1]) || (float)$cells[1] > 1000000000) {
                throw ValidationException::withMessages(['rows'=>'Periksa baris '.($i+1).'. Pastikan SKU dikenal, unik, dan jumlahnya bilangan bulat positif atau nol.']);
            }
            $entries[$key] = (int)$cells[1];
        }
        DB::transaction(function () use ($request,$data,$entries,$products) {
            DB::table('stock_branches')->where('id',$data['branch'])->lockForUpdate()->first();
            $existing = DB::table('stock_balances')->where('branch_id',$data['branch'])
                ->whereIn('item',array_keys($entries))->value('item');
            if ($existing !== null) {
                throw ValidationException::withMessages(['rows'=>'SKU '.explode(':',$existing,3)[2].' sudah memiliki saldo. Tidak ada baris yang diimpor.']);
            }
            foreach ($entries as $item=>$qty) {
                $this->record($data+['item'=>$item,'qty'=>$qty,'minimum'=>2,'revision'=>0,
                    'action'=>'awal','note'=>'Impor stok awal'],$products[$item],$request->user()->id);
            }
        },3);
        return back()->with('status',count($entries).' saldo awal tersimpan.');
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'branch'=>'required|integer|exists:stock_branches,id', 'kind'=>'required|in:part,merch',
            'item'=>'required|string|max:130', 'revision'=>'required|integer|min:0',
            'action'=>'required|in:awal,masuk,keluar,koreksi',
            'qty'=>'required|integer|min:0|max:1000000000', 'minimum'=>'required|integer|min:0|max:1000000000',
            'note'=>'nullable|required_if:action,koreksi|string|max:255',
        ]);
        $product = WorkshopStock::products($data['kind'])[$data['item']] ?? null;
        abort_if($product === null, 404);
        DB::transaction(function () use ($data,$request,$product) {
            // Serialize even the first entry, when no balance exists yet.
            DB::table('stock_branches')->where('id',$data['branch'])->lockForUpdate()->first();
            $this->record($data,$product,$request->user()->id);
        },3);
        return back()->with('status','Stok diperbarui dan mutasi tercatat.');
    }

    // The caller holds the branch lock for the entire transaction.
    private function record(array $data, string $product, int $userId): void
    {
        $key = ['branch_id'=>$data['branch'],'item'=>$data['item']];
        $row = DB::table('stock_balances')->where($key)->lockForUpdate()->first();
        $action = $data['action'];
        if ((int)($row->revision ?? 0) !== (int)$data['revision'] || (!$row) !== ($action === 'awal')) {
            throw ValidationException::withMessages(['item'=>'Stok sudah berubah. Periksa saldo terbaru dan ulangi.']);
        }
        $before = (int)($row->qty ?? 0);
        $qty = (int)$data['qty'];
        $after = match ($action) {
            'masuk'=>$before+$qty, 'keluar'=>$before-$qty, default=>$qty,
        };
        if ($after < 0 || $after > 1000000000 || (!$qty && in_array($action,['masuk','keluar'],true))) {
            throw ValidationException::withMessages(['qty'=>'Jumlah tidak valid atau melebihi stok tersedia.']);
        }
        $values = ['qty'=>$after,'minimum'=>$data['minimum'],'revision'=>$data['revision']+1];
        if ($row) {
            $id = $row->id;
            DB::table('stock_balances')->where('id',$id)->update($values);
        } else {
            $id = DB::table('stock_balances')->insertGetId($key+$values);
        }
        DB::table('stock_movements')->insert([
            'balance_id'=>$id,'user_id'=>$userId,'product'=>$product,
            'action'=>$action,'delta'=>$after-$before,'remaining'=>$after,
            'note'=>$data['note'] ?? null,'created_at'=>now(),
        ]);
    }
}
