<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Images\DeleteImage;
use App\Actions\Images\DownloadImage;
use App\Actions\Images\UploadImage;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListImagesRequest;
use App\Http\Requests\StoreImageRequest;
use App\Http\Resources\ImageResource;
use App\Models\Image;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImageController extends Controller
{
    public function index(ListImagesRequest $request): AnonymousResourceCollection
    {
        return ImageResource::collection(
            $request->user()
                ->images()
                ->with('blob')
                ->orderByDesc('id')
                ->cursorPaginate($request->integer('per_page', 20))->withQueryString()
        );
    }

    public function store(StoreImageRequest $request, UploadImage $upload): JsonResponse
    {
        $image = $upload->handle($request->user(), $request->file('image'));

        return (new ImageResource($image))->response()->setStatusCode($image->wasRecentlyCreated ? 201 : 200);
    }

    public function show(Image $image, DownloadImage $download): StreamedResponse
    {
        Gate::authorize('view', $image);

        return $download->handle($image);
    }

    public function destroy(Image $image, DeleteImage $delete): Response
    {
        Gate::authorize('delete', $image);
        $delete->handle($image);

        return response()->noContent();
    }
}
