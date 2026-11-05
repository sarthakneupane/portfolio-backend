<?php

use App\Admin\AdminResources;
use App\Models\Project;
use App\Models\SkillGroup;
use App\Models\SocialLink;
use App\Models\TravelCategory;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

it('creates, lists, edits and updates a project', function () {
    $this->post('/admin/projects', [
        'title' => 'EZ-Bus', 'slug' => '', 'category' => 'Transport', 'description' => 'Bus booking',
        'highlights' => ['Seat selection', 'Routes'], 'tech' => ['Laravel'], 'href' => '', 'cover_media_id' => '', 'is_visible' => '1',
    ])->assertRedirect('/admin/projects');

    $project = Project::sole();
    expect($project->slug)->toBe('ez-bus')
        ->and($project->highlights)->toBe(['Seat selection', 'Routes'])
        ->and($project->href)->toBeNull();

    $this->get('/admin/projects')->assertOk()->assertSee('EZ-Bus')->assertSee('data-island="sortable-list"', false);
    $this->get("/admin/projects/{$project->id}/edit")->assertOk()->assertSee('Bus booking');

    $this->put("/admin/projects/{$project->id}", [
        'title' => 'EZ-Bus', 'slug' => 'ez-bus', 'category' => 'Transport', 'description' => 'Updated',
        'highlights' => '', 'tech' => ['Laravel', 'MySQL'], 'href' => 'https://ezbus.example', 'is_visible' => '0',
    ])->assertRedirect('/admin/projects');

    $project->refresh();
    expect($project->description)->toBe('Updated')
        ->and($project->highlights)->toBe([])
        ->and($project->tech)->toBe(['Laravel', 'MySQL'])
        ->and($project->is_visible)->toBeFalse();
});

it('validates required fields and urls', function () {
    $this->post('/admin/projects', ['title' => '', 'href' => 'not a url'])
        ->assertSessionHasErrors(['title', 'category', 'description', 'href']);
});

it('syncs skills from the tags field in order', function () {
    $this->post('/admin/skill-groups', ['title' => 'Development', 'items' => ['PHP', 'Laravel']])->assertRedirect();
    $group = SkillGroup::sole();

    $this->put("/admin/skill-groups/{$group->id}", ['title' => 'Development', 'items' => ['Laravel', 'React']])->assertRedirect();

    expect($group->fresh()->skills->pluck('name')->all())->toBe(['Laravel', 'React']);
});

it('allows social links without a url and slugs categories', function () {
    $this->post('/admin/social-links', ['label' => 'GitHub', 'url' => ''])->assertRedirect();
    $this->post('/admin/travel-categories', ['name' => 'Road Trips'])->assertRedirect();

    expect(SocialLink::sole()->url)->toBeNull()
        ->and(TravelCategory::sole()->slug)->toBe('road-trips');
});

it('deletes via JSON for the sortable list and 404s unknown resources', function () {
    $project = Project::create(['slug' => 'p', 'title' => 'P', 'category' => 'c', 'description' => 'd']);

    $this->deleteJson("/admin/projects/{$project->id}")->assertNoContent();
    expect(Project::count())->toBe(0);

    $this->get('/admin/unknown')->assertNotFound();
});

it('creates, lists and renders forms for every resource', function (string $key, array $payload) {
    $definition = AdminResources::find($key);

    $this->post("/admin/{$key}", $payload)->assertRedirect("/admin/{$key}")->assertSessionHasNoErrors();

    $record = $definition::model()::query()->firstOrFail();

    $this->get("/admin/{$key}")->assertOk();
    $this->get("/admin/{$key}/create")->assertOk();
    $this->get("/admin/{$key}/{$record->getKey()}/edit")->assertOk();
})->with([
    'projects' => ['projects', ['title' => 'P', 'category' => 'c', 'description' => 'd']],
    'services' => ['services', ['title' => 'S', 'body' => 'b']],
    'timeline' => ['timeline', ['title' => 'T', 'detail' => 'd']],
    'skill-groups' => ['skill-groups', ['title' => 'Dev', 'items' => ['PHP']]],
    'creative-items' => ['creative-items', ['title' => 'C', 'key' => 'graphic', 'discipline' => 'Design', 'shape' => 'tall']],
    'travel-photos' => ['travel-photos', ['theme' => 'Alps', 'key' => 'alps', 'aspect' => 'landscape']],
    'nav-links' => ['nav-links', ['label' => 'Travel', 'href' => '/travel', 'is_visible' => '1']],
    'social-links' => ['social-links', ['label' => 'GitHub']],
    'travel-categories' => ['travel-categories', ['name' => 'Road Trips']],
]);

it('covers every registered resource in the dataset', function () {
    expect(AdminResources::keys())->toHaveCount(9);
});
