<?php

namespace Tests;

use App\Modules\Admin\Models\Setting;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function enableFeature(string $feature): void
    {
        Cache::forever(Setting::CACHE_KEY, [$feature . '_enabled' => '1']);
    }
}
