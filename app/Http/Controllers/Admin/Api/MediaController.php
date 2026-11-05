<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\MediaResource;
use App\Models\Media;
use App\Services\Media\MediaStore;
use App\Services\Media\MediaUsage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rules\File;

class MediaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $media = Media::query()
            ->when($request->string('search')->trim()->value(), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('original_name', 'like', "%{$term}%")->orWhere('alt', 'like', "%{$term}%")))
            ->when($request->input('type') === 'image', fn ($q) => $q->where('mime_type', 'like', 'image/%'))
            ->latest()
            ->orderByDesc('id')
            ->paginate(24);

        return MediaResource::collection($media);
    }

    public function store(Request $request, MediaStore $store): JsonResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['required', File::types(config('portfolio.media.extensions'))->max(config('portfolio.media.max_upload_kb'))],
            'alt' => ['nullable', 'string', 'max:255'],
        ]);

        $created = collect($request->file('files'))->map(fn ($file) => $store->store($file, $request->input('alt')));

        return MediaResource::collection($created)->response()->setStatusCode(201);
    }

    public function update(Request $request, Media $media): MediaResource
    {
        $media->update($request->validate(['alt' => ['nullable', 'string', 'max:255']]));

        return new MediaResource($media);
    }

    public function destroy(Media $media, MediaStore $store): Response
    {
        $store->delete($media); // MediaInUseException renders 409 with usages

        return response()->noContent();
    }

    public function usages(Media $media, MediaUsage $usage): JsonResponse
    {
        return response()->json(['data' => $usage->find($media)]);
    }
}
