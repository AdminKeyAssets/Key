<?php

namespace App\Utilities;

use HTMLPurifier;
use HTMLPurifier_Config;

class SafeHtml
{
    public static function purify(string $html): string
    {
        static $purifier;

        if (! $purifier) {
            $config = HTMLPurifier_Config::createDefault();
            $config->set('Cache.SerializerPath', storage_path('framework/cache'));
            $config->set('HTML.TargetBlank', true);
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
            $purifier = new HTMLPurifier($config);
        }

        return $purifier->purify($html);
    }
}
