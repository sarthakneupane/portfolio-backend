<?php

use App\Models\Media;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    config(['portfolio.media.disk' => 'public']);
});

it('rejects guests with 401', function () {
    $this->getJson('/admin/api/media')->assertUnauthorized();
    $this->postJson('/admin/api/reorder', [])->assertUnauthorized();
});

it('uploads, lists, searches and updates media', function () {
    $this->actingAs(User::factory()->create());

    $this->post('/admin/api/media', ['files' => [UploadedFile::fake()->image('everest.jpg', 1200, 800), UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n%%EOF\n")]], ['Accept' => 'application/json'])
        ->assertCreated()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.is_image', true)
        ->assertJsonPath('data.1.thumb', null);

    $this->getJson('/admin/api/media?type=image')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1);
    $this->getJson('/admin/api/media?search=cv')->assertOk()->assertJsonPath('data.0.original_name', 'cv.pdf');

    $id = Media::where('original_name', 'everest.jpg')->value('id');
    $this->patchJson("/admin/api/media/{$id}", ['alt' => 'Everest at dusk'])->assertOk()->assertJsonPath('data.alt', 'Everest at dusk');
});

it('refuses disallowed uploads', function () {
    $this->actingAs(User::factory()->create());

    $this->post('/admin/api/media', ['files' => [UploadedFile::fake()->create('logo.svg', 2, 'image/svg+xml')]], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('files.0');
});

it('protects media in use and deletes unused media', function () {
    $this->actingAs(User::factory()->create());
    $used = Media::factory()->create();
    $unused = Media::factory()->create();
    Project::create(['slug' => 'p', 'title' => 'Project', 'category' => 'c', 'description' => 'd', 'cover_media_id' => $used->id]);

    $this->getJson("/admin/api/media/{$used->id}/usages")->assertOk()->assertJsonPath('data.0.label', 'Project');
    $this->deleteJson("/admin/api/media/{$used->id}")->assertStatus(409)->assertJsonPath('usages.0.type', 'project');
    $this->deleteJson("/admin/api/media/{$unused->id}")->assertNoContent();

    expect($unused->fresh()->trashed())->toBeTrue();
});

it('saves drag-and-drop order for allowed resources only', function () {
    $this->actingAs(User::factory()->create());
    $a = Project::create(['slug' => 'a', 'title' => 'A', 'category' => 'c', 'description' => 'd']);
    $b = Project::create(['slug' => 'b', 'title' => 'B', 'category' => 'c', 'description' => 'd']);

    $this->postJson('/admin/api/reorder', ['resource' => 'projects', 'ids' => [$b->id, $a->id]])->assertOk();
    expect(Project::ordered()->pluck('slug')->all())->toBe(['b', 'a']);

    $this->postJson('/admin/api/reorder', ['resource' => 'users', 'ids' => [1]])->assertUnprocessable();
});
