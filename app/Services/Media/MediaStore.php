<?php

namespace App\Services\Media;

use App\Exceptions\MediaInUseException;
use App\Models\Media;
use App\Support\UploadLimit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Symfony\Component\Mime\MimeTypes;

class MediaStore
{
    private const RASTER = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif'];

    /** Formats that are safe to resize and re-encode (animated GIF and AVIF are stored untouched). */
    private const RESIZABLE = ['image/jpeg', 'image/png', 'image/webp'];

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
            $this->allowMemoryForDecoding();

            $image = $this->images->read($binary); // auto-orients from EXIF
            $maxEdge = (int) config('portfolio.media.max_edge');
            $resized = false;

            // Heavy originals (phone and camera photos) are scaled down so storage and page weight stay sane.
            if (in_array($mime, self::RESIZABLE, true) && max($image->width(), $image->height()) > $maxEdge) {
                $image->scaleDown(width: $maxEdge, height: $maxEdge);
                $resized = true;
            }

            $width = $image->width();
            $height = $image->height();

            // Re-encode JPEG/WebP so EXIF (including GPS) is not published.
            if ($mime === 'image/jpeg') {
                $binary = (string) $image->toJpeg(quality: 90);
            } elseif ($mime === 'image/png' && $resized) {
                $binary = (string) $image->toPng();
            } elseif ($mime === 'image/webp' && ($resized || $this->webpHasMetadata($binary))) {
                // Metadata-free WebP (e.g. already compressed in the browser) is kept untouched.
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
     * Decoding a large photo takes far more memory than its file size (a 48 MP image needs ~200 MB),
     * so lift a low memory_limit while the image is processed.
     */
    private function allowMemoryForDecoding(): void
    {
        if (UploadLimit::toBytes((string) ini_get('memory_limit')) < 512 * 1048576) {
            ini_set('memory_limit', '512M');
        }
    }

    /**
     * Whether a WebP binary carries an EXIF or XMP chunk in its RIFF container.
     *
     * Returns true when the structure cannot be parsed, so callers fall back to re-encoding.
     */
    private function webpHasMetadata(string $binary): bool
    {
        $length = strlen($binary);

        if ($length < 12 || ! str_starts_with($binary, 'RIFF') || substr($binary, 8, 4) !== 'WEBP') {
            return true;
        }

        $offset = 12;

        while ($offset < $length) {
            if ($offset + 8 > $length) {
                return true;
            }

            $fourcc = substr($binary, $offset, 4);

            if ($fourcc === 'EXIF' || $fourcc === 'XMP ') {
                return true;
            }

            /** @var array{size: int} $unpacked */
            $unpacked = unpack('Vsize', $binary, $offset + 4);
            $size = $unpacked['size'];
            $next = $offset + 8 + $size + ($size % 2);

            if ($offset + 8 + $size > $length) {
                return true;
            }

            $offset = $next;
        }

        return false;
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
