# Travel Galleries, Lightbox and Upload Compression Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let a travel story and a travel photo ("frame") hold many images, show them as a story gallery and as clickable album frames with a lightbox, and compress images in the browser to about 500 KB before upload.

**Architecture:** A polymorphic `gallery_items` table (owner = `TravelPhoto` or travel `Article`) ordered by `sort_order`, edited through one new admin island that submits a JSON id list in a hidden input (same pattern as the block editor). The public API adds optional `thumb`/`medium` sizes and a `gallery` list; the Next.js site renders thumbnails server-side and opens a self-built client lightbox. Compression is a pure planning module plus a canvas/WebP encoder wired into the shared `MediaBrowser` upload.

**Tech Stack:** Laravel 13 / PHP 8.4 / Pest 5 / Pint (backend `C:\projects\my-portfolio\backend`, branch `feature/frontend-integration`); React 19 + antd 6 + dnd-kit + Vite 8 (admin islands); Next.js 16.4 with `cacheComponents: true`, Tailwind 4, `node --test` (frontend `C:\projects\my-portfolio\frontend`, branch `feature/api-integration`).

**Spec:** `backend/docs/superpowers/specs/2026-12-13-travel-galleries-and-image-compression-design.md`

## Global Constraints

- No new composer or npm dependencies; the lightbox and compressor are written in-house (spec §2).
- At most **40** images per gallery; no per-image captions; alt text comes from the media library (spec §1).
- Compression: target **500 KB** (`500 * 1024`), longest edge ≤ **2000 px**, never below **1200 px**, WebP, quality start **0.85**, floor **0.5**, step **0.07**, scale step **0.85**; skip PDFs/GIFs/other non-raster types, files already ≤ 500 KB with longest edge ≤ 2000 px, and any decode failure; upload the original if the result is not smaller; at most **2** images compress at once (spec §7).
- The server limit `MEDIA_MAX_UPLOAD_KB` (20480) and the 20-files-per-request cap stay unchanged.
- Card/grid images use the `medium` (1024 px) size, the lightbox strip uses `thumb` (400 px), the lightbox main image uses `src` (1920 px) (spec §6).
- All API additions are optional: the frontend must tolerate missing `thumb`, `medium`, `gallery`.
- Gallery saves must refresh the site: `site` tag for a travel photo, `articles` for a story (spec §3), via `FrontendRevalidator`.
- A media file in any gallery must be reported by `MediaUsage` so it cannot be deleted.
- Backend rules (`backend/CLAUDE.md`): follow sibling conventions; curly braces; explicit types; PHPDoc over inline comments; create PHP files with `php artisan make:*` where one exists (`--no-interaction`); tests via `php artisan make:test --pest Name --no-interaction`; run the narrowest tests with `php artisan test --compact <path>`; run `vendor/bin/pint --dirty --format agent` after PHP changes; never delete tests.
- Frontend rules (`frontend/AGENTS.md`): this is Next 16.4 with `cacheComponents`; read `node_modules/next/dist/docs/` before writing async/cache code. Never stage `frontend/AGENTS.md`.
- `php`, `composer`, `vendor/bin/*` only work in the **PowerShell** tool. Git is `C:\Program Files\Git\cmd\git.exe` (also on PATH in Bash).
- Commit with explicit paths only (never `git add -A`/`.`): the backend has an untracked `my_portfolio` file and an unrelated uncommitted fix in `app/Models/Media.php` and `tests/Feature/MediaPipelineTest.php`; the frontend has an unrelated uncommitted `components/SocialLinks.tsx`. Do not include those. End every commit message with `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`.
- Never commit env files or secrets.

## File Structure

Backend (`backend/`):
- Create `database/migrations/<ts>_create_gallery_items_table.php` — table.
- Create `app/Models/GalleryItem.php` — row model (`media()`, `galleryable()`).
- Create `app/Models/Concerns/HasGallery.php` — `gallery()`, `galleryMediaIds()`, `syncGallery()`, `galleryImages()`, delete cleanup.
- Create `app/Support/GalleryField.php` — parse/validate/preview of the submitted JSON id list.
- Modify `app/Models/Article.php`, `app/Models/TravelPhoto.php` (use `HasGallery`); `app/Services/Media/MediaUsage.php`.
- Modify `app/Admin/Resources/TravelPhotos.php`, `app/Http/Controllers/Admin/ResourceController.php`, `resources/views/admin/partials/field.blade.php`, `app/Http/Controllers/Admin/ArticleController.php`, `app/Http/Requests/Admin/ArticleRequest.php`, `resources/views/admin/articles/form.blade.php`.
- Modify `app/Support/ImageRef.php`, `app/Http/Controllers/Api/V1/SiteController.php`, `app/Http/Controllers/Api/V1/ArticleController.php`, `app/Http/Resources/Api/ArticleResource.php`, `app/Support/PageCopy.php`.
- Create `resources/js/lib/compressPlan.js` (+ `compressPlan.test.mjs`), `resources/js/lib/compressImage.js`.
- Modify `resources/js/islands/MediaBrowser.jsx`; create `resources/js/islands/MediaGalleryPicker.jsx`; modify `resources/js/islands.jsx`.
- Tests: `tests/Feature/GalleryTest.php`, `tests/Feature/AdminGalleryTest.php`; additions to `PublicApiTest.php`, `PageCopyTest.php`.

Frontend (`frontend/`):
- Modify `types/common.ts`, `types/travel.ts`, `data/copy.ts`.
- Create `lib/gallery.ts` + `lib/gallery.test.mjs` — pure helpers.
- Create `components/Lightbox.tsx`, `components/GalleryTrigger.tsx`, `components/StoryGallery.tsx`.
- Modify `components/TravelJournal.tsx`, `components/ArticleLayout.tsx`, `app/travel/[slug]/page.tsx`.

---

### Task 1: Gallery data layer (table, models, usage protection, revalidation)

**Files:**
- Create: migration (via artisan), `app/Models/GalleryItem.php` (via artisan), `app/Models/Concerns/HasGallery.php`
- Modify: `app/Models/Article.php`, `app/Models/TravelPhoto.php`, `app/Services/Media/MediaUsage.php`
- Test: `tests/Feature/GalleryTest.php`

**Interfaces:**
- Produces: table `gallery_items(id, galleryable_type, galleryable_id, media_id, sort_order, timestamps)`; `App\Models\GalleryItem` (`media()`, `galleryable()`); trait `App\Models\Concerns\HasGallery` used by `Article` and `TravelPhoto` with `gallery(): MorphMany` (ordered), `galleryMediaIds(): list<int>`, `syncGallery(array $mediaIds): void` (de-duplicates, keeps order, removes dropped, queues `FrontendTags::forModel(static::class)`), and — added in Task 3 — `galleryImages(MediaLookup, string): array`.

- [ ] **Step 1: Scaffold with artisan** (PowerShell, in `C:\projects\my-portfolio\backend`)

```powershell
php artisan make:model GalleryItem --migration --no-interaction
php artisan make:test --pest GalleryTest --no-interaction
php artisan make:trait Models/Concerns/HasGallery --no-interaction
```
If `make:trait` is unavailable, `php artisan make:class Models/Concerns/HasGallery --no-interaction` and change `class` to `trait`. Rename the generated migration file so its class creates `gallery_items` if the generator named it differently.

- [ ] **Step 2: Write the failing tests** — replace `tests/Feature/GalleryTest.php`:

```php
<?php

use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\GalleryItem;
use App\Models\Media;
use App\Models\TravelPhoto;
use App\Services\Media\MediaUsage;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function galleryFrame(): TravelPhoto
{
    return TravelPhoto::create(['key' => 'road', 'theme' => 'Roads', 'aspect' => 'landscape']);
}

function galleryStory(): Article
{
    return Article::create([
        'type' => ArticleType::Travel, 'slug' => 'langtang', 'title' => 'Langtang', 'excerpt' => 'A trek',
        'category' => 'Trekking', 'destination' => 'Nepal', 'blocks' => [],
    ]);
}

it('stores gallery images in the given order and collapses duplicates', function () {
    $photo = galleryFrame();
    [$a, $b, $c] = Media::factory()->count(3)->create()->all();

    $photo->syncGallery([$c->id, $a->id, $c->id, $b->id]);

    expect($photo->fresh()->galleryMediaIds())->toBe([$c->id, $a->id, $b->id]);
});

it('drops removed images, reorders kept ones and can clear the gallery', function () {
    $story = galleryStory();
    [$a, $b, $c] = Media::factory()->count(3)->create()->all();
    $story->syncGallery([$a->id, $b->id, $c->id]);

    $story->syncGallery([$c->id, $a->id]);
    expect($story->fresh()->galleryMediaIds())->toBe([$c->id, $a->id])
        ->and(GalleryItem::count())->toBe(2);

    $story->syncGallery([]);
    expect($story->fresh()->galleryMediaIds())->toBe([])
        ->and(GalleryItem::count())->toBe(0);
});

it('removes the gallery rows when the owner is deleted', function () {
    $photo = galleryFrame();
    $photo->syncGallery([Media::factory()->create()->id]);

    $photo->delete();

    expect(GalleryItem::count())->toBe(0);
});

it('reports gallery images as media usages', function () {
    $photo = galleryFrame();
    $story = galleryStory();
    $media = Media::factory()->create();
    $photo->syncGallery([$media->id]);
    $story->syncGallery([$media->id]);

    $usages = app(MediaUsage::class)->find($media);

    expect($usages)->toContain(['type' => 'travel_photo', 'id' => $photo->id, 'label' => 'Roads'])
        ->and($usages)->toContain(['type' => 'article', 'id' => $story->id, 'label' => 'Langtang']);
});

it('queues the owner cache tags when the gallery changes', function () {
    config(['portfolio.revalidate.secret' => null, 'portfolio.frontend_url' => 'http://next.test']);
    $photo = galleryFrame();
    $story = galleryStory();
    $media = Media::factory()->create();
    config(['portfolio.revalidate.secret' => 's3cret']);
    Http::fake();

    $photo->syncGallery([$media->id]);
    app()->terminate();
    Http::assertSent(fn (Request $request) => $request['tags'] === ['site']);

    $story->syncGallery([$media->id]);
    app()->terminate();
    Http::assertSent(fn (Request $request) => $request['tags'] === ['articles']);
});
```

