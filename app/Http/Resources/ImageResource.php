<?php

namespace App\Http\Resources;

use App\Models\Image;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Image */
class ImageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'original_name' => $this->original_name,
            'mime_type' => $this->blob->mime_type,
            'size' => $this->blob->size,
            'original_size' => $this->blob->original_size,
            'width' => $this->blob->width,
            'height' => $this->blob->height,
            'processing' => $this->blob->processed_at === null,
            'download_url' => route('api.v1.images.show', $this->id),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
