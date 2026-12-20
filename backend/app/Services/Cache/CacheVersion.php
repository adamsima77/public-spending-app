<?php

declare(strict_types=1);

namespace App\Services\Cache;

use Illuminate\Support\Facades\Cache;

class CacheVersion
{
    public function current(): string
    {
        return (string) Cache::get('data:version', 1);
    }
}