- [ ] **Step 3: Run to verify failure**

Run (PowerShell): `php artisan test --compact tests/Feature/GalleryTest.php`
Expected: FAIL (`syncGallery` undefined / table missing).

- [ ] **Step 4: Migration** — body of the new migration:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gallery_items', function (Blueprint $table) {
            $table->id();
            $table->morphs('galleryable');
            $table->foreignId('media_id')->constrained('media');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['galleryable_type', 'galleryable_id', 'media_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_items');
    }
};
```

- [ ] **Step 5: Model** — `app/Models/GalleryItem.php`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['galleryable_type', 'galleryable_id', 'media_id', 'sort_order'])]
class GalleryItem extends Model
{
    /** @return BelongsTo<Media, $this> */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    /** @return MorphTo<Model, $this> */
    public function galleryable(): MorphTo
    {
        return $this->morphTo();
    }
}
```
If artisan generated a factory/seeder you do not need, delete only those generated stubs.

- [ ] **Step 6: Trait** — `app/Models/Concerns/HasGallery.php`:

```php
<?php

namespace App\Models\Concerns;

use App\Models\GalleryItem;
use App\Services\FrontendRevalidator;
use App\Support\FrontendTags;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * An ordered list of extra images (the gallery) owned by a travel photo or travel story.
 */
trait HasGallery
{
    public static function bootHasGallery(): void
    {
        static::deleting(function ($model) {
            $model->gallery()->reorder()->delete();
        });
    }

    /** @return MorphMany<GalleryItem, $this> */
    public function gallery(): MorphMany
    {
        return $this->morphMany(GalleryItem::class, 'galleryable')->orderBy('sort_order')->orderBy('id');
    }

    /** @return list<int> */
    public function galleryMediaIds(): array
    {
        return $this->gallery->pluck('media_id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /**
     * Replace the gallery with these media ids, in this order (duplicates collapse).
     *
     * @param  list<int|string>  $mediaIds
     */
    public function syncGallery(array $mediaIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $mediaIds)));

        $this->gallery()->reorder()->whereNotIn('media_id', $ids)->delete();

        foreach ($ids as $position => $mediaId) {
            $this->gallery()->updateOrCreate(['media_id' => $mediaId], ['sort_order' => $position]);
        }

        $this->unsetRelation('gallery');
        app(FrontendRevalidator::class)->queue(...FrontendTags::forModel(static::class));
    }
}
```

- [ ] **Step 7: Use the trait** — in `app/Models/Article.php` add `use App\Models\Concerns\HasGallery;` and change `use HasSortOrder;` to `use HasGallery, HasSortOrder;`. In `app/Models/TravelPhoto.php` the same change (add the import and `use HasGallery, HasSortOrder;`).

- [ ] **Step 8: MediaUsage** — in `app/Services/Media/MediaUsage.php` add `use App\Models\GalleryItem;` and, directly after the `Article::query()->where('cover_media_id', $id)` line, insert:

```php
        GalleryItem::query()->where('media_id', $id)->with('galleryable')->get()->each(function (GalleryItem $item) use ($add) {
            $owner = $item->galleryable;

            if ($owner instanceof TravelPhoto) {
                $add('travel_photo', $owner->id, $owner->theme);
            } elseif ($owner instanceof Article) {
                $add('article', $owner->id, $owner->title);
            }
        });
```

- [ ] **Step 9: Migrate and run tests**

```powershell
php artisan migrate --no-interaction
php artisan test --compact tests/Feature/GalleryTest.php tests/Feature/MediaPipelineTest.php tests/Feature/SchemaTest.php
vendor/bin/pint --dirty --format agent
```
Expected: all pass (`migrate` also updates the local dev DB; this only adds a table). If `SchemaTest` lists tables explicitly and fails, add `gallery_items` to its expectation.

- [ ] **Step 10: Commit**

```bash
cd /c/projects/my-portfolio/backend
git add database/migrations app/Models/GalleryItem.php app/Models/Concerns/HasGallery.php app/Models/Article.php app/Models/TravelPhoto.php app/Services/Media/MediaUsage.php tests/Feature/GalleryTest.php tests/Feature/SchemaTest.php
git commit -m "feat: add ordered gallery images for travel photos and stories"
```
(Omit `SchemaTest.php` if unchanged; check `git status` for any other generated file you intentionally created, e.g. a factory, and add it by path.)

---

### Task 2: Admin forms — gallery field for travel photos and stories

**Files:**
- Create: `app/Support/GalleryField.php` (via `php artisan make:class Support/GalleryField --no-interaction`)
- Modify: `app/Admin/Resources/TravelPhotos.php`, `app/Http/Controllers/Admin/ResourceController.php`, `resources/views/admin/partials/field.blade.php`, `app/Http/Controllers/Admin/ArticleController.php`, `app/Http/Requests/Admin/ArticleRequest.php`, `resources/views/admin/articles/form.blade.php`
- Test: `tests/Feature/AdminGalleryTest.php` (`php artisan make:test --pest AdminGalleryTest --no-interaction`)

**Interfaces:**
- Consumes: `HasGallery::syncGallery(array)`, `galleryMediaIds()` (Task 1).
- Produces: form field name `gallery_media_ids` carrying a JSON array string of media ids (e.g. `"[3,1,2]"`); `App\Support\GalleryField::MAX = 40`, `GalleryField::parse(mixed $value): list<int>` (array or JSON string → unique ints), `GalleryField::previews(array $ids): list<array>` (admin `MediaResource` arrays in id order), `GalleryField::rules(): array`; field type `gallery` rendering `<x-island name="media-gallery-picker" :props="['name' => string, 'items' => list<media preview>, 'max' => 40]">` (the island itself is built in Task 6).

- [ ] **Step 1: Write the failing tests** — `tests/Feature/AdminGalleryTest.php`:

```php
<?php

use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\Media;
use App\Models\TravelPhoto;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

function framePayload(array $overrides = []): array
{
    return ['theme' => 'Roads', 'key' => 'road', 'aspect' => 'landscape', 'media_id' => '', ...$overrides];
}

function galleryStoryPayload(array $overrides = []): array
{
    return [
        'title' => 'Langtang', 'slug' => '', 'subtitle' => '', 'excerpt' => 'A trek.', 'category' => 'Trekking',
        'destination' => 'Nepal', 'status' => 'draft', 'featured' => '0', 'published_at' => '', 'reading_time' => '',
        'cover_media_id' => '', 'blocks' => json_encode([['type' => 'heading', 'text' => 'Overview']]),
        ...$overrides,
    ];
}

it('saves a travel photo gallery in order and reloads it in the form', function () {
    [$a, $b] = Media::factory()->count(2)->create()->all();

    $this->post('/admin/travel-photos', framePayload(['gallery_media_ids' => json_encode([$b->id, $a->id, $b->id])]))
        ->assertRedirect('/admin/travel-photos');

    $photo = TravelPhoto::sole();
    expect($photo->galleryMediaIds())->toBe([$b->id, $a->id]);

    $this->get("/admin/travel-photos/{$photo->id}/edit")
        ->assertOk()
        ->assertSee('media-gallery-picker', false)
        ->assertSee($a->original_name);

    $this->put("/admin/travel-photos/{$photo->id}", framePayload(['gallery_media_ids' => '[]']))->assertRedirect();
    expect($photo->fresh()->galleryMediaIds())->toBe([]);
});

it('rejects galleries that are too large, unknown, non-image or malformed', function () {
    $pdf = Media::factory()->create(['mime_type' => 'application/pdf', 'extension' => 'pdf']);
    $tooMany = Media::factory()->count(41)->create()->pluck('id')->all();

    $this->post('/admin/travel-photos', framePayload(['gallery_media_ids' => json_encode($tooMany)]))->assertSessionHasErrors('gallery_media_ids');
    $this->post('/admin/travel-photos', framePayload(['gallery_media_ids' => json_encode([999999])]))->assertSessionHasErrors('gallery_media_ids');
    $this->post('/admin/travel-photos', framePayload(['gallery_media_ids' => json_encode([$pdf->id])]))->assertSessionHasErrors('gallery_media_ids');
    $this->post('/admin/travel-photos', framePayload(['gallery_media_ids' => 'not json']))->assertSessionHasErrors('gallery_media_ids');

    expect(TravelPhoto::count())->toBe(0);
});

it('saves a travel story gallery and refuses one on notes', function () {
    [$a, $b] = Media::factory()->count(2)->create()->all();

    $this->post('/admin/travel', galleryStoryPayload(['gallery_media_ids' => json_encode([$a->id, $b->id])]))
        ->assertRedirect('/admin/travel');

    $story = Article::sole();
    expect($story->type)->toBe(ArticleType::Travel)
        ->and($story->galleryMediaIds())->toBe([$a->id, $b->id]);

    $this->get("/admin/travel/{$story->id}/edit")->assertOk()->assertSee('media-gallery-picker', false);

    $note = galleryStoryPayload(['topic' => 'Engineering', 'gallery_media_ids' => json_encode([$a->id])]);
    unset($note['destination'], $note['featured']);
    $this->post('/admin/notes', $note)->assertSessionHasErrors('gallery_media_ids');
});
```

