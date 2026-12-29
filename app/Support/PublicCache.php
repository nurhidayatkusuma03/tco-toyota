<?php
namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

final class PublicCache
{
    public static function remember(string $key, callable $load): mixed
    {
        if (app()->runningInConsole() || request()->is('admin', 'admin/*')) return $load();
        $generation = Cache::get('tco.public.generation', 'initial');
        $scope = hash('sha256', request()->root());
        return Cache::remember("tco.public.v1.$generation.$scope.$key", 60, $load);
    }

    public static function invalidate(): void
    {
        Cache::forever('tco.public.generation', (string) Str::uuid());
    }
}
