<?php

namespace App\Services\Media;

use App\Models\Article;
use App\Models\CreativeItem;
use App\Models\GalleryItem;
use App\Models\Media;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Models\TravelPhoto;
use App\Support\ArticleBlocks;

/**
 * Every place a media item is referenced, so shared files are never deleted while in use.
 */
class MediaUsage
{
    /**
     * @return list<array{type: string, id: int, label: string}>
     */
    public function find(Media $media): array
    {
        $id = $media->id;
        $usages = [];
        $add = function (string $type, int $ownerId, string $label) use (&$usages) {
            $usages[] = ['type' => $type, 'id' => $ownerId, 'label' => $label];
        };

        Project::query()->where('cover_media_id', $id)->get()->each(fn (Project $p) => $add('project', $p->id, $p->title));
        CreativeItem::query()->where('media_id', $id)->get()->each(fn (CreativeItem $c) => $add('creative_item', $c->id, $c->title));
        TravelPhoto::query()->where('media_id', $id)->get()->each(fn (TravelPhoto $t) => $add('travel_photo', $t->id, $t->theme));
        Article::query()->where('cover_media_id', $id)->get()->each(fn (Article $a) => $add('article', $a->id, $a->title));
        GalleryItem::query()->where('media_id', $id)->with('galleryable')->get()->each(function (GalleryItem $item) use ($add) {
            $owner = $item->galleryable;

            if ($owner instanceof TravelPhoto) {
                $add('travel_photo', $owner->id, $owner->theme);
            } elseif ($owner instanceof Article) {
                $add('article', $owner->id, $owner->title);
            }
        });

        // Image blocks live inside JSON; scan in PHP so it works the same on MySQL and SQLite.
        Article::query()->whereNotNull('blocks')->get(['id', 'title', 'blocks'])
            ->filter(fn (Article $a) => in_array($id, ArticleBlocks::mediaIds($a->blocks), true))
            ->each(fn (Article $a) => $add('article', $a->id, $a->title));

        SiteSetting::query()->where('key', 'like', '%media_id')->get()
            ->filter(fn (SiteSetting $s) => is_numeric($s->value) && (int) $s->value === $id)
            ->each(fn (SiteSetting $s) => $add('setting', $s->id, $s->key));

        return $usages;
    }
}
