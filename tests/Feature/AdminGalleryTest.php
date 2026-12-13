<?php

use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\Media;
use App\Models\TravelPhoto;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function framePayload(array $overrides = []): array
{
    return ['theme' => 'Roads', 'key' => 'road', 'aspect' => 'landscape', 'media_id' => '', ...$overrides];
}

function galleryStoryPayload(array $overrides = []): array
{
    return [
        'title' => 'Langtang', 'slug' => '', 'subtitle' => '', 'excerpt' => 'A trek.', 'category' => 'Trekking',
        'destination' => 'Nepal', 'status' => 'draft', 'featured' => '0', 'published_at' => '', 'reading_time' => '',
        'cover_media_id' => '', 'blocks' => json_encode([['type' => 'heading', 'text' => 'Overview']]),
        ...$overrides,
    ];
}

it('saves a travel photo gallery in order and reloads it in the form', function () {
    [$a, $b] = Media::factory()->count(2)->create()->all();

    $this->post('/admin/travel-photos', framePayload(['gallery_media_ids' => json_encode([$b->id, $a->id, $b->id])]))
        ->assertRedirect('/admin/travel-photos');

    $photo = TravelPhoto::sole();
    expect($photo->galleryMediaIds())->toBe([$b->id, $a->id]);

    $this->get("/admin/travel-photos/{$photo->id}/edit")
        ->assertOk()
        ->assertSee('media-gallery-picker', false)
        ->assertSee($a->original_name);

    $this->put("/admin/travel-photos/{$photo->id}", framePayload(['gallery_media_ids' => '[]']))->assertRedirect();
    expect($photo->fresh()->galleryMediaIds())->toBe([]);
});

it('rejects galleries that are too large, unknown, non-image or malformed', function () {
    $pdf = Media::factory()->create(['mime_type' => 'application/pdf', 'extension' => 'pdf']);
    $tooMany = Media::factory()->count(41)->create()->pluck('id')->all();

    $this->post('/admin/travel-photos', framePayload(['gallery_media_ids' => json_encode($tooMany)]))->assertSessionHasErrors('gallery_media_ids');
    $this->post('/admin/travel-photos', framePayload(['gallery_media_ids' => json_encode([999999])]))->assertSessionHasErrors('gallery_media_ids');
    $this->post('/admin/travel-photos', framePayload(['gallery_media_ids' => json_encode([$pdf->id])]))->assertSessionHasErrors('gallery_media_ids');
    $this->post('/admin/travel-photos', framePayload(['gallery_media_ids' => 'not json']))->assertSessionHasErrors('gallery_media_ids');

    expect(TravelPhoto::count())->toBe(0);
});

it('rejects a non-string gallery value and non-integer ids without erroring', function () {
    $this->post('/admin/travel-photos', framePayload(['gallery_media_ids' => ['x']]))->assertSessionHasErrors('gallery_media_ids');
    $this->post('/admin/travel-photos', framePayload(['gallery_media_ids' => '[1.5]']))->assertSessionHasErrors('gallery_media_ids');
    $this->post('/admin/travel-photos', framePayload(['gallery_media_ids' => '["1.5"]']))->assertSessionHasErrors('gallery_media_ids');
});

it('saves a travel story gallery and refuses one on notes', function () {
    [$a, $b] = Media::factory()->count(2)->create()->all();

    $this->post('/admin/travel', galleryStoryPayload(['gallery_media_ids' => json_encode([$a->id, $b->id])]))
        ->assertRedirect('/admin/travel');

    $story = Article::sole();
    expect($story->type)->toBe(ArticleType::Travel)
        ->and($story->galleryMediaIds())->toBe([$a->id, $b->id]);

    $this->get("/admin/travel/{$story->id}/edit")->assertOk()->assertSee('media-gallery-picker', false);

    $note = galleryStoryPayload(['topic' => 'Engineering', 'gallery_media_ids' => json_encode([$a->id])]);
    unset($note['destination'], $note['featured']);
    $this->post('/admin/notes', $note)->assertSessionHasErrors('gallery_media_ids');
});

it('keeps a story gallery when an update omits the field and clears it when given an empty list', function () {
    [$a, $b] = Media::factory()->count(2)->create()->all();

    $this->post('/admin/travel', galleryStoryPayload(['gallery_media_ids' => json_encode([$a->id, $b->id])]));
    $story = Article::sole();

    $this->put("/admin/travel/{$story->id}", galleryStoryPayload(['title' => 'Langtang 2']))->assertRedirect('/admin/travel');
    expect($story->fresh()->galleryMediaIds())->toBe([$a->id, $b->id]);

    $this->put("/admin/travel/{$story->id}", galleryStoryPayload(['gallery_media_ids' => '[]']))->assertRedirect('/admin/travel');
    expect($story->fresh()->galleryMediaIds())->toBe([]);
});

it('keeps a travel photo gallery when an update omits the field', function () {
    [$a, $b] = Media::factory()->count(2)->create()->all();

    $this->post('/admin/travel-photos', framePayload(['gallery_media_ids' => json_encode([$a->id, $b->id])]));
    $photo = TravelPhoto::sole();

    $this->put("/admin/travel-photos/{$photo->id}", framePayload(['theme' => 'Rivers']))->assertRedirect();
    expect($photo->fresh()->galleryMediaIds())->toBe([$a->id, $b->id]);
});
