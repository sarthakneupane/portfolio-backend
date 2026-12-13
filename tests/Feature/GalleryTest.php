<?php

use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\GalleryItem;
use App\Models\Media;
use App\Models\TravelPhoto;
use App\Services\Media\MediaUsage;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function galleryFrame(): TravelPhoto
{
    return TravelPhoto::create(['key' => 'road', 'theme' => 'Roads', 'aspect' => 'landscape']);
}

function galleryStory(): Article
{
    return Article::create([
        'type' => ArticleType::Travel, 'slug' => 'langtang', 'title' => 'Langtang', 'excerpt' => 'A trek',
        'category' => 'Trekking', 'destination' => 'Nepal', 'blocks' => [],
    ]);
}

it('stores gallery images in the given order and collapses duplicates', function () {
    $photo = galleryFrame();
    [$a, $b, $c] = Media::factory()->count(3)->create()->all();

    $photo->syncGallery([$c->id, $a->id, $c->id, $b->id]);

    expect($photo->fresh()->galleryMediaIds())->toBe([$c->id, $a->id, $b->id]);
});

it('drops removed images, reorders kept ones and can clear the gallery', function () {
    $story = galleryStory();
    [$a, $b, $c] = Media::factory()->count(3)->create()->all();
    $story->syncGallery([$a->id, $b->id, $c->id]);

    $story->syncGallery([$c->id, $a->id]);
    expect($story->fresh()->galleryMediaIds())->toBe([$c->id, $a->id])
        ->and(GalleryItem::count())->toBe(2);

    $story->syncGallery([]);
    expect($story->fresh()->galleryMediaIds())->toBe([])
        ->and(GalleryItem::count())->toBe(0);
});

it('removes the gallery rows when the owner is deleted', function () {
    $photo = galleryFrame();
    $photo->syncGallery([Media::factory()->create()->id]);

    $photo->delete();

    expect(GalleryItem::count())->toBe(0);
});

it('reports gallery images as media usages', function () {
    $photo = galleryFrame();
    $story = galleryStory();
    $media = Media::factory()->create();
    $photo->syncGallery([$media->id]);
    $story->syncGallery([$media->id]);

    $usages = app(MediaUsage::class)->find($media);

    expect($usages)->toContain(['type' => 'travel_photo', 'id' => $photo->id, 'label' => 'Roads'])
        ->and($usages)->toContain(['type' => 'article', 'id' => $story->id, 'label' => 'Langtang']);
});

it('queues the owner cache tags when the gallery changes', function () {
    config(['portfolio.revalidate.secret' => null, 'portfolio.frontend_url' => 'http://next.test']);
    $photo = galleryFrame();
    $story = galleryStory();
    $media = Media::factory()->create();
    config(['portfolio.revalidate.secret' => 's3cret']);
    Http::fake();

    $photo->syncGallery([$media->id]);
    app()->terminate();
    Http::assertSent(fn (Request $request) => $request['tags'] === ['site']);

    $story->syncGallery([$media->id]);
    app()->terminate();
    Http::assertSent(fn (Request $request) => $request['tags'] === ['articles']);
});
