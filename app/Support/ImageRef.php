<?php

namespace App\Support;

use App\Models\Media;

/**
 * The frontend's ImageRef shape ({src, alt, label?}, frontend/types/common.ts).
 */
final class ImageRef
{
    public const PLACEHOLDER_LABEL = 'Upload an image in the admin';

    /**
     * @return array{src: string|null, alt: string, label?: string}
     */
    public static function make(?Media $media, string $fallbackAlt, string $variant = 'lg'): array
    {
        if ($media === null || $media->trashed()) {
            return ['src' => null, 'alt' => $fallbackAlt, 'label' => self::PLACEHOLDER_LABEL];
        }

        return ['src' => $media->url($variant), 'alt' => $media->alt ?: $fallbackAlt];
    }

    /**
     * Like make(), plus the thumbnail and medium URLs the frontend uses for grids and the lightbox strip.
     *
     * @return array{src: string|null, alt: string, label?: string, thumb?: string, medium?: string}
     */
    public static function withSizes(?Media $media, string $fallbackAlt): array
    {
        $ref = self::make($media, $fallbackAlt);

        if ($media === null || $media->trashed()) {
            return $ref;
        }

        return [...$ref, 'thumb' => $media->url('thumb'), 'medium' => $media->url('md')];
    }
}
