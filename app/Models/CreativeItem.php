<?php

namespace App\Models;

use App\Models\Concerns\HasSortOrder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['key', 'title', 'discipline', 'shape', 'media_id', 'sort_order'])]
class CreativeItem extends Model
{
    use HasSortOrder;

    public const SHAPES = ['tall' => 'Tall', 'wide' => 'Wide', 'square' => 'Square'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    /** @return BelongsTo<Media, $this> */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
