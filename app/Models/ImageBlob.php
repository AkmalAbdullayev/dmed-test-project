<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['hash', 'disk', 'path', 'mime_type', 'original_size', 'size', 'width', 'height', 'processed_at'])]
class ImageBlob extends Model
{
    public function images(): HasMany
    {
        return $this->hasMany(Image::class);
    }

    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }
}