- [ ] **Step 2: Run to verify failure**

Run: `php artisan test --compact tests/Feature/AdminGalleryTest.php` — Expected: FAIL.

- [ ] **Step 3: `GalleryField`** — `app/Support/GalleryField.php`:

```php
<?php

namespace App\Support;

use App\Http\Resources\Admin\MediaResource;
use App\Models\Media;
use Closure;

/**
 * Reads, validates and previews the `gallery_media_ids` admin field (a JSON list of media ids).
 */
final class GalleryField
{
    public const MAX = 40;

    /**
     * @return list<int>
     */
    public static function parse(mixed $value): array
    {
        $decoded = is_string($value) ? json_decode($value, true) : $value;

        if (! is_array($decoded)) {
            return [];
        }

        return array_values(array_unique(array_map('intval', array_filter($decoded, 'is_numeric'))));
    }

    /**
     * @param  list<int>  $ids
     * @return list<array<string, mixed>>
     */
    public static function previews(array $ids): array
    {
        $media = Media::query()->whereIn('id', $ids)->get()->keyBy('id');

        return collect($ids)
            ->map(fn (int $id) => $media->get($id))
            ->filter()
            ->map(fn (Media $item) => (new MediaResource($item))->resolve())
            ->values()
            ->all();
    }

    /**
     * @return list<mixed>
     */
    public static function rules(): array
    {
        return ['nullable', 'string', function (string $attribute, mixed $value, Closure $fail): void {
            $decoded = json_decode((string) $value, true);

            if (! is_array($decoded) || ! array_is_list($decoded) || count(array_filter($decoded, 'is_numeric')) !== count($decoded)) {
                $fail('The gallery could not be read. Reload the page and try again.');

                return;
            }

            $ids = self::parse($decoded);

            if (count($ids) > self::MAX) {
                $fail('A gallery can hold at most '.self::MAX.' images.');

                return;
            }

            $found = Media::query()->whereIn('id', $ids)->where('mime_type', 'like', 'image/%')->count();

            if ($found !== count($ids)) {
                $fail('One or more gallery images no longer exist or are not images.');
            }
        }];
    }
}
```

- [ ] **Step 4: Travel photos resource** — in `app/Admin/Resources/TravelPhotos.php`: add `use App\Support\GalleryField;`, add this entry to the end of `fields()`:

```php
            ['name' => 'gallery_media_ids', 'label' => 'Gallery images', 'type' => 'gallery', 'hint' => 'Extra photos shown when this frame is opened. The photo above is the cover and is always shown first.'],
```
add to `rules()` array: `'gallery_media_ids' => GalleryField::rules(),` and add these two methods to the class:

```php
    public static function values(Model $record): array
    {
        return [
            ...parent::values($record),
            'gallery_media_ids' => $record instanceof TravelPhoto ? $record->galleryMediaIds() : [],
        ];
    }

    public static function save(Model $record, array $data): void
    {
        $hasGallery = array_key_exists('gallery_media_ids', $data);
        $ids = GalleryField::parse($data['gallery_media_ids'] ?? null);
        unset($data['gallery_media_ids']);

        parent::save($record, $data);

        if ($hasGallery && $record instanceof TravelPhoto) {
            $record->syncGallery($ids);
        }
    }
```

- [ ] **Step 5: Generic resource form previews** — in `app/Http/Controllers/Admin/ResourceController.php` add `use App\Support\GalleryField;` and replace the whole `form()` method with:

```php
    private function form(string $definition, Model $record): View
    {
        $values = $definition::values($record);
        $fields = collect($definition::fields());
        $mediaFields = $fields->where('type', 'media')->pluck('name');
        $galleryFields = $fields->where('type', 'gallery')->pluck('name');
        $ids = $mediaFields->map(fn (string $name) => (int) old($name, $values[$name] ?? 0))->filter();
        $media = Media::query()->whereIn('id', $ids)->get()->keyBy('id');

        $previews = $mediaFields->mapWithKeys(function (string $name) use ($media, $values) {
            $found = $media->get((int) old($name, $values[$name] ?? 0));

            return [$name => $found ? (new MediaResource($found))->resolve() : null];
        })->all();

        foreach ($galleryFields as $name) {
            $previews[$name] = GalleryField::previews(GalleryField::parse(old($name, $values[$name] ?? [])));
        }

        return view('admin.resources.form', [
            'definition' => $definition,
            'record' => $record,
            'values' => $values,
            'previews' => $previews,
        ]);
    }
```

- [ ] **Step 6: Field partial** — in `resources/views/admin/partials/field.blade.php`, add a case before `@case('tags')`:

```blade
            @case('gallery')
                <x-island name="media-gallery-picker" :props="[
                    'name' => $name,
                    'items' => $previews[$name] ?? [],
                    'max' => \App\Support\GalleryField::MAX,
                ]" />
                @break
```

- [ ] **Step 7: Stories** —
  - `ArticleRequest::rules()`: add `use App\Support\GalleryField;` and this entry: `'gallery_media_ids' => $type === ArticleType::Travel ? GalleryField::rules() : ['prohibited'],`
  - `ArticleController`: add `use App\Support\GalleryField;`; in `save()` change the `except` list to `['slug', 'blocks', 'travel_category_ids', 'gallery_media_ids']`; inside the `if ($type === ArticleType::Travel) {` block, after the category sync, add `$article->syncGallery(GalleryField::parse($request->input('gallery_media_ids')));`; in `form()` add to the view data array: `'galleryPreviews' => $type === ArticleType::Travel ? GalleryField::previews(GalleryField::parse(old('gallery_media_ids', $article->galleryMediaIds()))) : [],`
  - `resources/views/admin/articles/form.blade.php`: directly after the cover `<section>` (the one containing the `cover_media_id` include) insert:

```blade
            @if ($isTravel)
                <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    @include('admin.partials.field', ['field' => $field('gallery_media_ids', 'Gallery images', 'gallery', ['hint' => 'Shown as a gallery below the story. Drag to reorder.']), 'value' => null, 'previews' => ['gallery_media_ids' => $galleryPreviews]])
                </section>
            @endif
```

- [ ] **Step 8: Run tests**

```powershell
php artisan test --compact tests/Feature/AdminGalleryTest.php tests/Feature/AdminResourcesTest.php tests/Feature/AdminArticlesTest.php
vendor/bin/pint --dirty --format agent
```
Expected: pass. (Existing article/resource tests post without `gallery_media_ids`; that must keep working: absent field leaves galleries untouched for photos, and for stories clears nothing because `parse(null)` returns `[]`… if an existing story test now fails because a story edit without the field clears a gallery, that is expected behavior — stories sync every save; keep it.)

- [ ] **Step 9: Commit**

```bash
cd /c/projects/my-portfolio/backend
git add app/Support/GalleryField.php app/Admin/Resources/TravelPhotos.php app/Http/Controllers/Admin/ResourceController.php resources/views/admin/partials/field.blade.php app/Http/Controllers/Admin/ArticleController.php app/Http/Requests/Admin/ArticleRequest.php resources/views/admin/articles/form.blade.php tests/Feature/AdminGalleryTest.php
git commit -m "feat: add gallery field to travel photo and travel story admin forms"
```

---

### Task 3: API output — sizes, gallery lists, gallery heading copy

**Files:**
- Modify: `app/Support/ImageRef.php`, `app/Models/Concerns/HasGallery.php`, `app/Http/Controllers/Api/V1/SiteController.php`, `app/Http/Controllers/Api/V1/ArticleController.php`, `app/Http/Resources/Api/ArticleResource.php`, `app/Support/PageCopy.php`
- Test: `tests/Feature/PublicApiTest.php`, `tests/Feature/PageCopyTest.php` (append)

