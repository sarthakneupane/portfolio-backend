<?php

namespace App\Models\Concerns;

use App\Models\GalleryItem;
use App\Services\FrontendRevalidator;
use App\Support\FrontendTags;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * An ordered list of extra images (the gallery) owned by a travel photo or travel story.
 */
trait HasGallery
{
    public static function bootHasGallery(): void
    {
        static::deleting(function ($model) {
            $model->gallery()->reorder()->delete();
        });
    }

    /** @return MorphMany<GalleryItem, $this> */
    public function gallery(): MorphMany
    {
        return $this->morphMany(GalleryItem::class, 'galleryable')->orderBy('sort_order')->orderBy('id');
    }

    /** @return list<int> */
    public function galleryMediaIds(): array
    {
        return $this->gallery->pluck('media_id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /**
     * Replace the gallery with these media ids, in this order (duplicates collapse).
     *
     * @param  list<int|string>  $mediaIds
     */
    public function syncGallery(array $mediaIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $mediaIds)));

        $this->gallery()->reorder()->whereNotIn('media_id', $ids)->delete();

        foreach ($ids as $position => $mediaId) {
            $this->gallery()->updateOrCreate(['media_id' => $mediaId], ['sort_order' => $position]);
        }

        $this->unsetRelation('gallery');
        app(FrontendRevalidator::class)->queue(...FrontendTags::forModel(static::class));
    }
}
