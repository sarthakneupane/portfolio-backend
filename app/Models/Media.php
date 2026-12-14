<?php

namespace App\Models;

use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Table('media')]
#[Fillable(['uuid', 'disk', 'path', 'original_name', 'mime_type', 'extension', 'size_bytes', 'width', 'height', 'alt', 'variants'])]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (Media $media) {
            $media->uuid ??= (string) Str::uuid();
        });

        static::forceDeleted(function (Media $media) {
            Storage::disk($media->disk)->delete([$media->path, ...array_column($media->variants ?? [], 'path')]);
        });
    }

    protected function casts(): array
    {
        return [
            'variants' => 'array',
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime_type, 'image/');
    }

    /**
     * Public URL of the original, or of a WebP variant. A missing variant (small
     * originals skip the larger sizes) falls back to the widest one available;
     * JSON columns may reorder keys, so the fallback is chosen by width, not position.
     */
    public function url(?string $variant = null): string
    {
        $path = $this->path;
        $variants = $this->variants ?? [];

        if ($variant !== null && $variants !== []) {
            $path = $variants[$variant]['path'] ?? collect($variants)->sortByDesc('width')->first()['path'];
        }

        return Storage::disk($this->disk)->url($path);
    }
}
