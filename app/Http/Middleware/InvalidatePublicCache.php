<?php
namespace App\Http\Middleware;

use App\Support\PublicCache;
use Closure;
use Illuminate\Http\Request;

final class InvalidatePublicCache
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if (!$request->isMethodSafe() && $response->getStatusCode() < 400
            && !$request->routeIs('admin.builtin.preview', 'admin.cms.page.preview')) {
            PublicCache::invalidate();
        }
        return $response;
    }
}
