<?php

namespace App\Http\Middleware;

use App\Modules\Admin\Models\Setting;
use Closure;
use Illuminate\Http\Request;

class EnsureFeatureEnabled
{
    public function handle(Request $request, Closure $next, string $feature)
    {
        abort_unless(Setting::isEnabled($feature), 404);

        return $next($request);
    }
}
