<?php

namespace App\Models;

use App\Models\Concerns\HasGallery;
use App\Models\Concerns\HasSortOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['key', 'theme', 'aspect', 'media_id', 'sort_order'])]
class TravelPhoto extends Model
{
    use HasGallery, HasSortOrder;

    public const ASPECTS = ['portrait' => 'Portrait', 'landscape' => 'Landscape'];

    /** @return BelongsTo<Media, $this> */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
