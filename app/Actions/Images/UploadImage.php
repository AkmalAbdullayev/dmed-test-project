<?php

namespace App\Actions\Images;

use App\Jobs\OptimizeImage;
use App\Models\Image;
use App\Models\ImageBlob;
use App\Models\User;
use App\Services\Images\BlobStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class UploadImage
{
    public function __construct(private BlobStorage $storage) {}

    public function handle(User $user, UploadedFile $file): Image
    {
        $dimensions = $this->readDimensions($file);
        $hash = hash_file('sha256', $file->getPathname());
        if ($hash === false) {
            throw new RuntimeException('Unable to read image.');
        }

        return $this->storage->locked(
            $hash,
            fn (): Image => $this->storeImage($user, $file, $hash, $dimensions),
        );
    }

    /** @return array{width: int, height: int} */
    private function readDimensions(UploadedFile $file): array
    {
        $dimensions = @getimagesize($file->getPathname());
        if ($dimensions === false) {
            throw ValidationException::withMessages([
                'image' => __('images.invalid'),
            ]);
        }

        return ['width' => $dimensions[0], 'height' => $dimensions[1]];
    }

    /** @param array{width: int, height: int} $dimensions */
    private function storeImage(User $user, UploadedFile $file, string $hash, array $dimensions): Image
    {
        $diskName = config('filesystems.images.disk');
        $disk = Storage::disk($diskName);
        $directory = $this->storage->directory($hash);
        $path = $directory.'/source';
        $createdFile = false;

        try {
            return DB::transaction(function () use ($hash, $dimensions, $user, $file, $diskName, $disk, $directory, $path, &$createdFile): Image {
                $blob = ImageBlob::firstOrCreate(['hash' => $hash], [
                    'disk' => $diskName,
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'original_size' => $file->getSize(),
                    'size' => $file->getSize(),
                    ...$dimensions,
                ]);

                if (! $blob->wasRecentlyCreated) {
                    return $this->attachToUser($user, $file, $blob);
                }

                $createdFile = true;
                if ($disk->putFileAs($directory, $file, 'source', 'private') === false) {
                    throw new RuntimeException('Unable to store image.');
                }

                $image = $this->attachToUser($user, $file, $blob);

                OptimizeImage::dispatch($blob->id)
                    ->onConnection('database')
                    ->onQueue('images')
                    ->beforeCommit();

                return $image;
            });
        } catch (Throwable $exception) {
            if ($createdFile) {
                rescue(fn () => $disk->delete($path));
            }

            throw $exception;
        }
    }

    private function attachToUser(User $user, UploadedFile $file, ImageBlob $blob): Image
    {
        $image = $user->images()->firstOrCreate(['image_blob_id' => $blob->id], [
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
        ]);

        return $image->setRelation('blob', $blob);
    }
}
