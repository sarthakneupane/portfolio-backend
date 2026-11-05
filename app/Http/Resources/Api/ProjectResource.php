<?php

namespace App\Http\Resources\Api;

use App\Models\Project;
use App\Support\ImageRef;
use App\Support\MediaLookup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * frontend/types/project.ts → Project. `position` is set by the controller.
 *
 * @mixin Project
 */
class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'index' => str_pad((string) $this->resource->getAttribute('position'), 2, '0', STR_PAD_LEFT),
            'title' => $this->title,
            'category' => $this->category,
            'description' => $this->description,
            'highlights' => $this->highlights ?? [],
            'tech' => $this->tech ?? [],
            'image' => ImageRef::make(app(MediaLookup::class)->get($this->cover_media_id), $this->title),
            ...($this->href ? ['href' => $this->href] : []),
        ];
    }
}
