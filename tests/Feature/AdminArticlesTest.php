<?php

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\Media;
use App\Models\TravelCategory;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function storyPayload(array $overrides = []): array
{
    return [
        'title' => 'Langtang Valley: Into the Mountains', 'slug' => '', 'subtitle' => '', 'excerpt' => 'A trek north.',
        'category' => 'Trekking', 'destination' => 'Langtang Valley, Nepal', 'status' => 'draft', 'featured' => '0',
        'published_at' => '', 'reading_time' => '', 'cover_media_id' => '',
        'blocks' => json_encode([
            ['type' => 'heading', 'text' => 'Overview'],
            ['type' => 'route', 'title' => 'Route', 'stages' => [['label' => 'Kathmandu → Syabrubesi', 'detail' => 'Bus']]],
        ]),
        ...$overrides,
    ];
}

it('creates a travel story with categories and normalized blocks', function () {
    $category = TravelCategory::create(['name' => 'Trekking', 'slug' => 'trekking']);

    $this->post('/admin/travel', storyPayload(['travel_category_ids' => [$category->id]]))
        ->assertRedirect('/admin/travel');

    $story = Article::sole();
    expect($story->type)->toBe(ArticleType::Travel)
        ->and($story->slug)->toBe('langtang-valley-into-the-mountains')
        ->and($story->blocks[0])->toBe(['type' => 'heading', 'id' => 'overview', 'text' => 'Overview'])
        ->and($story->travelCategories->pluck('name')->all())->toBe(['Trekking'])
        ->and($story->published_at)->toBeNull();
});

it('reports block errors against their position', function () {
    $this->post('/admin/travel', storyPayload(['blocks' => json_encode([['type' => 'paragraph', 'text' => '']])]))
        ->assertSessionHasErrors('blocks.0.text');

    $this->post('/admin/travel', storyPayload(['blocks' => 'not json']))->assertSessionHasErrors('blocks');
    expect(Article::count())->toBe(0);
});

it('stamps the publication date when publishing', function () {
    $this->post('/admin/travel', storyPayload(['status' => 'published']))->assertRedirect();

    expect(Article::sole()->status)->toBe(ArticleStatus::Published)
        ->and(Article::sole()->published_at)->not->toBeNull();
});

it('requires a topic for notes and allows the same slug across types', function () {
    $this->post('/admin/travel', storyPayload(['slug' => 'shared']))->assertRedirect();

    $note = storyPayload(['slug' => 'shared', 'topic' => 'Engineering']);
    unset($note['destination'], $note['featured']);

    $this->post('/admin/notes', [...$note, 'topic' => ''])->assertSessionHasErrors('topic');
    $this->post('/admin/notes', $note)->assertRedirect('/admin/notes');

    expect(Article::where('slug', 'shared')->count())->toBe(2);
});

it('edits a story and keeps media previews for image blocks', function () {
    $photo = Media::factory()->create(['original_name' => 'trail.jpg']);
    $story = Article::create([
        'type' => ArticleType::Travel, 'slug' => 's', 'title' => 'Story', 'excerpt' => 'e', 'category' => 'Trekking',
        'destination' => 'Nepal', 'status' => ArticleStatus::Draft, 'blocks' => [['type' => 'image', 'media_id' => $photo->id]],
    ]);

    $this->get("/admin/travel/{$story->id}/edit")->assertOk()
        ->assertSee('data-blocks', false)
        ->assertDontSee('data-island', false)
        ->assertSee('trail.jpg');

    $this->get("/admin/notes/{$story->id}/edit")->assertNotFound();

    $this->put("/admin/travel/{$story->id}", storyPayload(['title' => 'Story', 'slug' => 's', 'status' => 'hidden']))
        ->assertRedirect('/admin/travel');
    expect($story->fresh()->status)->toBe(ArticleStatus::Hidden);
});

it('survives re-rendering the form after non-array blocks JSON', function () {
    $this->from('/admin/travel/create')->post('/admin/travel', storyPayload(['blocks' => '5']))
        ->assertRedirect('/admin/travel/create')
        ->assertSessionHasErrors('blocks');

    $this->get('/admin/travel/create')->assertOk();
});

it('isolates article types on update and destroy', function () {
    $story = Article::create([
        'type' => ArticleType::Travel, 'slug' => 's', 'title' => 'Story', 'excerpt' => 'e', 'category' => 'Trekking',
        'destination' => 'Nepal', 'status' => ArticleStatus::Draft, 'blocks' => [],
    ]);

    $this->put("/admin/notes/{$story->id}", storyPayload(['title' => 'Changed', 'topic' => 'Eng', 'destination' => null]))->assertNotFound();
    $this->delete("/admin/notes/{$story->id}")->assertNotFound();

    expect($story->fresh()->title)->toBe('Story');
});

