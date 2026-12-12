<?php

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
