<?php

namespace App\Support;

use App\Http\Resources\Admin\MediaResource;
use App\Models\Media;
use Closure;

/**
 * Reads, validates and previews the `gallery_media_ids` admin field (a JSON list of media ids).
 */
final class GalleryField
{
    public const MAX = 40;

    /**
     * @return list<int>
     */
    public static function parse(mixed $value): array
    {
        $decoded = is_string($value) ? json_decode($value, true) : $value;

        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', array_filter($decoded, 'is_numeric'))));
    }

    /**
     * A strictly integer id: an int, or a string of digits only.
     */
    private static function isId(mixed $value): bool
    {
        return is_int($value) || (is_string($value) && ctype_digit($value));
    }

    /**
     * @param  list<int>  $ids
     * @return list<array<string, mixed>>
     */
    public static function previews(array $ids): array
    {
        $media = Media::query()->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)
            ->map(fn (int $id) => $media->get($id))
            ->filter()
            ->map(fn (Media $item) => (new MediaResource($item))->resolve())
            ->values()
            ->all();
    }

    /**
     * @return list<mixed>
     */
    public static function rules(): array
    {
        return ['bail', 'nullable', 'string', function (string $attribute, mixed $value, Closure $fail): void {
            $decoded = is_string($value) ? json_decode($value, true) : null;

            if (! is_array($decoded) || ! array_is_list($decoded) || count(array_filter($decoded, self::isId(...))) !== count($decoded)) {
                $fail('The gallery could not be read. Reload the page and try again.');

                return;
            }

            $ids = self::parse($decoded);

            if (count($ids) > self::MAX) {
                $fail('A gallery can hold at most '.self::MAX.' images.');

                return;
            }

            $found = Media::query()->whereIn('id', $ids)->where('mime_type', 'like', 'image/%')->count();

            if ($found !== count($ids)) {
                $fail('One or more gallery images no longer exist or are not images.');
            }
        }];
    }
}
