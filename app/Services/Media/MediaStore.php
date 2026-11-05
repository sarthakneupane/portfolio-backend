<?php

namespace App\Services\Media;

use App\Exceptions\MediaInUseException;
use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Symfony\Component\Mime\MimeTypes;

class MediaStore
{
    private const RASTER = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'];

    public function __construct(
        private readonly ImageManager $images,
        private readonly MediaUsage $usage,
    ) {}

    public function store(UploadedFile $file, ?string $alt = null): Media
    {
        $disk = (string) config('portfolio.media.disk');
        $uuid = (string) Str::uuid();
        // Sniff the real content: neither the client filename nor the reported type is trusted.
        $mimeTypes = new MimeTypes;
        $mime = $mimeTypes->guessMimeType($file->getRealPath()) ?: 'application/octet-stream';
        $allowed = array_values(array_intersect($mimeTypes->getExtensions($mime), config('portfolio.media.extensions')));

        if ($allowed === []) {
            throw new \UnexpectedValueException('Unsupported file type; the content does not match an allowed extension.');
        }

        $extension = $allowed[0];
        $path = 'media/'.now()->format('Y/m')."/{$uuid}.{$extension}";
        $binary = (string) file_get_contents($file->getRealPath());
        $width = $height = null;

        if (in_array($mime, self::RASTER, true)) {
            $image = $this->images->read($binary); // auto-orients from EXIF
            $width = $image->width();
            $height = $image->height();

            // Re-encode JPEG/WebP so EXIF (including GPS) is not published.
            if ($mime === 'image/jpeg') {
                $binary = (string) $image->toJpeg(quality: 90);
            } elseif ($mime === 'image/webp') {
                $binary = (string) $image->toWebp(quality: 90);
            }
        }

        Storage::disk($disk)->put($path, $binary, ['visibility' => 'public']);

        $media = Media::create([
            'uuid' => $uuid,
            'disk' => $disk,
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime_type' => $mime,
            'extension' => $extension,
            'size_bytes' => strlen($binary),
            'width' => $width,
            'height' => $height,
            'alt' => $alt,
        ]);

        if (in_array($mime, self::RASTER, true)) {
            $media->update(['variants' => $this->variants($media, $binary)]);
        }

        return $media;
    }

    public function delete(Media $media): void
    {
        $usages = $this->usage->find($media);

        if ($usages !== []) {
            throw new MediaInUseException($usages);
        }

        $media->delete();
    }

    /**
     * @return array<string, array{path: string, width: int, height: int}>
     */
    private function variants(Media $media, string $binary): array
    {
        $source = $this->images->read($binary);
        $quality = (int) config('portfolio.media.webp_quality');
        $base = preg_replace('/\.[^.\/]+$/', '', $media->path);
        $variants = [];
        $previousWidth = null;

        foreach (config('portfolio.media.variants') as $name => $width) {
            if ($previousWidth !== null && $source->width() <= $previousWidth) {
                break;
            }

            $image = clone $source;
            $image->scaleDown(width: $width);
            $path = "{$base}-{$name}.webp";

            Storage::disk($media->disk)->put($path, (string) $image->toWebp(quality: $quality), ['visibility' => 'public']);
            $variants[$name] = ['path' => $path, 'width' => $image->width(), 'height' => $image->height()];
            $previousWidth = $width;
        }

        return $variants;
    }
}
