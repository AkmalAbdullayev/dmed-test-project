<?php

namespace App\Jobs;

use App\Models\ImageBlob;
use App\Services\Images\BlobStorage;
use App\Services\Images\ImageOptimizer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class OptimizeImage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(public int $blobId) {}

    public function handle(BlobStorage $storage, ImageOptimizer $optimizer): void
    {
        $blob = ImageBlob::find($this->blobId);
        if ($blob === null) {
            return;
        }

        $storage->locked($blob->hash, function () use ($storage, $optimizer): void {
            $blob = ImageBlob::find($this->blobId);
            if ($blob === null || ! $blob->images()->exists()) {
                return;
            }

            $this->optimize($blob, $storage->directory($blob->hash), $optimizer);
        });
    }

    private function optimize(ImageBlob $blob, string $directory, ImageOptimizer $optimizer): void
    {
        $disk = Storage::disk($blob->disk);
        if ($blob->processed_at !== null) {
            if ($blob->mime_type === 'image/webp') {
                if (! $disk->delete($directory.'/source')) {
                    throw new RuntimeException('Unable to delete original image.');
                }
            }

            return;
        }
        $sourcePath = $disk->path($blob->path);
        clearstatcache(true, $sourcePath);
        if (! is_readable($sourcePath) || filesize($sourcePath) !== (int) $blob->size) {
            throw new RuntimeException('Unable to read the complete image for optimization.');
        }

        $oldPath = $blob->path;
        $path = $directory.'/optimized.webp';
        $outputPath = $disk->path($path);

        try {
            $dimensions = $optimizer->encode($sourcePath, $outputPath, $blob->mime_type);
            clearstatcache(true, $outputPath);
            $size = filesize($outputPath);
            if ($size === false || $size === 0) {
                throw new RuntimeException('Encoded image is empty.');
            }

            if ($size >= $blob->size) {
                if (! $disk->delete($path)) {
                    throw new RuntimeException('Unable to delete unused WebP image.');
                }
                $blob->update(['processed_at' => now()]);

                return;
            }

            if (! $disk->setVisibility($path, 'private')) {
                throw new RuntimeException('Unable to make optimized image private.');
            }
            $blob->update([
                'path' => $path,
                'mime_type' => 'image/webp',
                'size' => $size,
                ...$dimensions,
                'processed_at' => now(),
            ]);
        } catch (Throwable $exception) {
            rescue(fn () => $disk->delete($path));

            throw $exception;
        }

        if (! $disk->delete($oldPath)) {
            throw new RuntimeException('Unable to delete original image.');
        }
    }
}