**Interfaces:**
- Consumes: `HasGallery::gallery()` (Task 1).
- Produces: `ImageRef::withSizes(?Media $media, string $fallbackAlt): array` (= `make(..., 'lg')` plus `thumb` (400 px) and `medium` (1024 px) when a media exists, otherwise the placeholder unchanged); `HasGallery::galleryImages(MediaLookup $lookup, string $fallbackAlt): list<array>` (placeholders dropped); JSON `data.travelPhotos[].image` (now `src` = large variant plus `thumb`, `medium`), `data.travelPhotos[].gallery`, travel `data.gallery` / `data[].gallery`; page-copy field `copy.travelPage.galleryTitle` default `"Gallery"`.

- [ ] **Step 1: Append failing tests** to `tests/Feature/PublicApiTest.php`:

```php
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
```
Append to `tests/Feature/PageCopyTest.php`:

```php
it('ships a default heading for the story gallery', function () {
    expect(PageCopy::defaultTree()['travelPage']['galleryTitle'])->toBe('Gallery');
});
```
(`use App\Support\PageCopy;` already exists in that file — verify.)

- [ ] **Step 2: Run to verify failure**

Run: `php artisan test --compact tests/Feature/PublicApiTest.php tests/Feature/PageCopyTest.php` — Expected: new tests FAIL.

- [ ] **Step 3: `ImageRef::withSizes`** — in `app/Support/ImageRef.php` add below `make()`:

```php
    /**
     * Like make(), plus the thumbnail and medium URLs the frontend uses for grids and the lightbox strip.
     *
     * @return array{src: string|null, alt: string, label?: string, thumb?: string, medium?: string}
     */
    public static function withSizes(?Media $media, string $fallbackAlt): array
    {
        $ref = self::make($media, $fallbackAlt);

        if ($media === null || $media->trashed()) {
            return $ref;
        }

        return [...$ref, 'thumb' => $media->url('thumb'), 'medium' => $media->url('md')];
    }
```

- [ ] **Step 4: `galleryImages`** — add to `app/Models/Concerns/HasGallery.php` (imports `App\Support\ImageRef`, `App\Support\MediaLookup`):

```php
    /**
     * The gallery as API image refs; images whose media is gone are left out.
     *
     * @return list<array<string, mixed>>
     */
    public function galleryImages(MediaLookup $lookup, string $fallbackAlt): array
    {
        return $this->gallery
            ->map(fn (GalleryItem $item) => ImageRef::withSizes($lookup->get($item->media_id), $fallbackAlt))
            ->filter(fn (array $ref) => $ref['src'] !== null)
            ->values()
            ->all();
    }
```

- [ ] **Step 5: Site endpoint** — in `SiteController`: change `$photos = TravelPhoto::query()->ordered()->get();` to `TravelPhoto::query()->with('gallery')->ordered()->get();`; in `$lookup->preload([...])` add `...$photos->flatMap(fn (TravelPhoto $p) => $p->gallery->pluck('media_id')),` after the `...$photos->pluck('media_id'),` line; and replace the `'image' => ImageRef::make($lookup->get($p->media_id), $p->theme, 'md'),` line inside `travelPhotos` with:

```php
                'image' => ImageRef::withSizes($lookup->get($p->media_id), $p->theme),
                'gallery' => $p->galleryImages($lookup, $p->theme),
```

- [ ] **Step 6: Stories** — `Api\V1\ArticleController::visible()`: `->with('travelCategories')` becomes `->with(['travelCategories', 'gallery'])`; in `preload()` change the merged collection to also include gallery ids:

```php
        $lookup->preload($articles->pluck('cover_media_id')
            ->merge($articles->flatMap(fn (Article $article) => ArticleBlocks::mediaIds($article->blocks)))
            ->merge($articles->flatMap(fn (Article $article) => $article->gallery->pluck('media_id'))));
```
In `ArticleResource::toArray`, inside the `if ($this->type === ArticleType::Travel) {` block add: `$data['gallery'] = $this->galleryImages($lookup, $this->title);`

- [ ] **Step 7: Page copy** — in `app/Support/PageCopy.php`: change `page()`'s signature to add a final parameter `array $extra = []`, and change the line `$fields['metaTitle'] = ...` area so extras come first:

```php
        foreach ($extra as $key => $field) {
            $fields[$key] = $field;
        }

        $fields['metaTitle'] = self::text('Search/browser title', $metaTitle);
```
(placed after the `body` handling, before `metaTitle`). Update its PHPDoc `@param` for `$extra`. Then change the `'travelPage' => self::page(...)` call to pass, as the final argument, `['galleryTitle' => self::text('Story gallery heading', 'Gallery')]` (the 6th argument `$body` is already supplied there).

- [ ] **Step 8: Run tests**

```powershell
php artisan test --compact tests/Feature/PublicApiTest.php tests/Feature/PageCopyTest.php tests/Feature/PageCopyApiTest.php tests/Feature/PageContentAdminTest.php tests/Feature/MediaPipelineTest.php tests/Feature/SeederTest.php
vendor/bin/pint --dirty --format agent
```
Expected: pass.

- [ ] **Step 9: Commit**

```bash
cd /c/projects/my-portfolio/backend
git add app/Support/ImageRef.php app/Models/Concerns/HasGallery.php app/Http/Controllers/Api/V1/SiteController.php app/Http/Controllers/Api/V1/ArticleController.php app/Http/Resources/Api/ArticleResource.php app/Support/PageCopy.php tests/Feature/PublicApiTest.php tests/Feature/PageCopyTest.php
git commit -m "feat: expose gallery images and image sizes in the public API"
```

---

### Task 4: Compression planning module (pure, unit-tested)

**Files:**
- Create: `resources/js/lib/compressPlan.js`, `resources/js/lib/compressPlan.test.mjs`

**Interfaces:**
- Produces (all named exports of `compressPlan.js`): constants `TARGET_BYTES = 512000`, `MAX_EDGE = 2000`, `MIN_EDGE = 1200`; `shouldSkip({type, size, width, height}): boolean`; `fitWithin(width, height, maxEdge): {width, height}`; `planAttempts(width, height): Array<{width, height, quality}>` (ordered; first = largest/highest quality); `formatBytes(bytes): string`.

- [ ] **Step 1: Write the failing tests** — `resources/js/lib/compressPlan.test.mjs`:

```js
import assert from 'node:assert/strict';
import { test } from 'node:test';
import { fitWithin, formatBytes, MAX_EDGE, MIN_EDGE, planAttempts, shouldSkip, TARGET_BYTES } from './compressPlan.js';

test('target is 500 KB', () => {
    assert.equal(TARGET_BYTES, 500 * 1024);
});

test('skips non-raster types, small files and keeps big rasters', () => {
    assert.equal(shouldSkip({ type: 'application/pdf', size: 9_000_000, width: 0, height: 0 }), true);
    assert.equal(shouldSkip({ type: 'image/gif', size: 9_000_000, width: 800, height: 600 }), true);
    assert.equal(shouldSkip({ type: 'image/jpeg', size: 300_000, width: 1600, height: 900 }), true);
    assert.equal(shouldSkip({ type: 'image/jpeg', size: 300_000, width: 4000, height: 3000 }), false);
    assert.equal(shouldSkip({ type: 'image/png', size: 4_000_000, width: 1600, height: 900 }), false);
});

test('fitWithin scales the long edge and keeps the ratio', () => {
    assert.deepEqual(fitWithin(4000, 3000, 2000), { width: 2000, height: 1500 });
    assert.deepEqual(fitWithin(3000, 4000, 2000), { width: 1500, height: 2000 });
    assert.deepEqual(fitWithin(800, 600, 2000), { width: 800, height: 600 });
});

test('planAttempts starts big and good, then lowers quality before size', () => {
    const attempts = planAttempts(4000, 3000);
    assert.deepEqual(attempts[0], { width: 2000, height: 1500, quality: 0.85 });
    assert.equal(attempts[1].width, 2000);
    assert.ok(attempts[1].quality < 0.85);
    const firstSmaller = attempts.findIndex((a) => a.width < 2000);
    assert.ok(firstSmaller > 1);
    assert.equal(attempts[firstSmaller].quality, 0.85);
});

test('planAttempts never goes below the quality floor or the minimum edge', () => {
    const attempts = planAttempts(6000, 4000);
    assert.ok(attempts.every((a) => a.quality >= 0.5 && a.quality <= 0.85));
    assert.ok(attempts.every((a) => Math.max(a.width, a.height) >= MIN_EDGE));
    assert.ok(attempts.every((a) => Math.max(a.width, a.height) <= MAX_EDGE));
});

test('planAttempts keeps small images at their own size', () => {
    const attempts = planAttempts(800, 600);
    assert.ok(attempts.length > 0);
    assert.ok(attempts.every((a) => a.width === 800 && a.height === 600));
});

test('formatBytes is human readable', () => {
    assert.equal(formatBytes(512), '512 B');
    assert.equal(formatBytes(412 * 1024), '412 KB');
    assert.equal(formatBytes(2.4 * 1024 * 1024), '2.4 MB');
});
```

