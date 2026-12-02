<?php

namespace App\Modules\Asset\Http\Controllers\Concerns;

use App\Modules\Asset\Models\Asset;
use Closure;
use Illuminate\Support\Facades\DB;

trait LocksAsset
{
    // Serializes payment writes per asset so two concurrent saves can't both pass the overpayment check
    protected function withAssetLock($assetId, Closure $callback)
    {
        return DB::transaction(function () use ($assetId, $callback) {
            Asset::whereKey($assetId)->lockForUpdate()->first();

            return $callback();
        });
    }
}