it('deletes via json and via plain request', function () {
    $make = fn (string $slug) => Article::create([
        'type' => ArticleType::Travel, 'slug' => $slug, 'title' => $slug, 'excerpt' => 'e', 'category' => 'Trekking',
        'destination' => 'Nepal', 'status' => ArticleStatus::Draft, 'blocks' => [],
    ]);

    $first = $make('a');
    $this->deleteJson("/admin/travel/{$first->id}")->assertNoContent();
    expect(Article::find($first->id))->toBeNull();

    $second = $make('b');
    $this->delete("/admin/travel/{$second->id}")->assertRedirect('/admin/travel');
    expect(Article::find($second->id))->toBeNull();
});

it('syncs categories on update and clears them when none submitted', function () {
    $one = TravelCategory::create(['name' => 'Trekking', 'slug' => 'trekking']);
    $two = TravelCategory::create(['name' => 'Cities', 'slug' => 'cities']);
    $story = Article::create([
        'type' => ArticleType::Travel, 'slug' => 's', 'title' => 'Story', 'excerpt' => 'e', 'category' => 'Trekking',
        'destination' => 'Nepal', 'status' => ArticleStatus::Draft, 'blocks' => [],
    ]);
    $story->travelCategories()->sync([$one->id]);

    $this->put("/admin/travel/{$story->id}", storyPayload(['slug' => 's', 'travel_category_ids' => [$two->id]]))->assertRedirect();
    expect($story->fresh()->travelCategories->pluck('id')->all())->toBe([$two->id]);

    $this->put("/admin/travel/{$story->id}", storyPayload(['slug' => 's']))->assertRedirect();
    expect($story->fresh()->travelCategories)->toHaveCount(0);
});

it('keeps the publication date when re-saving a published story', function () {
    $story = Article::create([
        'type' => ArticleType::Travel, 'slug' => 's', 'title' => 'Story', 'excerpt' => 'e', 'category' => 'Trekking',
        'destination' => 'Nepal', 'status' => ArticleStatus::Published, 'published_at' => '2026-01-01 00:00:00', 'blocks' => [],
    ]);

    $this->put("/admin/travel/{$story->id}", storyPayload(['slug' => 's', 'status' => 'published', 'published_at' => '2026-01-01T00:00']))->assertRedirect();

    expect($story->fresh()->published_at->format('Y-m-d H:i'))->toBe('2026-01-01 00:00');
});

it('keeps the existing publication date when re-saved with a blank date', function () {
    $story = Article::create([
        'type' => ArticleType::Travel, 'slug' => 's', 'title' => 'Story', 'excerpt' => 'e', 'category' => 'Trekking',
        'destination' => 'Nepal', 'status' => ArticleStatus::Published, 'published_at' => '2026-01-01 00:00:00', 'blocks' => [],
    ]);

    $this->put("/admin/travel/{$story->id}", storyPayload(['slug' => 's', 'status' => 'published', 'published_at' => '']))->assertRedirect();

    expect($story->fresh()->published_at->format('Y-m-d H:i'))->toBe('2026-01-01 00:00');
});

it('renders the block editor and gallery picker as plain Blade with server-side errors', function () {
    $photo = Media::factory()->create(['original_name' => 'trail.jpg']);
    $story = Article::create([
        'type' => ArticleType::Travel, 'slug' => 'blade', 'title' => 'Story', 'excerpt' => 'e', 'category' => 'Trekking',
        'destination' => 'Nepal', 'status' => ArticleStatus::Draft,
        'blocks' => [
            ['type' => 'heading', 'id' => 'start', 'text' => 'Start here'],
            ['type' => 'route', 'title' => 'Day plan', 'stages' => [['label' => 'A → B', 'detail' => 'Long day']]],
            ['type' => 'tips', 'title' => 'Pack', 'items' => ['Boots', 'Water']],
        ],
    ]);
    $story->syncGallery([$photo->id]);

    $this->get("/admin/travel/{$story->id}/edit")->assertOk()
        ->assertSee('data-block-template="image"', false)
        ->assertSee('value="Start here"', false)
        ->assertSee('A → B')
        ->assertSee('data-tag="Boots"', false)
        ->assertSee('data-gallery', false)
        ->assertSee("data-id=\"{$photo->id}\"", false);

    $this->from("/admin/travel/{$story->id}/edit")
        ->put("/admin/travel/{$story->id}", storyPayload(['blocks' => json_encode([['type' => 'heading', 'text' => '']])]))
        ->assertRedirect("/admin/travel/{$story->id}/edit");

    $this->get("/admin/travel/{$story->id}/edit")->assertSee('text-xs text-red-600', false)->assertSee('is required');
});
