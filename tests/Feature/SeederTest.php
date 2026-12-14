<?php

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\CreativeItem;
use App\Models\NavLink;
use App\Models\Project;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\Skill;
use App\Models\SkillGroup;
use App\Models\SocialLink;
use App\Models\TimelineEntry;
use App\Models\TravelCategory;
use App\Models\TravelPhoto;
use Database\Seeders\DatabaseSeeder;

function frontendData(): array
{
    return json_decode(file_get_contents(database_path('seeders/data/frontend.json')), true, flags: JSON_THROW_ON_ERROR);
}

it('reproduces the frontend content and is idempotent', function () {
    $data = frontendData();

    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(Project::count())->toBe(count($data['projects']))
        ->and(CreativeItem::count())->toBe(count($data['creativeItems']))
        ->and(SkillGroup::count())->toBe(count($data['skillGroups']))
        ->and(Skill::count())->toBe(array_sum(array_map(fn ($g) => count($g['items']), $data['skillGroups'])))
        ->and(Service::count())->toBe(count($data['services']))
        ->and(TimelineEntry::count())->toBe(count($data['timeline']))
        ->and(TravelCategory::count())->toBe(count($data['travelFilters']) - 1)
        ->and(TravelPhoto::count())->toBe(count($data['travelPhotos']))
        ->and(NavLink::count())->toBe(count($data['navLinks']))
        ->and(SocialLink::count())->toBe(count($data['site']['socials']))
        ->and(Article::where('type', 'travel')->count())->toBe(count($data['travelStories']))
        ->and(Article::where('type', 'note')->count())->toBe(count($data['notes']))
        ->and(Article::where('status', '!=', ArticleStatus::Draft->value)->count())->toBe(0)
        ->and(SiteSetting::read('site.name'))->toBe($data['site']['name'])
        ->and(SiteSetting::read('marquee_items'))->toBe($data['marqueeItems']);
});

it('serves seeded projects in the frontend order and shape', function () {
    $data = frontendData();
    $this->seed(DatabaseSeeder::class);

    $projects = $this->getJson('/api/v1/projects')->assertOk()->json('data');

    expect(array_column($projects, 'slug'))->toBe(array_column($data['projects'], 'slug'))
        ->and(array_column($projects, 'index'))->toBe(array_column($data['projects'], 'index'))
        ->and($projects[0]['highlights'])->toBe($data['projects'][0]['highlights'])
        ->and($projects[0]['tech'])->toBe($data['projects'][0]['tech']);

    // Seeded stories are drafts, which the API does not serve until they are published.
    $firstStory = $data['travelStories'][0];
    $this->getJson("/api/v1/travel/{$firstStory['slug']}")->assertNotFound();
    Article::query()->update(['status' => ArticleStatus::Published->value]);

    $this->getJson("/api/v1/travel/{$firstStory['slug']}")->assertOk()
        ->assertJsonPath('data.categories', $firstStory['categories'])
        ->assertJsonPath('data.blocks.0', $firstStory['blocks'][0]);
});
