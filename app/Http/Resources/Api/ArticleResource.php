<?php

namespace App\Http\Resources\Api;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Models\Article;
use App\Support\ArticleBlocks;
use App\Support\ImageRef;
use App\Support\MediaLookup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * frontend/types/travel.ts → TravelStory, frontend/types/note.ts → Note.
 *
 * @mixin Article
 */
class ArticleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $lookup = app(MediaLookup::class);
        $draft = $this->status === ArticleStatus::Draft;

        $data = [
            'slug' => $this->slug,
            'title' => $this->title,
            ...($this->subtitle ? ['subtitle' => $this->subtitle] : []),
            'excerpt' => $this->excerpt,
            'category' => $this->category,
            ...(! $draft && $this->published_at ? ['date' => $this->published_at->toDateString()] : []),
            'readingTime' => $draft ? 'Draft' : ($this->reading_time ?: ArticleBlocks::readingTime($this->blocks)),
            'cover' => ImageRef::make($lookup->get($this->cover_media_id), $this->title),
            'draft' => $draft,
            'blocks' => $this->presentBlocks($lookup),
        ];

        if ($this->type === ArticleType::Travel) {
            $data['destination'] = (string) $this->destination;
            $data['categories'] = $this->travelCategories->pluck('name')->all();
            $data['gallery'] = $this->galleryImages($lookup, $this->title);
            if ($this->featured) {
                $data['featured'] = true;
            }
        } else {
            $data['topic'] = (string) $this->topic;
        }

        return $data;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function presentBlocks(MediaLookup $lookup): array
    {
        return array_map(function (array $block) use ($lookup): array {
            if ($block['type'] !== 'image') {
                return $block;
            }

            return [
                'type' => 'image',
                'image' => ImageRef::make($lookup->get($block['media_id'] ?? null), $block['caption'] ?? $this->title),
                ...(! empty($block['caption']) ? ['caption' => $block['caption']] : []),
            ];
        }, $this->blocks ?? []);
    }
}
