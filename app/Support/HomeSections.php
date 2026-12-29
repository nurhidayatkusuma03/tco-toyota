<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class HomeSections
{
    public static function pages()
    {
        return PublicCache::remember('home.pages', fn () => self::loadPages());
    }
    private static function loadPages()
    {
        if (!Schema::hasColumn('pages', 'placement')) return collect();
        return DB::table('pages')->whereIn('placement', ['home', 'both'])
            ->where('published_at', '<=', now())->orderBy('id')->get()
            ->keyBy(fn ($page) => 'page-'.$page->id);
    }

    public static function hidden(): array
    {
        return PublicCache::remember('home.hidden', fn () => self::loadHidden());
    }
    private static function loadHidden(): array
    {
        if (!Schema::hasTable('builtin_page_layouts')) return [];
        $settings = DB::table('builtin_page_layouts')->where('key','home')->value('settings');
        return json_decode($settings ?? '{}', true)['hidden'] ?? [];
    }

    // One slot per section. Duplicate shortcuts and unrelated links keep their slots.
    private static function slots(array $order, bool $lock = false): array
    {
        $query = DB::table('menus')->whereNull('parent_id')->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id');
        $slots = [];
        foreach (($lock ? $query->lockForUpdate() : $query)->get() as $menu) {
            $key = $menu->page_id ? 'page-'.$menu->page_id : substr($menu->url ?? '', 1);
            if (!$menu->page_id && !str_starts_with($menu->url ?? '', '#')) continue;
            if ($key !== 'home' && in_array($key, $order, true)) $slots[$key] ??= $menu;
        }
        return $slots;
    }

    public static function order(array $saved, array $available): array
    {
        $order = array_values(array_unique(array_merge(['home'], array_intersect($saved, $available), $available)));
        $slots = self::slots($order);
        $keys = array_keys($slots);
        $i = 0;
        foreach ($order as $index => $key) {
            if (isset($slots[$key])) $order[$index] = $keys[$i++];
        }
        return $order;
    }

    public static function syncMenu(array $order): void
    {
        $slots = self::slots($order, true);
        $positions = array_column($slots, 'sort_order');
        $i = 0;
        foreach ($order as $key) {
            if (!isset($slots[$key])) continue;
            $position = $positions[$i++];
            if ($slots[$key]->sort_order != $position) {
                DB::table('menus')->where('id', $slots[$key]->id)
                    ->update(['sort_order'=>$position, 'updated_at'=>now()]);
            }
        }
    }
}
