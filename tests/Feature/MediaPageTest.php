<?php

use App\Models\Media;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\UploadLimit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    config(['portfolio.media.disk' => 'public']);
    $this->actingAs(User::factory()->create());
});

it('redirects guests to the login page', function () {
    Auth::logout();

    $this->get('/admin/media')->assertRedirect('/admin/login');
    $this->get('/admin/media/picker')->assertRedirect('/admin/login');
});

it('renders the library as plain HTML without a React island', function () {
    $media = Media::factory()->create(['original_name' => 'langtang.jpg']);

    $this->get('/admin/media')
        ->assertOk()
        ->assertSee('Media library')
        ->assertSee('langtang.jpg')
        ->assertDontSee('data-island', false)
        ->assertSee('js/media-upload.js', false)
        ->assertSee('data-compress', false);
});

it('searches by file name and alt text', function () {
    Media::factory()->create(['original_name' => 'langtang.jpg', 'alt' => null]);
    Media::factory()->create(['original_name' => 'other.jpg', 'alt' => 'Mountain valley']);
    Media::factory()->create(['original_name' => 'unrelated.jpg', 'alt' => null]);

    $this->get('/admin/media?search=langtang')->assertSee('langtang.jpg')->assertDontSee('other.jpg');
    $this->get('/admin/media?search=valley')->assertSee('other.jpg')->assertDontSee('unrelated.jpg');
});

it('opens a file in the detail drawer with its usages', function () {
    $media = Media::factory()->create(['original_name' => 'cover.jpg']);
    Project::create(['slug' => 'sathipro', 'title' => 'SathiPro', 'category' => 'c', 'description' => 'd', 'cover_media_id' => $media->id]);

    $this->get("/admin/media?selected={$media->id}")
        ->assertOk()
        ->assertSee('Save alt text')
        ->assertSee('Delete file')
        ->assertSee('project: SathiPro');
});

it('uploads files and returns to the library', function () {
    $this->from('/admin/media')
        ->post('/admin/media', ['files' => [UploadedFile::fake()->image('new.jpg', 800, 600)]])
        ->assertRedirect('/admin/media')
        ->assertSessionHas('status', 'File uploaded.');

    expect(Media::query()->where('original_name', 'new.jpg')->exists())->toBeTrue();
});

it('rejects uploads that are not an allowed type', function () {
    $this->post('/admin/media', ['files' => [UploadedFile::fake()->createWithContent('run.php', '<?php echo 1;')]])
        ->assertSessionHasErrors('files.0');

    expect(Media::query()->count())->toBe(0);
});

it('saves alt text', function () {
    $media = Media::factory()->create();

    $this->patch("/admin/media/{$media->id}", ['alt' => 'A valley'])
        ->assertRedirect("/admin/media?selected={$media->id}");

    expect($media->fresh()->alt)->toBe('A valley');
});

it('deletes an unused file', function () {
    $media = Media::factory()->create();

    $this->delete("/admin/media/{$media->id}")->assertRedirect('/admin/media');

    expect(Media::query()->find($media->id))->toBeNull();
});

it('refuses to delete a file that is still in use and lists where', function () {
    $media = Media::factory()->create();
    SiteSetting::write('copy.aboutIntro.image1_media_id', $media->id);

    $this->delete("/admin/media/{$media->id}")
        ->assertRedirect("/admin/media?selected={$media->id}")
        ->assertSessionHas('in_use');

    expect(Media::query()->find($media->id))->not->toBeNull();

    $this->withSession(['in_use' => [['type' => 'setting', 'id' => 1, 'label' => 'copy.aboutIntro.image1_media_id']]])
        ->get("/admin/media?selected={$media->id}")
        ->assertSee('This file is still in use')
        ->assertSee('setting: copy.aboutIntro.image1_media_id');
});

it('serves the picker page with selectable items and an images-only filter', function () {
    Media::factory()->create(['original_name' => 'photo.jpg', 'mime_type' => 'image/jpeg']);
    Media::factory()->create(['original_name' => 'cv.pdf', 'mime_type' => 'application/pdf', 'extension' => 'pdf']);

    $this->get('/admin/media/picker')->assertOk()->assertSee('photo.jpg')->assertSee('cv.pdf')->assertSee('picker-item', false);
    $this->get('/admin/media/picker?type=image')->assertSee('photo.jpg')->assertDontSee('cv.pdf');
});

it('shows server flashes as toasts on every admin page', function () {
    $this->withSession(['status' => 'Settings saved.'])->get('/admin/settings')
        ->assertOk()
        ->assertSee('id="toast-region"', false)
        ->assertSee('window.adminToast("Settings saved."', false)
        ->assertDontSee('role="alert"', false);

    $this->put('/admin/settings', ['site_name' => ''])->assertSessionHasErrors('site_name');
    $this->followingRedirects()->from('/admin/settings')->put('/admin/settings', ['site_name' => ''])
        ->assertSee('The site name field is required.');
});

it('tells the upload script the server file-size limit', function () {
    $this->get('/admin/media')->assertSee('data-max-bytes="'.UploadLimit::bytes().'"', false);

    expect(UploadLimit::toBytes('2M'))->toBe(2097152)
        ->and(UploadLimit::toBytes('1G'))->toBe(1073741824)
        ->and(UploadLimit::toBytes('-1'))->toBe(PHP_INT_MAX)
        ->and(UploadLimit::bytes())->toBeLessThanOrEqual(config('portfolio.media.max_upload_kb') * 1024);
});

it('formats file sizes without the intl extension', function () {
    expect((new Media(['size_bytes' => 0]))->humanSize())->toBe('0 B')
        ->and((new Media(['size_bytes' => 512]))->humanSize())->toBe('512 B')
        ->and((new Media(['size_bytes' => 1536]))->humanSize())->toBe('1.5 KB')
        ->and((new Media(['size_bytes' => 2 * 1024 * 1024]))->humanSize())->toBe('2 MB');
});

it('serves media files through Laravel when the storage link is missing', function () {
    Storage::fake('public');
    Storage::disk('public')->put('media/2026/12/a-thumb.webp', 'binary');

    $this->get('/storage/media/2026/12/a-thumb.webp')->assertOk();
    $this->get('/storage/media/2026/12/missing.webp')->assertNotFound();
    $this->get('/storage/../.env')->assertNotFound();
});
