<?php

use App\Models\SiteSetting;
use Database\Seeders\PortfolioSeeder;

it('returns an empty copy object when nothing is stored', function () {
    $this->getJson('/api/v1/site')->assertOk()->assertJsonPath('data.copy', []);
});

it('returns seeded page copy and omits empty defaults', function () {
    $this->seed(PortfolioSeeder::class);

    $this->getJson('/api/v1/site')->assertOk()
        ->assertJsonPath('data.copy.hero.eyebrow', 'Developer · Designer · Creator · Traveler')
        ->assertJsonPath('data.copy.aboutIntro.paragraphs.1', 'I enjoy solving practical problems, learning new technologies, visiting new places, and turning ideas into tangible projects.')
        ->assertJsonMissingPath('data.copy.notes.footnote')
        ->assertJsonMissingPath('data.copy.travelGallery.note');
});

it('seeds copy idempotently without overwriting admin edits', function () {
    $this->seed(PortfolioSeeder::class);
    SiteSetting::write('copy.hero.eyebrow', 'Edited in admin');
    $count = SiteSetting::query()->count();

    $this->seed(PortfolioSeeder::class);

    expect(SiteSetting::query()->count())->toBe($count)
        ->and(SiteSetting::read('copy.hero.eyebrow'))->toBe('Edited in admin');
});

it('hides copy whose stored value was cleared', function () {
    SiteSetting::write('copy.hero.eyebrow', null);

    $this->getJson('/api/v1/site')->assertJsonMissingPath('data.copy.hero.eyebrow');
});
