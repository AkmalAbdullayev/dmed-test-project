<?php

namespace App\Actions\Images;

use App\Models\Image;
use App\Models\ImageBlob;
use App\Services\Images\BlobStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class DeleteImage
{
    public function __construct(private BlobStorage $storage) {}

    public function handle(Image $image): void
    {
        $blob = $image->blob;
        if ($blob === null) {
            return;
        }

        $this->storage->locked($blob->hash, function () use ($image): void {
            $unusedBlob = DB::transaction(function () use ($image): ?ImageBlob {
                $current = Image::find($image->id);
                if ($current === null) {
                    return null;
                }

                $blob = $current->blob;
                $current->delete();
                if ($blob->images()->exists()) {
                    return null;
                }

                $blob->delete();

                return $blob;
            });

            if ($unusedBlob !== null && ! Storage::disk($unusedBlob->disk)->deleteDirectory($this->storage->directory($unusedBlob->hash))) {
                throw new RuntimeException('Unable to delete unused image files.');
            }
        });
    }
}
