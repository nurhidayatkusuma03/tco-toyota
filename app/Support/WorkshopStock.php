<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class WorkshopStock
{
    // One SKU may appear on several vehicles. Keep one balance per branch.
    public static function products(string $kind): array
    {
        $items = [];
        $merch = $kind === 'merch';
        $parents = DB::table($merch ? 'merchandise_products' : 'accessories')
            ->where('is_active', true)->orderBy('id')->get();
        $foreign = $merch ? 'merchandise_product_id' : 'accessory_id';
        $entries = DB::table($merch ? 'merchandise_skus' : 'accessory_entries')
            ->whereIn($foreign, $parents->pluck('id'))->orderBy('id')->get()->groupBy($foreign);
        foreach ($parents as $parent) {
            $title = $merch ? $parent->name : $parent->title;
            $rows = $entries->get($parent->id, collect());
            if ($rows->isEmpty()) {
                $sku = trim($parent->sku ?? '');
                $key = $sku === '' ? "$kind:id:$parent->id" : "$kind:sku:".mb_strtoupper($sku);
                $items[$key] ??= $title;
            }
            foreach ($rows as $row) {
                $sku = trim($row->sku ?? '');
                $key = $sku === '' ? "$kind:entry:$row->id" : "$kind:sku:".mb_strtoupper($sku);
                $label = $merch ? $row->label : $row->name;
                $items[$key] ??= $label && $label !== $title ? "$title · $label" : $title;
            }
        }
        natcasesort($items);
        return $items;
    }

    public static function snapshot(string $kind, ?int $branch = null): array
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('stock_balances')) {
            return [collect(), collect()];
        }
        $branches = DB::table('stock_branches')->orderBy('name')->get();
        $balances = DB::table('stock_balances')->where('item', 'like', $kind.':%')
            ->when($branch, fn ($query) => $query->where('branch_id', $branch))
            ->get(['branch_id', 'item', 'qty', 'minimum'])->groupBy('branch_id')
            ->map(fn ($rows) => $rows->mapWithKeys(fn ($r) => [$r->item => [(int)$r->qty, (int)$r->minimum]]));
        return [$branches, $balances];
    }
}
