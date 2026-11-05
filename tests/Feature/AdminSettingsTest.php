<?php

use App\Models\Media;
use App\Models\SiteSetting;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('saves site settings that the API reads', function () {
    $cv = Media::factory()->create(['mime_type' => 'application/pdf', 'extension' => 'pdf', 'path' => 'media/cv.pdf']);

    $this->put('/admin/settings', [
        'site_name' => 'Sarthak Neupane', 'site_short_name' => 'SN.', 'site_title' => 'Developer', 'site_description' => 'Portfolio',
        'site_url' => 'https://sarthak.example', 'site_email' => 'hello@sarthak.example', 'site_location' => 'Biratnagar, Nepal',
        'education' => 'IT STUDENT', 'marquee_items' => ['REACT', 'LARAVEL'], 'collab_areas' => ['Web apps'],
        'cv_media_id' => $cv->id, 'portrait_media_id' => '', 'portrait2_media_id' => '',
    ])->assertRedirect('/admin/settings');

    expect(SiteSetting::read('site.name'))->toBe('Sarthak Neupane')
        ->and(SiteSetting::read('marquee_items'))->toBe(['REACT', 'LARAVEL'])
        ->and(SiteSetting::read('site.cv_media_id'))->toBe($cv->id)
        ->and(SiteSetting::read('site.portrait_media_id'))->toBeNull();

    $this->getJson('/api/v1/site')->assertJsonPath('data.site.cvPath', $cv->url());
    $this->get('/admin/settings')->assertOk()->assertSee('Sarthak Neupane');
});

it('validates settings', function () {
    $this->put('/admin/settings', ['site_name' => '', 'site_email' => 'nope', 'cv_media_id' => 999])
        ->assertSessionHasErrors(['site_name', 'site_email', 'cv_media_id']);
});
