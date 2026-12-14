<?php

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\CreativeItem;
use App\Models\Media;
use App\Models\NavLink;
use App\Models\Project;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\SkillGroup;
use App\Models\SocialLink;
use App\Models\TimelineEntry;
use App\Models\TravelCategory;
use App\Models\TravelPhoto;

function article(array $overrides = []): Article
{
    return Article::create([
        'type' => ArticleType::Travel, 'slug' => 'langtang', 'title' => 'Langtang Valley', 'excerpt' => 'A trek',
        'category' => 'Trekking', 'destination' => 'Langtang Valley, Nepal', 'status' => ArticleStatus::Published, 'published_at' => '2026-10-01 09:00:00',
        'blocks' => [['type' => 'heading', 'id' => 'overview', 'text' => 'Overview'], ['type' => 'paragraph', 'text' => 'We walked.']],
        ...$overrides,
    ]);
}

it('returns site-wide data in the frontend shapes', function () {
    SiteSetting::write('site.name', 'Sarthak Neupane');
    SiteSetting::write('site.short_name', 'SN.');
    SiteSetting::write('marquee_items', ['REACT', 'LARAVEL']);
    SiteSetting::write('education', 'IT STUDENT');
    NavLink::create(['label' => 'Home', 'href' => '/']);
    NavLink::create(['label' => 'Hidden', 'href' => '/x', 'is_visible' => false]);
    SocialLink::create(['label' => 'GitHub', 'url' => null]);
    SkillGroup::create(['title' => 'Development'])->skills()->create(['name' => 'PHP']);
    Service::create(['title' => 'Development', 'body' => 'Apps', 'tech' => 'React', 'cta_label' => 'See', 'cta_href' => '/work']);
    TimelineEntry::create(['title' => 'EZ-Bus', 'detail' => 'Laravel']);
    CreativeItem::create(['key' => 'graphic', 'title' => 'Graphic Design', 'discipline' => 'Print', 'shape' => 'tall']);
    TravelCategory::create(['name' => 'Trekking', 'slug' => 'trekking']);
    TravelPhoto::create(['key' => 'road', 'theme' => 'Roads', 'aspect' => 'landscape']);

    $this->getJson('/api/v1/site')
        ->assertOk()
        ->assertJsonPath('data.site.name', 'Sarthak Neupane')
        ->assertJsonPath('data.site.shortName', 'SN.')
        ->assertJsonPath('data.site.cvPath', null)
        ->assertJsonPath('data.site.portrait', ['src' => null, 'alt' => 'Portrait of Sarthak Neupane', 'label' => 'Upload an image in the admin'])
        ->assertJsonPath('data.site.socials', [['label' => 'GitHub', 'url' => null]])
        ->assertJsonPath('data.navLinks', [['label' => 'Home', 'href' => '/']])
        ->assertJsonPath('data.marqueeItems', ['REACT', 'LARAVEL'])
        ->assertJsonPath('data.education', 'IT STUDENT')
        ->assertJsonPath('data.timeline', [['title' => 'EZ-Bus', 'detail' => 'Laravel']])
        ->assertJsonPath('data.skillGroups', [['title' => 'Development', 'items' => ['PHP']]])
        ->assertJsonPath('data.services.0', ['index' => '01', 'title' => 'Development', 'body' => 'Apps', 'tech' => 'React', 'cta' => 'See', 'href' => '/work'])
        ->assertJsonPath('data.creativeItems.0.id', 'graphic')
        ->assertJsonPath('data.creativeItems.0.shape', 'tall')
        ->assertJsonPath('data.travelFilters', ['All Stories', 'Trekking'])
        ->assertJsonPath('data.travelPhotos.0', ['id' => 'road', 'theme' => 'Roads', 'aspect' => 'landscape', 'image' => ['src' => null, 'alt' => 'Roads', 'label' => 'Upload an image in the admin'], 'gallery' => []]);
});

it('lists visible projects with positional index and omits empty href', function () {
    $cover = Media::factory()->create(['alt' => 'Seat map', 'variants' => ['lg' => ['path' => 'media/p-lg.webp', 'width' => 1920, 'height' => 1080]]]);
    Project::create(['slug' => 'sathipro', 'title' => 'SathiPro', 'category' => 'Platform', 'description' => 'd', 'highlights' => ['A'], 'tech' => ['NestJS'], 'href' => 'https://sathipro.example']);
    Project::create(['slug' => 'ez-bus', 'title' => 'EZ-Bus', 'category' => 'Transport', 'description' => 'd', 'cover_media_id' => $cover->id]);
    Project::create(['slug' => 'hidden', 'title' => 'Hidden', 'category' => 'x', 'description' => 'd', 'is_visible' => false]);

    $response = $this->getJson('/api/v1/projects')->assertOk()->assertJsonCount(2, 'data');

    $response->assertJsonPath('data.0', [
        'slug' => 'sathipro', 'index' => '01', 'title' => 'SathiPro', 'category' => 'Platform', 'description' => 'd',
        'highlights' => ['A'], 'tech' => ['NestJS'],
        'image' => ['src' => null, 'alt' => 'SathiPro', 'label' => 'Upload an image in the admin'],
        'href' => 'https://sathipro.example',
    ]);
    $response->assertJsonPath('data.1.index', '02')
        ->assertJsonPath('data.1.image', ['src' => $cover->url('lg'), 'alt' => 'Seat map'])
        ->assertJsonPath('data.1.highlights', [])
        ->assertJsonMissingPath('data.1.href');
});

