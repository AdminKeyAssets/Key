<?php

namespace App\Http\Middleware;

use App\Modules\Asset\Models\Asset;
use Closure;
use Illuminate\Http\Request;

class EnsureAssetAccess
{
    public function handle(Request $request, Closure $next, string $parameter = 'asset')
    {
        // The default "asset" parameter is read from the route only: some requests use an "asset" field as a name filter
        $assetId = $parameter === 'asset'
            ? $request->route('asset')
            : ($request->route($parameter) ?? $request->input($parameter));

        if ($assetId !== null && $assetId !== '') {
            abort_unless(Asset::accessibleBy($request->user())->whereKey($assetId)->exists(), 404);
        }

        return $next($request);
    }
}