- [ ] **Step 2: Run to verify failure**

Run (Bash or PowerShell, in `backend`): `node --test resources/js/lib/compressPlan.test.mjs` — Expected: FAIL (module missing).

- [ ] **Step 3: Implement** — `resources/js/lib/compressPlan.js`:

```js
export const TARGET_BYTES = 500 * 1024;
export const MAX_EDGE = 2000;
export const MIN_EDGE = 1200;
const QUALITY_START = 0.85;
const QUALITY_FLOOR = 0.5;
const QUALITY_STEP = 0.07;
const SCALE_STEP = 0.85;
const RASTER_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

/** True when the file should be uploaded untouched. */
export function shouldSkip({ type, size, width, height }) {
    if (!RASTER_TYPES.includes(type)) {
        return true;
    }

    return size <= TARGET_BYTES && Math.max(width, height) <= MAX_EDGE;
}

/** Scale down so the longest edge is at most maxEdge, keeping the aspect ratio. */
export function fitWithin(width, height, maxEdge) {
    const longest = Math.max(width, height);
    if (longest <= maxEdge) {
        return { width, height };
    }
    const ratio = maxEdge / longest;

    return { width: Math.round(width * ratio), height: Math.round(height * ratio) };
}

/**
 * Encode attempts, best first: for each size step (2000 px, then 85% of that, never below 1200 px)
 * try qualities from 0.85 down to 0.5. Images smaller than 2000 px keep their own size.
 */
export function planAttempts(width, height) {
    const longest = Math.max(width, height);
    const edges = [];
    let edge = Math.min(longest, MAX_EDGE);
    do {
        edges.push(edge);
        edge = Math.round(edge * SCALE_STEP);
    } while (edge >= MIN_EDGE && longest > MIN_EDGE);

    const qualities = [];
    for (let quality = QUALITY_START; quality >= QUALITY_FLOOR - 1e-9; quality -= QUALITY_STEP) {
        qualities.push(Math.round(quality * 100) / 100);
    }

    return edges.flatMap((maxEdge) => {
        const size = fitWithin(width, height, maxEdge);

        return qualities.map((quality) => ({ ...size, quality }));
    });
}

export function formatBytes(bytes) {
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}
```

- [ ] **Step 4: Run to verify pass**

Run: `node --test resources/js/lib/compressPlan.test.mjs` — Expected: 7 tests pass. If `planAttempts` for 800×600 loops forever or yields no attempts, fix the `while` condition (it must stop after the first edge when `longest <= MIN_EDGE`-ish).

- [ ] **Step 5: Commit**

```bash
cd /c/projects/my-portfolio/backend
git add resources/js/lib/compressPlan.js resources/js/lib/compressPlan.test.mjs
git commit -m "feat: add image compression planning helpers"
```

---

### Task 5: Compress on upload and multi-select support in `MediaBrowser`

**Files:**
- Create: `resources/js/lib/compressImage.js`
- Modify: `resources/js/islands/MediaBrowser.jsx`

**Interfaces:**
- Consumes: `shouldSkip`, `planAttempts`, `formatBytes`, `TARGET_BYTES` (Task 4).
- Produces: `compressImage(file: File): Promise<{file: File, originalSize: number, newSize: number, compressed: boolean}>` (never rejects; at most 2 run at once); `MediaBrowser` new optional props `selectedIds: number[] = []` (highlights several items) and `onUploaded(items: MediaResource[]) => void` (called with the created media after every successful upload). Existing props `accept`, `onSelect`, `selectedId` keep working.

- [ ] **Step 1: Write `compressImage.js`**

```js
import { planAttempts, shouldSkip, TARGET_BYTES } from './compressPlan';

const MAX_PARALLEL = 2;
let active = 0;
const waiting = [];

function encode(canvas, quality) {
    if (typeof canvas.convertToBlob === 'function') {
        return canvas.convertToBlob({ type: 'image/webp', quality });
    }

    return new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', quality));
}

function makeCanvas(width, height) {
    if (typeof OffscreenCanvas !== 'undefined') {
        return new OffscreenCanvas(width, height);
    }
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;

    return canvas;
}

async function compress(file) {
    const untouched = { file, originalSize: file.size, newSize: file.size, compressed: false };
    let bitmap;
    try {
        bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    } catch {
        return untouched;
    }

    try {
        if (shouldSkip({ type: file.type, size: file.size, width: bitmap.width, height: bitmap.height })) {
            return untouched;
        }

        let best = null;
        for (const attempt of planAttempts(bitmap.width, bitmap.height)) {
            const canvas = makeCanvas(attempt.width, attempt.height);
            canvas.getContext('2d').drawImage(bitmap, 0, 0, attempt.width, attempt.height);
            const blob = await encode(canvas, attempt.quality);
            if (!blob || blob.type !== 'image/webp') {
                continue;
            }
            if (!best || blob.size < best.size) {
                best = blob;
            }
            if (blob.size <= TARGET_BYTES) {
                break;
            }
        }

        if (!best || best.size >= file.size) {
            return untouched;
        }

        const name = `${file.name.replace(/\.[^.]+$/, '')}.webp`;

        return { file: new File([best], name, { type: 'image/webp', lastModified: Date.now() }), originalSize: file.size, newSize: best.size, compressed: true };
    } catch {
        return untouched;
    } finally {
        bitmap.close?.();
    }
}

/** Shrink a raster image to about 500 KB as WebP; resolves with the original file when that is not possible or not useful. */
export function compressImage(file) {
    return new Promise((resolve) => {
        const run = async () => {
            active += 1;
            try {
                resolve(await compress(file));
            } finally {
                active -= 1;
                waiting.shift()?.();
            }
        };

        if (active < MAX_PARALLEL) {
            run();
        } else {
            waiting.push(run);
        }
    });
}
```

- [ ] **Step 2: Wire into `MediaBrowser.jsx`** — replace the file's imports/props/upload as follows.
  - Add imports: `import { compressImage } from '../lib/compressImage';` and `import { formatBytes } from '../lib/compressPlan';`.
  - Signature becomes `export default function MediaBrowser({ accept = 'image', onSelect, selectedId = null, selectedIds = [], onUploaded })`.
  - Replace the `upload` function with:

```jsx
    const upload = async ({ file, onSuccess, onError }) => {
        const key = file.uid ?? file.name;
        message.open({ key, type: 'loading', content: `Compressing ${file.name}…`, duration: 0 });
        const result = await compressImage(file);
        message.open({ key, type: 'loading', content: `Uploading ${result.file.name}…`, duration: 0 });

        const form = new FormData();
        form.append('files[]', result.file);
        try {
            const response = await request('/admin/api/media', { method: 'POST', body: form });
            onSuccess(response);
            message.open({
                key,
                type: 'success',
                content: result.compressed
                    ? `${file.name}: ${formatBytes(result.originalSize)} → ${formatBytes(result.newSize)}`
                    : `${file.name} uploaded`,
            });
            onUploaded?.(response.data);
            page === 1 ? load() : setPage(1);
        } catch (error) {
            onError(error);
            message.open({ key, type: 'error', content: error.message });
        }
    };
```
  - In the item button's className use `selectedId === item.id || selectedIds.includes(item.id)` in place of `selectedId === item.id`.

- [ ] **Step 3: Build to verify it compiles**

Run (PowerShell, `backend`): `npm run build`
Expected: Vite build succeeds with no errors. Then `node --test resources/js/lib/compressPlan.test.mjs` still passes.

- [ ] **Step 4: Commit**

```bash
cd /c/projects/my-portfolio/backend
git add resources/js/lib/compressImage.js resources/js/islands/MediaBrowser.jsx
git commit -m "feat: compress images to about 500 KB in the browser before upload"
```
(Do not add `public/build` unless it is already tracked; check `git status`.)

---

### Task 6: Gallery picker island

**Files:**
- Create: `resources/js/islands/MediaGalleryPicker.jsx`
- Modify: `resources/js/islands.jsx`

**Interfaces:**
- Consumes: `MediaBrowser` props `selectedIds`, `onSelect`, `onUploaded` (Task 5); island props from Task 2: `{name: string, items: MediaResource[], max: number}` where a `MediaResource` has `id, thumb, url, alt, original_name`.
- Produces: island `media-gallery-picker`; it renders `<input type="hidden" name={name} value="[id,id,…]">` (JSON array, always present, `[]` when empty).

- [ ] **Step 1: Write the island** — `resources/js/islands/MediaGalleryPicker.jsx`:

