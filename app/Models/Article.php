<?php

namespace App\Models;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Models\Concerns\HasGallery;
use App\Models\Concerns\HasSortOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'type', 'slug', 'title', 'subtitle', 'excerpt', 'category', 'topic', 'destination', 'featured',
    'cover_media_id', 'status', 'published_at', 'reading_time', 'blocks', 'sort_order',
])]
class Article extends Model
{
    use HasGallery, HasSortOrder;

    protected $attributes = ['status' => 'draft', 'featured' => false];

    protected function casts(): array
    {
        return [
            'type' => ArticleType::class,
            'status' => ArticleStatus::class,
            'featured' => 'boolean',
            'published_at' => 'datetime',
            'blocks' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<Media, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    /** @return BelongsToMany<TravelCategory, $this> */
    public function travelCategories(): BelongsToMany
    {
        return $this->belongsToMany(TravelCategory::class)->orderBy('travel_categories.sort_order');
    }
}
