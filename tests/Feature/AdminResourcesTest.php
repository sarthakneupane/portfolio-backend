<?php

use App\Admin\AdminResources;
use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\Project;
use App\Models\SkillGroup;
use App\Models\SocialLink;
use App\Models\TravelCategory;
use App\Models\TravelPhoto;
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

    $this->get('/admin/projects')->assertOk()->assertSee('EZ-Bus')->assertSee('data-sortable', false);
    $this->get("/admin/projects/{$project->id}/edit")->assertRedirect("/admin/projects?open=edit-{$project->id}");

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

    if ($definition::usesModal()) {
        // Add and edit open dialogs on the list page; the old form URLs deep-link into them.
        $this->get("/admin/{$key}/create")->assertRedirect("/admin/{$key}?open=create");
        $this->get("/admin/{$key}/{$record->getKey()}/edit")->assertRedirect("/admin/{$key}?open=edit-{$record->getKey()}");
        $this->get("/admin/{$key}?open=create")->assertOk()->assertSee('id="resource-modal-create"', false);
        $this->get("/admin/{$key}")->assertSee("id=\"resource-modal-edit-{$record->getKey()}\"", false)->assertSee('aria-label="Edit', false);
    } else {
        $this->get("/admin/{$key}/create")->assertOk();
        $this->get("/admin/{$key}/{$record->getKey()}/edit")->assertOk();
    }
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

it('reopens the dialog with its errors and input after a failed save', function () {
    $project = Project::create(['slug' => 'p', 'title' => 'Keep me', 'category' => 'c', 'description' => 'd']);

    $this->from('/admin/projects')
        ->put("/admin/projects/{$project->id}", ['_modal' => "edit-{$project->id}", 'title' => '', 'category' => 'c', 'description' => 'typed text'])
        ->assertRedirect('/admin/projects');

    $this->get('/admin/projects')
        ->assertSee("resource-modal-edit-{$project->id}", false)
        ->assertSee('typed text')
        ->assertSee('The title field is required.');
});

it('shows old input only in the dialog that was submitted', function () {
    $a = Project::create(['slug' => 'a', 'title' => 'Alpha', 'category' => 'c', 'description' => 'desc A']);
    Project::create(['slug' => 'b', 'title' => 'Beta', 'category' => 'c', 'description' => 'desc B']);

    $this->from('/admin/projects')
        ->put("/admin/projects/{$a->id}", ['_modal' => "edit-{$a->id}", 'title' => '', 'category' => 'c', 'description' => 'changed A'])
        ->assertSessionHasErrors('title');

    $this->get('/admin/projects')->assertSee('changed A')->assertSee('desc B')->assertSee('Beta');
});

it('keeps travel photos on a full-page form with an icon edit button', function () {
    $photo = TravelPhoto::create(['theme' => 'Alps', 'key' => 'alps', 'aspect' => 'landscape']);

    $this->get('/admin/travel-photos')->assertOk()->assertDontSee('resource-modal-', false)->assertSee('>edit<', false);
    $this->get("/admin/travel-photos/{$photo->id}/edit")->assertOk()->assertSee('lg:grid-cols-[minmax(0,1fr)_20rem]', false);
    $this->get('/admin/settings')->assertOk()->assertSee('lg:grid-cols-[minmax(0,1fr)_20rem]', false);
});

it('asks for confirmation in a dialog instead of the browser alert before deleting', function () {
    Project::create(['slug' => 'p', 'title' => 'Sure?', 'category' => 'c', 'description' => 'd']);

    $this->get('/admin/projects')->assertOk()
        ->assertSee('data-confirm="Delete “Sure?”? This cannot be undone."', false)
        ->assertSee('id="confirm-dialog"', false)
        ->assertDontSee('confirm(', false);
});

it('renders client-side search on sortable lists and a status filter on articles', function () {
    Project::create(['slug' => 'p', 'title' => 'Findable', 'category' => 'c', 'description' => 'd']);

    $this->get('/admin/projects')->assertOk()
        ->assertSee('data-filter-search', false)
        ->assertSee('data-search="findable c"', false)
        ->assertDontSee('<select data-filter-status', false);

    Article::create(['type' => ArticleType::Note, 'slug' => 'n', 'title' => 'Note', 'excerpt' => 'e', 'category' => 'Eng', 'topic' => 'T', 'status' => ArticleStatus::Draft, 'blocks' => []]);

    $this->get('/admin/notes')->assertOk()
        ->assertSee('<select data-filter-status', false)
        ->assertSee('data-status="draft"', false);
});
