<?php

use App\Models\Media;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\PageCopy;
use Illuminate\Support\Facades\Auth;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('redirects guests to the login page', function () {
    Auth::logout();

    $this->get('/admin/page-content')->assertRedirect('/admin/login');
});

it('renders an input for every registry field', function () {
    $response = $this->get('/admin/page-content')->assertOk();

    foreach (PageCopy::sections() as $section => $definition) {
        foreach (array_keys($definition['fields']) as $field) {
            $response->assertSee("name=\"copy[{$section}][{$field}]\"", false);
        }
    }
});

it('saves copy that the API then returns', function () {
    $this->put('/admin/page-content', ['copy' => [
        'hero' => ['eyebrow' => 'New eyebrow'],
        'aboutIntro' => ['paragraphs' => "One\n\nTwo"],
    ]])->assertRedirect('/admin/page-content');

    expect(SiteSetting::read('copy.hero.eyebrow'))->toBe('New eyebrow')
        ->and(SiteSetting::read('copy.aboutIntro.paragraphs'))->toBe(['One', 'Two']);

    $this->getJson('/api/v1/site')
        ->assertJsonPath('data.copy.hero.eyebrow', 'New eyebrow')
        ->assertJsonPath('data.copy.aboutIntro.paragraphs', ['One', 'Two']);

    $this->get('/admin/page-content')->assertSee('New eyebrow');
});

it('clears a field so the frontend default applies again', function () {
    SiteSetting::write('copy.hero.eyebrow', 'Custom');

    $this->put('/admin/page-content', ['copy' => ['hero' => ['eyebrow' => '']]])->assertRedirect();

    expect(SiteSetting::read('copy.hero.eyebrow'))->toBeNull();
    $this->getJson('/api/v1/site')->assertJsonMissingPath('data.copy.hero.eyebrow');
});

it('rejects values that are too long', function () {
    $this->put('/admin/page-content', ['copy' => ['hero' => ['eyebrow' => str_repeat('a', 300)]]])
        ->assertSessionHasErrors('copy.hero.eyebrow');
});

it('ignores unknown fields', function () {
    $this->put('/admin/page-content', ['copy' => ['hero' => ['bogus' => 'x']]])->assertRedirect();

    expect(SiteSetting::query()->where('key', 'copy.hero.bogus')->exists())->toBeFalse();
});

it('renders a media picker for each image field', function () {
    $this->get('/admin/page-content')
        ->assertOk()
        ->assertSee('class="media-picker"', false)
        ->assertSee('name="copy[aboutIntro][image1_media_id]"', false)
        ->assertSee('name="copy[aboutFull][image_media_id]"', false);
});

it('saves chosen images and the API returns them resolved', function () {
    $first = Media::factory()->create();
    $third = Media::factory()->create();

    $this->put('/admin/page-content', ['copy' => [
        'aboutIntro' => ['image1_media_id' => (string) $first->id, 'image2_media_id' => '', 'image3_media_id' => (string) $third->id],
    ]])->assertRedirect('/admin/page-content');

    expect(SiteSetting::read('copy.aboutIntro.image1_media_id'))->toBe($first->id)
        ->and(SiteSetting::read('copy.aboutIntro.image2_media_id'))->toBeNull();

    $this->getJson('/api/v1/site')
        ->assertJsonPath('data.site.homeImages.0.src', $first->url('lg'))
        ->assertJsonPath('data.site.homeImages.1.src', null)
        ->assertJsonPath('data.site.homeImages.2.src', $third->url('lg'))
        ->assertJsonMissingPath('data.copy.aboutIntro.image1_media_id');
});

it('falls back to the legacy second portrait for the first home image', function () {
    $legacy = Media::factory()->create();
    SiteSetting::write('site.portrait2_media_id', $legacy->id);

    $this->getJson('/api/v1/site')->assertJsonPath('data.site.homeImages.0.src', $legacy->url('lg'));
});

it('rejects a media id that does not exist', function () {
    $this->put('/admin/page-content', ['copy' => ['aboutFull' => ['image_media_id' => '9999']]])
        ->assertSessionHasErrors('copy.aboutFull.image_media_id');
});

it('keeps image fields out of the site settings form', function () {
    $this->get('/admin/settings')->assertOk()->assertDontSee('portrait2_media_id')->assertDontSee('portrait3_media_id');
});
