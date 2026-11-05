<?php

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\Media;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Models\SkillGroup;
use App\Models\TravelCategory;
use Illuminate\Database\QueryException;

it('stores portfolio records with casts, relations and sort order', function () {
    $media = Media::factory()->create();

    $first = Project::create([
        'slug' => 'ez-bus', 'title' => 'EZ-Bus', 'category' => 'Transport', 'description' => 'Booking',
        'highlights' => ['Seat selection'], 'tech' => ['Laravel'], 'cover_media_id' => $media->id,
    ]);
    $second = Project::create(['slug' => 'sathipro', 'title' => 'SathiPro', 'category' => 'Platform', 'description' => 'Services']);

    expect($first->highlights)->toBe(['Seat selection'])
        ->and($first->cover->is($media))->toBeTrue()
        ->and($first->is_visible)->toBeTrue()
        ->and([$first->sort_order, $second->sort_order])->toBe([1, 2])
        ->and(Project::ordered()->pluck('slug')->all())->toBe(['ez-bus', 'sathipro']);

    $group = SkillGroup::create(['title' => 'Development']);
    $group->skills()->create(['name' => 'PHP']);
    expect($group->skills->pluck('name')->all())->toBe(['PHP']);

    $category = TravelCategory::create(['name' => 'Trekking', 'slug' => 'trekking']);
    $article = Article::create([
        'type' => ArticleType::Travel, 'slug' => 'langtang', 'title' => 'Langtang', 'excerpt' => 'Trek',
        'category' => 'Trekking', 'destination' => 'Langtang Valley', 'status' => ArticleStatus::Draft,
        'blocks' => [['type' => 'paragraph', 'text' => 'Hello']],
    ]);
    $article->travelCategories()->attach($category);

    $fresh = $article->fresh();
    expect($fresh->blocks)->toBe([['type' => 'paragraph', 'text' => 'Hello']])
        ->and($fresh->status)->toBe(ArticleStatus::Draft)
        ->and($fresh->type)->toBe(ArticleType::Travel)
        ->and($fresh->travelCategories->pluck('name')->all())->toBe(['Trekking'])
        ->and(ArticleType::Note->segment())->toBe('notes');

    SiteSetting::write('marquee_items', ['REACT', 'LARAVEL']);
    expect(SiteSetting::read('marquee_items'))->toBe(['REACT', 'LARAVEL'])
        ->and(SiteSetting::read('missing', 'fallback'))->toBe('fallback')
        ->and(SiteSetting::allValues())->toBe(['marquee_items' => ['REACT', 'LARAVEL']]);
});

it('keeps article slugs unique per type only', function () {
    $base = ['title' => 'Same', 'excerpt' => 'x', 'category' => 'c', 'status' => ArticleStatus::Draft, 'blocks' => []];

    Article::create([...$base, 'type' => ArticleType::Travel, 'slug' => 'same']);
    Article::create([...$base, 'type' => ArticleType::Note, 'slug' => 'same']);

    expect(fn () => Article::create([...$base, 'type' => ArticleType::Travel, 'slug' => 'same']))
        ->toThrow(QueryException::class);
});

it('builds media URLs from variants with a fallback to the largest one', function () {
    $media = Media::factory()->create([
        'path' => 'media/2026/11/abc.jpg',
        'variants' => [
            'thumb' => ['path' => 'media/2026/11/abc-thumb.webp', 'width' => 400, 'height' => 300],
            'md' => ['path' => 'media/2026/11/abc-md.webp', 'width' => 800, 'height' => 600],
        ],
    ]);

    expect($media->url())->toEndWith('/storage/media/2026/11/abc.jpg')
        ->and($media->url('thumb'))->toEndWith('abc-thumb.webp')
        ->and($media->url('lg'))->toEndWith('abc-md.webp');
});
