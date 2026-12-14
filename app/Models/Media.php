<?php

namespace App\Models;

use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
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

    /**
     * Library listing: optional name/alt search, optional images-only filter, newest first.
     *
     * @param  Builder<Media>  $query
     */
    #[Scope]
    protected function library(Builder $query, ?string $search = null, ?string $type = null): void
    {
        $query
            ->when($search, fn (Builder $q, string $term) => $q->where(fn (Builder $w) => $w
                ->where('original_name', 'like', "%{$term}%")->orWhere('alt', 'like', "%{$term}%")))
            ->when($type === 'image', fn (Builder $q) => $q->where('mime_type', 'like', 'image/%'))
            ->latest()
            ->orderByDesc('id');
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
    /** Human readable size (B, KB, MB, GB). Avoids Number::fileSize, which needs the intl extension. */
    public function humanSize(int $precision = 1): string
    {
        $bytes = max(0, (int) $this->size_bytes);
        $units = ['B', 'KB', 'MB', 'GB'];
        $power = $bytes > 0 ? min((int) floor(log($bytes, 1024)), count($units) - 1) : 0;
        $value = $bytes / (1024 ** $power);

        return ($power === 0 ? (string) $bytes : rtrim(rtrim(number_format($value, $precision, '.', ''), '0'), '.')).' '.$units[$power];
    }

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