```jsx
import { CloseOutlined, PlusOutlined } from '@ant-design/icons';
import { closestCenter, DndContext, KeyboardSensor, PointerSensor, useSensor, useSensors } from '@dnd-kit/core';
import { arrayMove, rectSortingStrategy, SortableContext, sortableKeyboardCoordinates, useSortable } from '@dnd-kit/sortable';
import { CSS } from '@dnd-kit/utilities';
import { App, Button, Empty, Modal } from 'antd';
import { useState } from 'react';
import MediaBrowser from './MediaBrowser';

function Tile({ item, onRemove }) {
    const { attributes, listeners, setNodeRef, transform, transition, isDragging } = useSortable({ id: item.id });

    return (
        <div ref={setNodeRef} style={{ transform: CSS.Transform.toString(transform), transition, opacity: isDragging ? 0.6 : 1 }}
            className="relative aspect-square overflow-hidden rounded-lg border border-slate-200 bg-slate-100">
            <button type="button" aria-label={`Drag ${item.original_name} to reorder`} className="absolute inset-0 cursor-grab touch-none" {...attributes} {...listeners}>
                <img src={item.thumb ?? item.url} alt={item.alt || ''} className="h-full w-full object-cover" />
            </button>
            <button type="button" aria-label={`Remove ${item.original_name}`} onClick={() => onRemove(item.id)}
                className="absolute right-1 top-1 flex h-6 w-6 items-center justify-center rounded-full bg-black/60 text-xs text-white hover:bg-black">
                <CloseOutlined />
            </button>
        </div>
    );
}

/** Several images in a chosen order. Writes a JSON id list into a hidden input named `name`. */
export default function MediaGalleryPicker({ name, items: initialItems = [], max = 40 }) {
    const { message } = App.useApp();
    const [items, setItems] = useState(initialItems);
    const [open, setOpen] = useState(false);
    const sensors = useSensors(
        useSensor(PointerSensor, { activationConstraint: { distance: 4 } }),
        useSensor(KeyboardSensor, { coordinateGetter: sortableKeyboardCoordinates }),
    );

    const add = (incoming) => {
        setItems((current) => {
            const known = new Set(current.map((i) => i.id));
            const fresh = incoming.filter((i) => i.is_image && !known.has(i.id));
            const room = max - current.length;
            if (fresh.length > room) {
                message.warning(`A gallery can hold at most ${max} images.`);
            }

            return [...current, ...fresh.slice(0, Math.max(room, 0))];
        });
    };

    const remove = (id) => setItems((current) => current.filter((i) => i.id !== id));
    const toggle = (item) => (items.some((i) => i.id === item.id) ? remove(item.id) : add([item]));

    const onDragEnd = ({ active, over }) => {
        if (!over || active.id === over.id) return;
        setItems((current) => arrayMove(current, current.findIndex((i) => i.id === active.id), current.findIndex((i) => i.id === over.id)));
    };

    return (
        <div className="space-y-3">
            <input type="hidden" name={name} value={JSON.stringify(items.map((i) => i.id))} />
            {items.length === 0 ? (
                <Empty image={Empty.PRESENTED_IMAGE_SIMPLE} description="No gallery images yet" />
            ) : (
                <DndContext sensors={sensors} collisionDetection={closestCenter} onDragEnd={onDragEnd}>
                    <SortableContext items={items.map((i) => i.id)} strategy={rectSortingStrategy}>
                        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(112px, 1fr))', gap: 12 }}>
                            {items.map((item) => <Tile key={item.id} item={item} onRemove={remove} />)}
                        </div>
                    </SortableContext>
                </DndContext>
            )}
            <div className="flex items-center gap-3">
                <Button icon={<PlusOutlined />} onClick={() => setOpen(true)}>Add images</Button>
                <span className="text-xs text-slate-500">{items.length} / {max}</span>
            </div>
            <Modal title="Choose gallery images" open={open} onCancel={() => setOpen(false)} width={960} destroyOnHidden
                footer={<Button type="primary" onClick={() => setOpen(false)}>Done ({items.length})</Button>}>
                <MediaBrowser accept="image" selectedIds={items.map((i) => i.id)} onSelect={toggle} onUploaded={add} />
            </Modal>
        </div>
    );
}
```

- [ ] **Step 2: Register** — in `resources/js/islands.jsx` add `import MediaGalleryPicker from './islands/MediaGalleryPicker';` (alphabetical, before `MediaLibrary`) and the registry line `'media-gallery-picker': MediaGalleryPicker,` (before `'media-library'`).

- [ ] **Step 3: Build and run backend page tests**

```powershell
npm run build
php artisan test --compact tests/Feature/AdminGalleryTest.php tests/Feature/MediaPageTest.php
```
Expected: build succeeds; tests pass.

- [ ] **Step 4: Browser check** (built-in browser; the backend is `http://backend.test`; local admin login is on the Login page — use the existing local dev admin account, ask the user if you cannot sign in):
  open `/admin/travel-photos`, create or edit a frame, click **Add images**, pick two or three library images (or upload some), confirm the tiles appear, drag to reorder, remove one, save, reopen and confirm order is kept. Confirm the same field appears on a travel story's edit page and not on a note. Report anything that does not work; do not paper over it.

- [ ] **Step 5: Commit**

```bash
cd /c/projects/my-portfolio/backend
git add resources/js/islands/MediaGalleryPicker.jsx resources/js/islands.jsx
git commit -m "feat: add multi-image gallery picker to the admin"
```

---

### Task 7: Frontend types, gallery helpers and copy default

**Files:**
- Modify: `frontend/types/common.ts`, `frontend/types/travel.ts`, `frontend/data/copy.ts`
- Create: `frontend/lib/gallery.ts`, `frontend/lib/gallery.test.mjs`

**Interfaces:**
- Produces: `ImageRef.thumb?: string | null`, `ImageRef.medium?: string | null`; `TravelStory.gallery?: ImageRef[]`; `TravelPhoto.gallery?: ImageRef[]`; `copy.travelPage.galleryTitle: string` (default `"Gallery"`); from `lib/gallery.ts`: `albumOf(cover: ImageRef, gallery?: ImageRef[]): ImageRef[]` (cover first, images with no `src` dropped), `cardImage(image: ImageRef): ImageRef` (`src` replaced by `medium` when present), `thumbSrc(image: ImageRef): string | null` (`thumb` → `medium` → `src`), `wrapIndex(index: number, length: number): number` (modulo wrap, 0 when length ≤ 0).

- [ ] **Step 1: Failing test** — `frontend/lib/gallery.test.mjs` (same import style as `lib/merge.test.mjs`):

```js
import assert from "node:assert/strict";
import { test } from "node:test";
import { albumOf, cardImage, thumbSrc, wrapIndex } from "./gallery.ts";

const img = (src, extra = {}) => ({ src, alt: "a", ...extra });

test("albumOf puts the cover first and drops images with no file", () => {
  const album = albumOf(img("/c.webp"), [img("/1.webp"), img(null), img("/2.webp")]);
  assert.deepEqual(album.map((i) => i.src), ["/c.webp", "/1.webp", "/2.webp"]);
  assert.deepEqual(albumOf(img(null), undefined), []);
});

test("cardImage prefers the medium size", () => {
  assert.equal(cardImage(img("/lg.webp", { medium: "/md.webp" })).src, "/md.webp");
  assert.equal(cardImage(img("/lg.webp")).src, "/lg.webp");
});

test("thumbSrc falls back from thumb to medium to src", () => {
  assert.equal(thumbSrc(img("/lg", { thumb: "/t", medium: "/m" })), "/t");
  assert.equal(thumbSrc(img("/lg", { medium: "/m" })), "/m");
  assert.equal(thumbSrc(img("/lg")), "/lg");
});

test("wrapIndex wraps both ways and survives empty lists", () => {
  assert.equal(wrapIndex(3, 3), 0);
  assert.equal(wrapIndex(-1, 3), 2);
  assert.equal(wrapIndex(1, 3), 1);
  assert.equal(wrapIndex(5, 0), 0);
});
```

- [ ] **Step 2: Run to verify failure** — `node --test lib/gallery.test.mjs` (in `frontend`). Expected: FAIL (module missing).

- [ ] **Step 3: Implement** — `frontend/lib/gallery.ts`:

```ts
import type { ImageRef } from "@/types/common";

/** The cover first, then the gallery; images with no file are left out. */
export function albumOf(cover: ImageRef, gallery: ImageRef[] = []): ImageRef[] {
  return [cover, ...gallery].filter((image) => !!image.src);
}

/** The image to show in a card or grid: the medium size when the API provides it. */
export function cardImage(image: ImageRef): ImageRef {
  return image.medium ? { ...image, src: image.medium } : image;
}

export function thumbSrc(image: ImageRef): string | null {
  return image.thumb ?? image.medium ?? image.src;
}

export function wrapIndex(index: number, length: number): number {
  if (length <= 0) return 0;
  return ((index % length) + length) % length;
}
```

- [ ] **Step 4: Types and copy** —
  - `types/common.ts`: add to `ImageRef` after `alt`:
```ts
  /** 400 px version for thumbnail strips (API only). */
  thumb?: string | null;
  /** 1024 px version for cards and grids (API only). */
  medium?: string | null;
```
  - `types/travel.ts`: add `gallery?: ImageRef[];` to `TravelStory` (after `featured?`) and to `TravelPhoto` (after `aspect`).
  - `data/copy.ts`: inside `travelPage` add `galleryTitle: "Gallery",` after `body`.

- [ ] **Step 5: Verify**

