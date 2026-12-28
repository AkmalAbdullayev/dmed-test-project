<?php

namespace App\Services\Images;

use Closure;
use Illuminate\Support\Facades\Cache;

class BlobStorage
{
    public function locked(string $hash, Closure $callback): mixed
    {
        return Cache::lock('image-blob:'.$hash, 75)
            ->block(10, $callback);
    }

    public function directory(string $hash): string
    {
        return 'blobs/'.substr($hash, 0, 2).'/'.substr($hash, 2, 2).'/'.$hash;
    }
}
