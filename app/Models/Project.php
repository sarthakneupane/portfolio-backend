<?php

namespace App\Models;

use App\Models\Concerns\HasSortOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['slug', 'title', 'category', 'description', 'highlights', 'tech', 'href', 'cover_media_id', 'sort_order', 'is_visible'])]
class Project extends Model
{
    use HasSortOrder;

    protected $attributes = ['is_visible' => true];

    protected function casts(): array
    {
        return ['highlights' => 'array', 'tech' => 'array', 'is_visible' => 'boolean', 'sort_order' => 'integer'];
    }

    /** @return BelongsTo<Media, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }
}