```bash
cd /c/projects/my-portfolio/frontend
node --test lib/gallery.test.mjs lib/merge.test.mjs
yarn tsc --noEmit
yarn eslint lib types data
```
Expected: all pass, `tsc` exit 0. If `mergeCopy` tests or the type of `copy` break because backend copy rows now contain `galleryTitle`, nothing else is required; defaults already include it.

- [ ] **Step 6: Commit**

```bash
git add types/common.ts types/travel.ts data/copy.ts lib/gallery.ts lib/gallery.test.mjs
git commit -m "feat: add gallery types, helpers and copy default"
```

---

### Task 8: Lightbox and GalleryTrigger components

**Files:**
- Create: `frontend/components/Lightbox.tsx`, `frontend/components/GalleryTrigger.tsx`

**Interfaces:**
- Consumes: `thumbSrc`, `wrapIndex` (Task 7); `ImageRef`.
- Produces: `Lightbox({ images: ImageRef[], startIndex?: number, label: string, onClose: () => void })` (client); `GalleryTrigger({ images: ImageRef[], startIndex?: number, label: string, badge?: string, className?: string, children: ReactNode })` (client) — wraps server-rendered `children` in a clickable, keyboard-operable region that opens the lightbox; with an empty `images` list it just renders the children. `ImageSlot` is server-only (uses `node:fs`) so these components must NOT import it.

- [ ] **Step 1: Read the docs first** — skim `node_modules/next/dist/docs/` for `next/image` in client components and `"use client"` boundaries (frontend `AGENTS.md` requirement). No code change.

- [ ] **Step 2: `Lightbox.tsx`**

```tsx
"use client";

import Image from "next/image";
import { useCallback, useEffect, useRef, useState } from "react";
import { createPortal } from "react-dom";
import { thumbSrc, wrapIndex } from "@/lib/gallery";
import type { ImageRef } from "@/types/common";

interface Props {
  images: ImageRef[];
  startIndex?: number;
  label: string;
  onClose: () => void;
}

export function Lightbox({ images, startIndex = 0, label, onClose }: Props) {
  const count = images.length;
  const [index, setIndex] = useState(wrapIndex(startIndex, count));
  const [failed, setFailed] = useState<number[]>([]);
  const dialogRef = useRef<HTMLDivElement>(null);
  const touchStartX = useRef<number | null>(null);
  const stripRefs = useRef<(HTMLButtonElement | null)[]>([]);

  const go = useCallback((step: number) => setIndex((i) => wrapIndex(i + step, count)), [count]);

  useEffect(() => {
    const opener = document.activeElement as HTMLElement | null;
    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    dialogRef.current?.focus();
    return () => {
      document.body.style.overflow = previousOverflow;
      opener?.focus();
    };
  }, []);

  useEffect(() => {
    const onKey = (event: KeyboardEvent) => {
      if (event.key === "Escape") {
        onClose();
      } else if (event.key === "ArrowRight") {
        go(1);
      } else if (event.key === "ArrowLeft") {
        go(-1);
      } else if (event.key === "Tab" && dialogRef.current) {
        const focusable = Array.from(dialogRef.current.querySelectorAll<HTMLElement>("button"));
        if (focusable.length === 0) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        const active = document.activeElement;
        if (event.shiftKey && (active === first || active === dialogRef.current)) {
          event.preventDefault();
          last.focus();
        } else if (!event.shiftKey && active === last) {
          event.preventDefault();
          first.focus();
        }
      }
    };
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  }, [go, onClose]);

  useEffect(() => {
    stripRefs.current[index]?.scrollIntoView({ inline: "center", block: "nearest" });
  }, [index]);

  const current = images[index];
  if (!current) return null;
  const mainSrc = (failed.includes(index) ? thumbSrc(current) : current.src) as string;
  const neighbours = count > 1 ? [wrapIndex(index + 1, count), wrapIndex(index - 1, count)] : [];

  return createPortal(
    <div
      ref={dialogRef}
      role="dialog"
      aria-modal="true"
      aria-label={label}
      tabIndex={-1}
      className="fixed inset-0 z-[100] flex flex-col bg-black/95 text-foreground outline-none"
      onTouchStart={(e) => {
        touchStartX.current = e.touches[0].clientX;
      }}
      onTouchEnd={(e) => {
        if (touchStartX.current === null) return;
        const delta = e.changedTouches[0].clientX - touchStartX.current;
        touchStartX.current = null;
        if (Math.abs(delta) > 50) go(delta < 0 ? 1 : -1);
      }}
    >
      <div className="flex items-center justify-between px-4 py-3 md:px-8">
        <p className="label !text-foreground" aria-live="polite">
          {index + 1} / {count}
        </p>
        <button type="button" onClick={onClose} className="link-arrow" aria-label="Close gallery">
          CLOSE ✕
        </button>
      </div>

      <div className="relative min-h-0 flex-1">
        <Image
          key={index}
          src={mainSrc}
          alt={current.alt}
          fill
          sizes="100vw"
          priority
          className="object-contain"
          onError={() => setFailed((list) => [...list, index])}
        />
        <div aria-hidden className="pointer-events-none absolute left-0 top-0 h-px w-px overflow-hidden opacity-0">
          {neighbours.map((n) => (
            <Image key={n} src={images[n].src as string} alt="" fill sizes="100vw" loading="eager" />
          ))}
        </div>
        {count > 1 && (
          <>
            <button
              type="button"
              onClick={() => go(-1)}
              aria-label="Previous photo"
              className="absolute left-2 top-1/2 -translate-y-1/2 bg-background/70 px-3 py-4 text-2xl md:left-6"
            >
              ←
            </button>
            <button
              type="button"
              onClick={() => go(1)}
              aria-label="Next photo"
              className="absolute right-2 top-1/2 -translate-y-1/2 bg-background/70 px-3 py-4 text-2xl md:right-6"
            >
              →
            </button>
          </>
        )}
      </div>

      {count > 1 && (
        <ul className="flex gap-2 overflow-x-auto px-4 py-3 md:px-8">
          {images.map((image, i) => (
            <li key={`${image.src}-${i}`} className="shrink-0">
              <button
                type="button"
                ref={(el) => {
                  stripRefs.current[i] = el;
                }}
                onClick={() => setIndex(i)}
                aria-label={`Show photo ${i + 1}`}
                aria-current={i === index}
                className={`relative block h-14 w-20 overflow-hidden border ${i === index ? "border-primary" : "border-border opacity-60 hover:opacity-100"}`}
              >
                <Image src={thumbSrc(image) as string} alt="" fill sizes="80px" className="object-cover" />
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>,
    document.body,
  );
}
```

- [ ] **Step 3: `GalleryTrigger.tsx`**

```tsx
"use client";

import { useState, type KeyboardEvent, type ReactNode } from "react";
import type { ImageRef } from "@/types/common";
import { Lightbox } from "./Lightbox";

interface Props {
  images: ImageRef[];
  startIndex?: number;
  label: string;
  badge?: string;
  className?: string;
  children: ReactNode;
}

/** Makes its (server-rendered) children open a lightbox of `images` when clicked or activated with Enter/Space. */
export function GalleryTrigger({ images, startIndex = 0, label, badge, className = "", children }: Props) {
  const [open, setOpen] = useState(false);

  if (images.length === 0) {
    return <div className={className}>{children}</div>;
  }

  const onKeyDown = (event: KeyboardEvent<HTMLDivElement>) => {
    if (event.target !== event.currentTarget) return;
    if (event.key === "Enter" || event.key === " ") {
      event.preventDefault();
      setOpen(true);
    }
  };

  return (
    <>
      <div
        role="button"
        tabIndex={0}
        aria-label={label}
        aria-haspopup="dialog"
        data-cursor="view"
        onClick={() => setOpen(true)}
        onKeyDown={onKeyDown}
        className={`relative cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary ${className}`}
      >
        {children}
        {badge && (
          <span className="label pointer-events-none absolute bottom-3 right-3 z-10 bg-background/80 px-2 py-1 !text-[0.65rem]">
            {badge}
          </span>
        )}
      </div>
      {open && <Lightbox images={images} startIndex={startIndex} label={label} onClose={() => setOpen(false)} />}
    </>
  );
}
```

- [ ] **Step 4: Verify**

```bash
cd /c/projects/my-portfolio/frontend
yarn tsc --noEmit
yarn eslint components/Lightbox.tsx components/GalleryTrigger.tsx
```
Expected: exit 0. Fix lint findings in these two files only (e.g. `react-hooks` rules) without changing behavior.

- [ ] **Step 5: Commit**

```bash
git add components/Lightbox.tsx components/GalleryTrigger.tsx
git commit -m "feat: add lightbox and gallery trigger components"
```

---

### Task 9: Wire frames and the story gallery

**Files:**
- Create: `frontend/components/StoryGallery.tsx`
- Modify: `frontend/components/TravelJournal.tsx`, `frontend/components/ArticleLayout.tsx`, `frontend/app/travel/[slug]/page.tsx`

