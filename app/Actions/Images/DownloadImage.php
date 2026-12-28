<?php

namespace App\Actions\Images;

use App\Models\Image;
use App\Services\Images\BlobStorage;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadImage
{
    public function __construct(private BlobStorage $storage)
    {
    }

    public function handle(Image $image): StreamedResponse
    {
        $hash = $image->blob?->hash ?? abort(404);

        return $this->storage->locked($hash, function () use ($image): StreamedResponse {
            $blob = $image->refresh()->blob;
            $stream = Storage::disk($blob->disk)->readStream($blob->path);
            abort_unless(is_resource($stream), 404);
            $extension = match ($blob->mime_type) {
                'image/webp' => 'webp',
                'image/png' => 'png',
                default => 'jpg',
            };

            return response()->streamDownload(function () use ($stream): void {
                try {
                    fpassthru($stream);
                } finally {
                    fclose($stream);
                }
            }, 'image-' . $image->id . '.' . $extension, [
                'Content-Type' => $blob->mime_type,
                'Content-Length' => (string) $blob->size,
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        });
    }
}
