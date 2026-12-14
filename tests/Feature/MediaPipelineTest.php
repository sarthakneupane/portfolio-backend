<?php

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Exceptions\MediaInUseException;
use App\Models\Article;
use App\Models\Media;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Services\Media\MediaStore;
use App\Services\Media\MediaUsage;
use App\Support\ImageRef;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    config(['portfolio.media.disk' => 'public']);
});

it('stores an image with dimensions and WebP variants', function () {
    $media = app(MediaStore::class)->store(UploadedFile::fake()->image('Langtang.jpg', 1600, 900), 'Valley at dawn');

    expect($media->width)->toBe(1600)
        ->and($media->height)->toBe(900)
        ->and($media->alt)->toBe('Valley at dawn')
        ->and($media->original_name)->toBe('Langtang.jpg')
        ->and(array_keys($media->variants))->toBe(['thumb', 'md', 'lg'])
        ->and($media->variants['thumb']['width'])->toBe(400)
        ->and($media->variants['lg']['width'])->toBe(1600);

    Storage::disk('public')->assertExists([$media->path, $media->variants['md']['path']]);
});

it('never upscales small images', function () {
    $media = app(MediaStore::class)->store(UploadedFile::fake()->image('icon.png', 300, 300));

    expect(array_keys($media->variants))->toBe(['thumb'])
        ->and($media->variants['thumb']['width'])->toBe(300);
});

it('derives the extension from content, never the client filename', function () {
    $media = app(MediaStore::class)->store(UploadedFile::fake()->image('payload.php', 100, 100));

    expect($media->extension)->toBeIn(['jpg', 'jpeg'])
        ->and($media->path)->toEndWith('.'.$media->extension)
        ->and($media->path)->not->toEndWith('.php');
});

it('re-encodes JPEG originals so embedded metadata is dropped', function () {
    $upload = UploadedFile::fake()->image('photo.jpg', 800, 600);
    $original = file_get_contents($upload->getRealPath());

    $media = app(MediaStore::class)->store($upload);

    expect(Storage::disk('public')->get($media->path))->not->toBe($original);
});

it('stores PDFs without variants', function () {
    $media = app(MediaStore::class)->store(UploadedFile::fake()->createWithContent('cv.pdf', '%PDF-1.4 %%EOF'));

    expect($media->variants)->toBeNull()->and($media->isImage())->toBeFalse();
});

it('builds frontend image refs with placeholders', function () {
    $media = Media::factory()->create(['alt' => null, 'variants' => ['md' => ['path' => 'media/x-md.webp', 'width' => 1024, 'height' => 576]]]);

    expect(ImageRef::make(null, 'EZ-Bus'))->toBe(['src' => null, 'alt' => 'EZ-Bus', 'label' => 'Upload an image in the admin'])
        ->and(ImageRef::make($media, 'EZ-Bus', 'md'))->toBe(['src' => $media->url('md'), 'alt' => 'EZ-Bus']);
});

it('falls back to the widest variant, whatever order the database returns the keys in', function () {
    $media = Media::factory()->create(['variants' => [
        'md' => ['path' => 'media/x-md.webp', 'width' => 1008, 'height' => 1024],
        'thumb' => ['path' => 'media/x-thumb.webp', 'width' => 400, 'height' => 406],
    ]]);

    expect($media->url('lg'))->toBe(Storage::disk('public')->url('media/x-md.webp'))
        ->and($media->url('thumb'))->toBe(Storage::disk('public')->url('media/x-thumb.webp'));
});

it('finds every usage and refuses to delete media in use', function () {
    $cover = Media::factory()->create();
    $inline = Media::factory()->create();
    $setting = Media::factory()->create();
    $unused = Media::factory()->create();

    Project::create(['slug' => 'p', 'title' => 'Project', 'category' => 'c', 'description' => 'd', 'cover_media_id' => $cover->id]);
    Article::create([
        'type' => ArticleType::Travel, 'slug' => 'a', 'title' => 'Story', 'excerpt' => 'e', 'category' => 'c',
        'status' => ArticleStatus::Draft, 'blocks' => [['type' => 'image', 'media_id' => $inline->id]],
    ]);
    SiteSetting::write('site.cv_media_id', $setting->id);

    $usage = app(MediaUsage::class);
    expect($usage->find($cover))->toBe([['type' => 'project', 'id' => 1, 'label' => 'Project']])
        ->and($usage->find($inline)[0]['type'])->toBe('article')
        ->and($usage->find($setting)[0])->toMatchArray(['type' => 'setting', 'label' => 'site.cv_media_id'])
        ->and($usage->find($unused))->toBe([]);

    expect(fn () => app(MediaStore::class)->delete($cover))->toThrow(MediaInUseException::class);

    app(MediaStore::class)->delete($unused);
    expect($unused->fresh()->trashed())->toBeTrue();
});

it('scales heavy originals down to the maximum edge and records the new size', function () {
    $jpeg = app(MediaStore::class)->store(UploadedFile::fake()->image('camera.jpg', 4000, 3000));
    $png = app(MediaStore::class)->store(UploadedFile::fake()->image('wide.png', 3000, 1000));

    expect($jpeg->width)->toBe(2560)
        ->and($jpeg->height)->toBe(1920)
        ->and($png->width)->toBe(2560)
        ->and($png->height)->toBe(853)
        ->and($jpeg->size_bytes)->toBe(Storage::disk('public')->size($jpeg->path));
});

it('leaves originals within the maximum edge at their own size', function () {
    $media = app(MediaStore::class)->store(UploadedFile::fake()->image('ok.jpg', 2000, 1500));

    expect($media->width)->toBe(2000)->and($media->height)->toBe(1500);
});