**Interfaces:**
- Consumes: `albumOf`, `cardImage` (Task 7), `GalleryTrigger` (Task 8), `copy.travelPage.galleryTitle` (Task 7), `TravelStory.gallery`, `TravelPhoto.gallery`.
- Produces: `StoryGallery({ images: ImageRef[], heading: string, title: string })` (server; renders nothing when no image has a file); `ArticleLayout` new optional prop `afterContent?: ReactNode`.

- [ ] **Step 1: `StoryGallery.tsx`**

```tsx
import { cardImage } from "@/lib/gallery";
import type { ImageRef } from "@/types/common";
import { GalleryTrigger } from "./GalleryTrigger";
import { ImageSlot } from "./ImageSlot";
import { Reveal, ZoomFrame } from "./Motion";
import { Container } from "./ui";

interface Props {
  images: ImageRef[];
  heading: string;
  /** The story title, used in accessible names. */
  title: string;
}

export function StoryGallery({ images, heading, title }: Props) {
  const album = images.filter((image) => !!image.src);
  if (album.length === 0) return null;

  return (
    <section aria-labelledby="story-gallery-title" className="border-t border-border py-16 md:py-24">
      <Container>
        <Reveal className="mb-10">
          <h2 id="story-gallery-title" className="font-display text-3xl font-extrabold tracking-tight md:text-5xl">
            {heading}
          </h2>
          <p className="label mt-3">{album.length} PHOTOS</p>
        </Reveal>
        <ul className="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-5">
          {album.map((image, i) => (
            <li key={`${image.src}-${i}`}>
              <GalleryTrigger images={album} startIndex={i} label={`Open photo ${i + 1} of ${album.length} from ${title}`}>
                <ZoomFrame cursor className="aspect-[4/3]">
                  <ImageSlot image={cardImage(image)} sizes="(min-width: 768px) 33vw, 50vw" />
                </ZoomFrame>
              </GalleryTrigger>
            </li>
          ))}
        </ul>
      </Container>
    </section>
  );
}
```

- [ ] **Step 2: Frames** — in `components/TravelJournal.tsx` add imports `import { albumOf, cardImage } from "@/lib/gallery";` and `import { GalleryTrigger } from "./GalleryTrigger";`, then replace the `{travelPhotos.map((p) => ( <figure ...> ... </figure> ))}` block with:

```tsx
          {travelPhotos.map((p) => {
            const album = albumOf(p.image, p.gallery);
            return (
              <figure key={p.id} className={p.aspect === "landscape" ? "col-span-2 md:col-span-1" : ""}>
                <GalleryTrigger
                  images={album}
                  label={`Open ${p.theme} gallery`}
                  badge={album.length > 1 ? `${album.length} PHOTOS` : undefined}
                >
                  <ZoomFrame cursor className={p.aspect === "landscape" ? "aspect-[4/3]" : "aspect-[3/4]"}>
                    <ImageSlot image={cardImage(p.image)} sizes="(min-width: 768px) 33vw, 50vw" />
                  </ZoomFrame>
                </GalleryTrigger>
                <figcaption className="label mt-3">{p.theme}</figcaption>
              </figure>
            );
          })}
```

- [ ] **Step 3: Slot in the story page** — `components/ArticleLayout.tsx`: add `import type { ReactNode } from "react";`; add `afterContent?: ReactNode;` to `Props`; destructure it in `ArticleLayout({ article, basePath, backLabel, kicker, siblings, afterContent })`; and render `{afterContent}` immediately after the closing `</Container>` of the article content grid (the one that ends right before `<Container className="border-t border-border py-12">`).
  `app/travel/[slug]/page.tsx`: add `import { StoryGallery } from "@/components/StoryGallery";`, change the data loading in `TravelStoryPage` to `const [all, { copy }] = await Promise.all([getTravelStories(), getSite()]);` (import `getSite` from `@/lib/api`), and pass to `ArticleLayout`:

```tsx
      afterContent={<StoryGallery images={story.gallery ?? []} heading={copy.travelPage.galleryTitle} title={story.title} />}
```

- [ ] **Step 4: Verify**

```bash
cd /c/projects/my-portfolio/frontend
yarn tsc --noEmit
yarn eslint components app lib
yarn build
```
Expected: `tsc`/eslint exit 0; build succeeds with the same static pages as before. Known quirk: the first `yarn build` may abort with a Next 16.4.0 "SecurityFatalError"; an identical re-run passes. Do NOT run `next upgrade`.

- [ ] **Step 5: Commit**

```bash
git add components/StoryGallery.tsx components/TravelJournal.tsx components/ArticleLayout.tsx "app/travel/[slug]/page.tsx"
git commit -m "feat: show story galleries and open frame albums in a lightbox"
```

---

### Task 10: End-to-end verification with demo data

**Files:** none committed. Scratch only: `C:\Users\neupa\AppData\Local\Temp\claude\s\954496451892\scratchpad\gallery-demo.php`.

**Interfaces:** Consumes everything above. Produces a pass/fail report.

- [ ] **Step 1: Full backend suite and frontend checks**

```powershell
cd C:\projects\my-portfolio\backend
php artisan test --compact
vendor/bin/pint --dirty --format agent
node --test resources/js/lib/compressPlan.test.mjs
```
```bash
cd /c/projects/my-portfolio/frontend
node --test lib/gallery.test.mjs lib/merge.test.mjs
yarn tsc --noEmit && yarn eslint
```
Expected: everything passes (backend count = previous 92-test baseline plus the new tests). Report exact counts.

- [ ] **Step 2: Seed demo data** — write the scratch script (same bootstrap pattern as the earlier `import-portraits.php`), then run `php <scratch path> seed` in PowerShell:

```php
<?php

use App\Models\Media;
use App\Models\TravelPhoto;
use App\Services\Media\MediaStore;
use Illuminate\Http\UploadedFile;

require 'C:/projects/my-portfolio/backend/vendor/autoload.php';
$app = require 'C:/projects/my-portfolio/backend/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$state = __DIR__.'/gallery-demo.json';

if (($argv[1] ?? '') === 'cleanup') {
    $ids = json_decode((string) file_get_contents($state), true);
    TravelPhoto::query()->whereIn('id', $ids['photos'])->get()->each->delete();
    Media::withTrashed()->whereIn('id', $ids['media'])->get()->each->forceDelete();
    echo "cleaned\n";

    return;
}

$store = app(MediaStore::class);
$media = [];
foreach ([[1600, 1000], [1000, 1600], [1800, 1200], [1200, 1200]] as $i => [$w, $h]) {
    $media[] = $store->store(UploadedFile::fake()->image("demo-{$i}.jpg", $w, $h), "Demo photo {$i}");
}
$photo = TravelPhoto::create(['key' => 'demo-album', 'theme' => 'Demo album', 'aspect' => 'landscape', 'media_id' => $media[0]->id]);
$photo->syncGallery([$media[1]->id, $media[2]->id, $media[3]->id]);

file_put_contents($state, json_encode(['photos' => [$photo->id], 'media' => array_map(fn ($m) => $m->id, $media)]));
echo "seeded photo {$photo->id}\n";
```
(Adjust only if `MediaStore::store` has a different signature — it is `store(UploadedFile, ?string $alt)`.) Create a demo travel story with a gallery the same way **or** attach the demo media to an existing story via the admin if one exists; if the local DB has no travel story, add one in the script with `Article::create([...])` mirroring `galleryStory()` from `GalleryTest` plus `status` `published`, record its id in the state file and delete it in `cleanup`.

- [ ] **Step 3: Browser check on the site** (built-in browser, frontend `http://localhost:3000`, dev server already running; wait ~2 s after seeding for revalidation):
  - `/travel` (and the home page section "Frames from the road.") shows the demo frame with a "4 PHOTOS" badge.
  - Click it: the lightbox opens at photo 1/4; → / ← keys and the arrow buttons move; the thumbnail strip jumps; Esc closes and focus returns to the frame; with `read_console_messages` confirm no errors; confirm images come from `backend.test`.
  - The demo story page shows a "Gallery" section below the article; clicking a thumbnail opens the lightbox on that photo.
  - A frame without a gallery opens a one-image lightbox with no arrows or strip.

- [ ] **Step 4: Browser check of compression** (admin, `http://backend.test/admin/media`): in the page use `javascript_tool` to build a large noisy canvas (e.g. 4000×3000 JPEG via `canvas.toBlob`, several MB) and a 3000×2000 transparent PNG, put them into the `Upload` input's `FileList` through a `DataTransfer`, and trigger `change`; or ask the user to drop two large photos. Confirm: the toast reads "compressing…" then "X MB → Y KB" with Y ≤ ~500 KB; the library lists a `.webp`; the PNG's transparency is preserved (open its URL on a checkerboard/dark background); a small image and a PDF upload unchanged ("uploaded").

- [ ] **Step 5: Clean up** — `php <scratch path> cleanup` (PowerShell); confirm the demo frame/story are gone from `/api/v1/site`. Also delete any compression-test media created in Step 4 through the media library (check "in use" protection works by first trying to delete a gallery image while it is still in the demo gallery: expect a 409 refusal).

- [ ] **Step 6: Report** — list each check as pass/fail with evidence. No commit. If anything fails, stop and report the failure rather than patching around it.