it('only serves published articles', function () {
    $category = TravelCategory::create(['name' => 'Trekking', 'slug' => 'trekking']);
    article(['slug' => 'live', 'status' => ArticleStatus::Published, 'published_at' => '2026-10-01 09:00:00'])->travelCategories()->attach($category);
    article(['slug' => 'wip', 'status' => ArticleStatus::Draft]);
    article(['slug' => 'secret', 'status' => ArticleStatus::Hidden]);

    $this->getJson('/api/v1/travel')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'live')
        ->assertJsonPath('data.0.draft', false)
        ->assertJsonPath('data.0.categories', ['Trekking'])
        ->assertJsonPath('data.0.destination', 'Langtang Valley, Nepal')
        ->assertJsonMissingPath('data.0.featured')
        ->assertJsonMissingPath('data.0.subtitle');

    $this->getJson('/api/v1/travel/wip')->assertNotFound()->assertExactJson(['message' => 'Not found.']);
    $this->getJson('/api/v1/travel/secret')->assertNotFound();
    $this->getJson('/api/v1/travel/nope')->assertNotFound()->assertExactJson(['message' => 'Not found.']);
});

it('renders a published story with date, reading time and image blocks', function () {
    $photo = Media::factory()->create(['alt' => 'Trail']);
    article([
        'status' => ArticleStatus::Published, 'published_at' => '2026-10-01 09:00:00', 'featured' => true, 'subtitle' => 'Into the mountains',
        'blocks' => [['type' => 'image', 'media_id' => $photo->id, 'caption' => 'Riverside'], ['type' => 'image', 'media_id' => null]],
    ]);

    $this->getJson('/api/v1/travel/langtang')
        ->assertOk()
        ->assertJsonPath('data.draft', false)
        ->assertJsonPath('data.date', '2026-10-01')
        ->assertJsonPath('data.readingTime', '1 min read')
        ->assertJsonPath('data.featured', true)
        ->assertJsonPath('data.subtitle', 'Into the mountains')
        ->assertJsonPath('data.blocks.0', ['type' => 'image', 'image' => ['src' => $photo->url('lg'), 'alt' => 'Trail'], 'caption' => 'Riverside'])
        ->assertJsonPath('data.blocks.1', ['type' => 'image', 'image' => ['src' => null, 'alt' => 'Langtang Valley', 'label' => 'Upload an image in the admin']]);
});

it('serves notes with their topic', function () {
    article(['type' => ArticleType::Note, 'slug' => 'booking-systems', 'title' => 'Booking systems', 'topic' => 'Engineering', 'destination' => null]);

    $this->getJson('/api/v1/notes')->assertOk()
        ->assertJsonPath('data.0.topic', 'Engineering')
        ->assertJsonMissingPath('data.0.destination')
        ->assertJsonMissingPath('data.0.categories');
    $this->getJson('/api/v1/notes/booking-systems')->assertOk()->assertJsonPath('data.slug', 'booking-systems');
    $this->getJson('/api/v1/travel/booking-systems')->assertNotFound();
});

it('sends cache and CORS headers', function () {
    $this->withHeaders(['Origin' => 'http://localhost:3000'])
        ->getJson('/api/v1/projects')
        ->assertOk()
        ->assertHeader('ETag')
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000')
        ->assertHeaderContains('Cache-Control', 'max-age=60')
        ->assertHeaderContains('Cache-Control', 'public');
});

it('serves gallery images with thumb and medium sizes for frames and travel stories', function () {
    $cover = Media::factory()->create(['alt' => 'Cover']);
    $one = Media::factory()->create(['alt' => 'Prayer flags']);
    $two = Media::factory()->create(['alt' => 'Ridge']);
    $photo = TravelPhoto::create(['key' => 'road', 'theme' => 'Roads', 'aspect' => 'landscape', 'media_id' => $cover->id]);
    $photo->syncGallery([$two->id, $one->id]);
    TravelPhoto::create(['key' => 'empty', 'theme' => 'Empty', 'aspect' => 'portrait']);
    article()->syncGallery([$one->id]);

    $this->getJson('/api/v1/site')->assertOk()
        ->assertJsonPath('data.travelPhotos.0.image', ['src' => $cover->url('lg'), 'alt' => 'Cover', 'thumb' => $cover->url('thumb'), 'medium' => $cover->url('md')])
        ->assertJsonPath('data.travelPhotos.0.gallery.0', ['src' => $two->url('lg'), 'alt' => 'Ridge', 'thumb' => $two->url('thumb'), 'medium' => $two->url('md')])
        ->assertJsonPath('data.travelPhotos.0.gallery.1.alt', 'Prayer flags')
        ->assertJsonPath('data.travelPhotos.1.gallery', []);

    $this->getJson('/api/v1/travel/langtang')->assertOk()
        ->assertJsonPath('data.gallery.0.src', $one->url('lg'))
        ->assertJsonPath('data.gallery.0.thumb', $one->url('thumb'));

    $this->getJson('/api/v1/travel')->assertOk()->assertJsonPath('data.0.gallery.0.alt', 'Prayer flags');
});

it('does not add a gallery to notes', function () {
    article(['type' => ArticleType::Note, 'slug' => 'booking-systems', 'title' => 'Booking systems', 'topic' => 'Engineering', 'destination' => null]);

    $this->getJson('/api/v1/notes')->assertOk()->assertJsonMissingPath('data.0.gallery');
});
