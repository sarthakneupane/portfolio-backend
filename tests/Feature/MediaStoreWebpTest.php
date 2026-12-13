<?php

use App\Services\Media\MediaStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;

beforeEach(function (): void {
    Storage::fake('public');
    config(['portfolio.media.disk' => 'public']);
});

/**
 * Build a small, low-quality WebP binary.
 */
function cleanWebpBinary(): string
{
    return (string) app(ImageManager::class)->create(800, 600)->fill('#336699')->toWebp(quality: 40);
}

/**
 * Append a RIFF chunk to a WebP binary and fix the RIFF size field.
 */
function webpWithChunk(string $binary, string $fourcc, string $data): string
{
    $chunk = $fourcc.pack('V', strlen($data)).$data.(strlen($data) % 2 === 1 ? "\0" : '');
    $binary .= $chunk;

    return substr($binary, 0, 4).pack('V', strlen($binary) - 8).substr($binary, 8);
}

it('stores a metadata-free webp byte-for-byte', function (): void {
    $binary = cleanWebpBinary();

    $media = app(MediaStore::class)->store(UploadedFile::fake()->createWithContent('clean.webp', $binary));

    expect(Storage::disk('public')->get($media->path))->toBe($binary)
        ->and($media->size_bytes)->toBe(strlen($binary))
        ->and($media->width)->toBe(800)
        ->and($media->height)->toBe(600);
});

it('re-encodes a webp that carries an EXIF chunk', function (): void {
    $binary = webpWithChunk(cleanWebpBinary(), 'EXIF', "Exif\0\0GPS-DATA-HERE");

    $media = app(MediaStore::class)->store(UploadedFile::fake()->createWithContent('geo.webp', $binary));

    $stored = Storage::disk('public')->get($media->path);

    expect($stored)->not->toBe($binary)
        ->and($stored)->not->toContain('EXIF')
        ->and($stored)->not->toContain('GPS-DATA-HERE');
});

it('detects EXIF and XMP chunks and falls back to true on garbled data', function (): void {
    $check = new ReflectionMethod(MediaStore::class, 'webpHasMetadata');
    $store = app(MediaStore::class);
    $clean = cleanWebpBinary();

    expect($check->invoke($store, $clean))->toBeFalse()
        ->and($check->invoke($store, webpWithChunk($clean, 'EXIF', 'abc')))->toBeTrue()
        ->and($check->invoke($store, webpWithChunk($clean, 'XMP ', 'abcd')))->toBeTrue()
        ->and($check->invoke($store, ''))->toBeTrue()
        ->and($check->invoke($store, 'not a webp at all, just garbage'))->toBeTrue()
        ->and($check->invoke($store, substr($clean, 0, 20)))->toBeTrue()
        ->and($check->invoke($store, 'RIFF'.pack('V', 100).'WEBPJUNK'.pack('V', 9999).'xx'))->toBeTrue();
});
