<?php

use App\Models\Media;
use App\Models\Project;
use App\Support\ArticleBlocks;
use App\Support\Slug;

it('accepts every valid block type', function () {
    $media = Media::factory()->create();

    $blocks = [
        ['type' => 'heading', 'text' => 'The route'],
        ['type' => 'paragraph', 'text' => 'We walked.'],
        ['type' => 'image', 'media_id' => $media->id, 'caption' => 'Trail'],
        ['type' => 'image', 'media_id' => null],
        ['type' => 'quote', 'text' => 'Go slow.'],
        ['type' => 'route', 'title' => 'Route outline', 'stages' => [['label' => 'A → B', 'detail' => 'Bus']]],
        ['type' => 'tips', 'title' => 'Tips', 'items' => ['Bring water']],
    ];

    expect(ArticleBlocks::validate($blocks))->toBe([]);
});

it('reports per-block errors with indexed keys', function () {
    $errors = ArticleBlocks::validate([
        ['type' => 'heading', 'text' => ''],
        ['type' => 'video', 'url' => 'x'],
        ['type' => 'route', 'title' => 'R', 'stages' => []],
        ['type' => 'tips', 'title' => 'T', 'items' => ['']],
        ['type' => 'image', 'media_id' => 999],
    ]);

    expect($errors)->toHaveKeys(['blocks.0.text', 'blocks.1.type', 'blocks.2.stages', 'blocks.3.items.0', 'blocks.4.media_id'])
        ->and(ArticleBlocks::validate('not a list'))->toHaveKey('blocks');
});

it('normalizes blocks to whitelisted keys', function () {
    $normalized = ArticleBlocks::normalize([
        ['type' => 'heading', 'text' => 'Trip Details & Tips', 'extra' => 'drop me'],
        ['type' => 'image', 'media_id' => '7', 'caption' => ''],
        ['type' => 'tips', 'title' => 'T', 'items' => ['a', '', 'b']],
    ]);

    expect($normalized)->toBe([
        ['type' => 'heading', 'id' => 'trip-details-tips', 'text' => 'Trip Details & Tips'],
        ['type' => 'image', 'media_id' => 7],
        ['type' => 'tips', 'title' => 'T', 'items' => ['a', 'b']],
    ]);
});

it('collects media ids and estimates reading time', function () {
    $blocks = [
        ['type' => 'image', 'media_id' => 4],
        ['type' => 'paragraph', 'text' => str_repeat('word ', 450)],
        ['type' => 'image', 'media_id' => null],
    ];

    expect(ArticleBlocks::mediaIds($blocks))->toBe([4])
        ->and(ArticleBlocks::readingTime($blocks))->toBe('3 min read')
        ->and(ArticleBlocks::readingTime([]))->toBe('1 min read');
});

it('generates unique slugs within a query scope', function () {
    Project::create(['slug' => 'ez-bus', 'title' => 'EZ-Bus', 'category' => 'c', 'description' => 'd']);

    expect(Slug::unique(Project::query(), 'EZ Bus'))->toBe('ez-bus-2')
        ->and(Slug::unique(Project::query(), 'EZ Bus', Project::first()->id))->toBe('ez-bus');
});
