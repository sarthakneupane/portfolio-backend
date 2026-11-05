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
        ->assertSee('data-island="block-editor"', false)
        ->assertSee('trail.jpg');

    $this->get("/admin/notes/{$story->id}/edit")->assertNotFound();

    $this->put("/admin/travel/{$story->id}", storyPayload(['title' => 'Story', 'slug' => 's', 'status' => 'hidden']))
        ->assertRedirect('/admin/travel');
    expect($story->fresh()->status)->toBe(ArticleStatus::Hidden);
});
