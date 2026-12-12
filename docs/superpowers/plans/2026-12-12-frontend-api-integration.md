# Frontend ↔ Backend Integration Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make every piece of content on the Next.js site editable from the Laravel admin and visible on the live site immediately after saving.

**Architecture:** The backend gains a `PageCopy` registry (editable page text stored as `copy.*` rows in `site_settings`, returned by `GET /api/v1/site` as `data.copy`), a "Page content" admin screen, and a `FrontendRevalidator` that, once per request after the response is sent, tells Next which cache tags changed. The frontend gets a `'use cache'` + `cacheTag` data layer in `lib/api.ts` that merges API data over the local `data/*.ts` fallback, a secured `/api/revalidate` route, and components that read from `getSite()` instead of importing `@/data/*`.

**Tech Stack:** Laravel 13 / PHP 8.4 / Pest 5 / Pint (backend); Next.js 16.4 with `cacheComponents: true`, React 19, TypeScript, Tailwind 4, yarn (frontend).

**Spec:** `backend/docs/superpowers/specs/2026-12-12-frontend-api-integration-design.md` (builds on `backend/docs/superpowers/specs/2026-11-05-portfolio-backend-design.md`).

## Global Constraints

- Neither project is a git repository, so this plan has no commit steps. Each task ends with its verification commands; if a repo is created later, commit after each task.
- Backend rules (`backend/CLAUDE.md`): follow sibling-file conventions; curly braces on all control structures; explicit return and parameter types; constructor property promotion; TitleCase enum keys; PHPDoc over inline comments; do not create new base folders; do not change dependencies; run `vendor/bin/pint --dirty --format agent` after changing PHP; create tests with `php artisan make:test --pest <Name> --no-interaction` (name without the `Feature/` prefix) and run the narrowest tests with `php artisan test --compact <path>`.
- `php` is not on the PATH of the Bash tool used while planning; run backend commands in a terminal where `php` resolves (e.g. Herd's PHP).
- Frontend rule (`frontend/AGENTS.md`): this Next.js version differs from older releases; the relevant docs live in `frontend/node_modules/next/dist/docs/`. APIs used here were checked there: `revalidateTag(tag, { expire: 0 })` (`04-functions/revalidateTag.md`), `cacheTag` (`04-functions/cacheTag.md`), `cacheLife({ revalidate, expire })` (`04-functions/cacheLife.md`), `images.remotePatterns` and `images.dangerouslyAllowLocalIP` (`03-api-reference/02-components/image.md`).
- Page copy lives in `site_settings` with key prefix `copy.` (e.g. `copy.hero.eyebrow`); API output is `data.copy.<section>.<field>` (camelCase, nested); empty or missing values are **omitted**.
- Revalidation request: `POST {FRONTEND_URL}/api/revalidate`, header `x-revalidate-secret: {REVALIDATE_SECRET}`, JSON `{ "tags": [...] }`, timeout 3 seconds; allowed tags exactly `site`, `projects`, `articles`; blank secret disables pinging.
- Safety-net cache lifetime: `cacheLife({ revalidate: 300, expire: 3600 })`.
- `NEXT_PUBLIC_API_BASE_URL` stays the on/off switch (unset → local `data/*.ts`, no network). Its value includes the version prefix, e.g. `http://localhost:8000/api/v1`.
- Hidden/draft article semantics from the backend spec are unchanged: a 404 from a detail endpoint means "not found", never "fall back to local data".
- Default copy strings exist in two places that must stay identical: `App\Support\PageCopy` (backend) and `frontend/data/copy.ts`. Task 11 cross-checks them.

---

## File Structure

**Backend (create):**
- `app/Support/PageCopy.php` — registry of editable copy: sections, fields, defaults, validation rules, form/API conversion.
- `app/Services/FrontendRevalidator.php` — collects tags during a request and pings Next once at app terminate.
- `app/Support/FrontendTags.php` — model → cache-tag map.
- `app/Http/Controllers/Admin/PageContentController.php` — edit/update for the Page content screen.
- `resources/views/admin/page-content.blade.php` — the form.
- Tests: `tests/Feature/PageCopyTest.php`, `PageCopyApiTest.php`, `PageContentAdminTest.php`, `FrontendRevalidatorTest.php`, `FrontendRevalidationHookTest.php`.

**Backend (modify):** `database/seeders/PortfolioSeeder.php`, `app/Http/Controllers/Api/V1/SiteController.php`, `routes/web.php`, `resources/views/components/admin/layout.blade.php`, `config/portfolio.php`, `app/Providers/AppServiceProvider.php`, `app/Http/Controllers/Admin/Api/ReorderController.php`, `.env.example`.

**Frontend (create):** `types/site.ts`, `data/copy.ts`, `data/siteFallback.ts`, `lib/merge.ts`, `lib/merge.test.mjs`, `app/api/revalidate/route.ts`.

**Frontend (modify):** `types/common.ts`, `lib/api.ts`, `next.config.ts`, `.env.example`, `components/ImageSlot.tsx`, `app/layout.tsx`, `app/page.tsx`, `components/{Navbar,Footer,Hero,About,Services,Marquee,Projects,CreativeWork,TravelJournal,TravelGrid,TechStack,Philosophy,Notes,Contact,Experience,SocialLinks,ArticleLayout}.tsx`, `app/{about,work,travel,notes,contact}/page.tsx`, `app/travel/[slug]/page.tsx`, `app/notes/[slug]/page.tsx`, `app/sitemap.ts`, `app/robots.ts`, `app/opengraph-image.tsx`.

---

## Task 1: PageCopy registry

**Files:**
- Create: `backend/app/Support/PageCopy.php`
- Test: `backend/tests/Feature/PageCopyTest.php`

**Interfaces:**
- Produces (used by Tasks 2, 3, 11):
  - `PageCopy::sections(): array<string, array{label: string, fields: array<string, array{label: string, type: 'text'|'textarea'|'paragraphs', max: int, default: string|list<string>}>}>`
  - `PageCopy::settingKey(string $section, string $field): string` → `"copy.{$section}.{$field}"`
  - `PageCopy::defaults(): array<string, string|list<string>>` — setting key → default, **excluding** empty defaults
  - `PageCopy::defaultTree(): array<string, array<string, string|list<string>>>` — section → field → default, including empty ones
  - `PageCopy::defaultText(array $spec): string` — default as editable text (paragraphs joined by a blank line)
  - `PageCopy::rules(): array<string, list<string>>` — validation rules keyed `copy.<section>.<field>`
  - `PageCopy::toSettings(array $input): array<string, string|list<string>|null>` — every registry key → value (`null` when empty)
  - `PageCopy::apiShape(array $settings): array<string, array<string, string|list<string>>>` — nested, empty values omitted
  - `PageCopy::formValues(array $settings): array<string, array<string, string>>`

- [ ] **Step 1: Create the test file**

Run: `php artisan make:test --pest PageCopyTest --no-interaction` (in `backend/`), then replace its contents with:

```php
<?php

use App\Support\PageCopy;

it('shapes stored copy for the API and omits empty values', function () {
    $shape = PageCopy::apiShape([
        'copy.hero.eyebrow' => 'Hi',
        'copy.hero.intro' => '',
        'copy.aboutIntro.paragraphs' => ['A', 'B'],
        'copy.contact.body' => null,
        'copy.philosophy.body' => [],
    ]);

    expect($shape)->toBe([
        'hero' => ['eyebrow' => 'Hi'],
        'aboutIntro' => ['paragraphs' => ['A', 'B']],
    ]);
});

it('converts form input into one setting per registry field', function () {
    $settings = PageCopy::toSettings(['copy' => [
        'hero' => ['eyebrow' => '  Hello  ', 'intro' => ''],
        'aboutIntro' => ['paragraphs' => "One\n\nTwo\n\n\nThree"],
        'bogus' => ['field' => 'ignored'],
    ]]);

    $fieldCount = collect(PageCopy::sections())->sum(fn (array $section) => count($section['fields']));

    expect($settings)->toHaveCount($fieldCount)
        ->and($settings['copy.hero.eyebrow'])->toBe('Hello')
        ->and($settings['copy.hero.intro'])->toBeNull()
        ->and($settings['copy.aboutIntro.paragraphs'])->toBe(['One', 'Two', 'Three'])
        ->and($settings)->not->toHaveKey('copy.bogus.field');
});

it('lists defaults without empty values and the full tree with them', function () {
    expect(PageCopy::defaults())
        ->toHaveKey('copy.hero.eyebrow', 'Developer · Designer · Creator · Traveler')
        ->not->toHaveKey('copy.notes.footnote')
        ->and(PageCopy::defaultTree()['notes']['footnote'])->toBe('');
});

it('joins paragraphs with a blank line for editing', function () {
    $values = PageCopy::formValues(['copy.aboutIntro.paragraphs' => ['One', 'Two'], 'copy.hero.eyebrow' => 'Hi']);

    expect($values['aboutIntro']['paragraphs'])->toBe("One\n\nTwo")
        ->and($values['hero']['eyebrow'])->toBe('Hi')
        ->and($values['hero']['intro'])->toBe('');
});

it('builds validation rules for every field', function () {
    $rules = PageCopy::rules();

    expect($rules['copy.hero.eyebrow'])->toBe(['nullable', 'string', 'max:255'])
        ->and($rules['copy.aboutIntro.paragraphs'])->toBe(['nullable', 'string', 'max:4000']);
});
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `php artisan test --compact tests/Feature/PageCopyTest.php`
Expected: FAIL — `Class "App\Support\PageCopy" not found`.

- [ ] **Step 3: Create the registry**

Create `backend/app/Support/PageCopy.php`:

```php
<?php

namespace App\Support;

/**
 * Registry of the public site's editable page copy.
 *
 * Each field is stored as a site_settings row keyed "copy.<section>.<field>" and returned by
 * GET /api/v1/site as data.copy.<section>.<field>. The defaults mirror frontend/data/copy.ts.
 */
final class PageCopy
{
    public const TEXT = 'text';

    public const TEXTAREA = 'textarea';

    public const PARAGRAPHS = 'paragraphs';

    /**
     * @return array<string, array{label: string, fields: array<string, array{label: string, type: string, max: int, default: string|list<string>}>}>
     */
    public static function sections(): array
    {
        return [
            'hero' => ['label' => 'Home — hero', 'fields' => [
                'eyebrow' => self::text('Tagline above the name', 'Developer · Designer · Creator · Traveler'),
                'intro' => self::area('Intro sentence', 'I build digital products, create visual stories, and explore the world one journey at a time.'),
                'locationLine' => self::text('Location line', 'BASED IN BIRATNAGAR, NEPAL'),
                'primaryCta' => self::text('Primary button', 'EXPLORE MY WORK ↓'),
                'secondaryCta' => self::text('Secondary button', "LET'S CONNECT ↗"),
            ]],
            'nav' => ['label' => 'Navigation bar', 'fields' => [
                'cta' => self::text('Call-to-action button', "LET'S CONNECT"),
            ]],
            'aboutIntro' => ['label' => 'Home — about intro', 'fields' => [
                'label' => self::text('Small label', 'A LITTLE ABOUT ME'),
                'headline' => self::text('Headline', 'Curious by nature. Creative by practice.'),
                'headlineAccent' => self::text('Headline (highlighted part)', 'Technical by choice.'),
                'paragraphs' => self::paragraphs('Paragraphs', [
                    "I'm an IT student and multi-disciplinary creator from Biratnagar, Nepal. My interests span software development, interface design, video editing, graphic design, and travel.",
                    'I enjoy solving practical problems, learning new technologies, visiting new places, and turning ideas into tangible projects.',
                ]),
                'linkLabel' => self::text('Link text', 'MORE ABOUT ME ↗'),
            ]],
            'aboutFull' => ['label' => 'About page — story', 'fields' => [
                'lead' => self::area('Lead sentence', "I'm Sarthak Neupane, an IT student and multidisciplinary creator based in Biratnagar, Nepal."),
                'paragraphs' => self::paragraphs('Paragraphs', [
                    'My path began with video editing and graphic design — roughly two years of creative project work associated with Himalaya Darshan College — and has moved steadily toward full-stack development and building digital products.',
                    'That background shapes how I build: I care about how a product looks and feels as much as how it works.',
                ]),
                'cvLabel' => self::text('CV link text', 'DOWNLOAD CV ↗'),
            ]],
            'services' => self::heading('Section — services', 'WHAT I DO', 'Three ways I work.'),
            'projects' => self::heading('Section — projects', 'SELECTED WORK', "Things I've built."),
            'creative' => self::heading('Section — creative work', 'CREATIVE STUDIO', 'Beyond code.'),
            'skills' => self::heading('Section — skills', 'SKILLS & INTERESTS', 'Tools of the trade.'),
            'experience' => self::heading('Section — experience', 'EXPERIENCE', 'The path so far.'),
            'travelTeaser' => ['label' => 'Travel — intro and featured story', 'fields' => [
                'label' => self::text('Small label', 'FIELD NOTES · TRAVEL JOURNAL'),
                'title' => self::text('Title', 'Out there, somewhere.'),
                'body' => self::area('Intro text', 'New roads, unfamiliar places, mountain trails, long journeys, and the stories worth bringing home.'),
                'featuredLabel' => self::text('Featured story label', 'FEATURED STORY'),
                'allLink' => self::text('"All stories" link text', 'ALL TRAVEL STORIES ↗'),
            ]],
            'travelGallery' => ['label' => 'Travel — photo gallery', 'fields' => [
                'label' => self::text('Small label', 'TRAVEL PHOTOGRAPHY'),
                'title' => self::text('Title', 'Frames from the road.'),
                'note' => self::text('Note under the title (optional)', ''),
            ]],
            'notes' => ['label' => 'Section — notes', 'fields' => [
                'label' => self::text('Small label', 'WRITING'),
                'title' => self::text('Title', 'Notes from the process.'),
                'footnote' => self::text('Note under the list (optional)', ''),
            ]],
            'philosophy' => ['label' => 'Section — philosophy', 'fields' => [
                'label' => self::text('Small label', 'PHILOSOPHY'),
                'headline' => self::text('Headline', 'Build the system. Understand the problem. Make it simple.'),
                'headlineAccent' => self::text('Headline (highlighted part)', 'Make it useful.'),
                'body' => self::area('Body text', 'Good software starts with understanding the problem before writing a line of code. I try to combine practical engineering with thoughtful design, so what gets built is both solid underneath and clear on the surface.'),
                'aside' => self::area('Side quote', 'Sometimes the best ideas come from stepping away from the screen.'),
            ]],
            'contact' => ['label' => 'Contact section', 'fields' => [
                'heading' => self::text('Heading', "Have something worth building? Let's talk."),
                'body' => self::area('Body text', "Tell me what you're working on, what problem you're solving, or where your next idea might lead."),
            ]],
            'footer' => ['label' => 'Footer', 'fields' => [
                'tagline' => self::text('Tagline', 'Developer · Designer · Visual Editor · Traveler'),
                'copyright' => self::text('Copyright line', '© 2026 Sarthak Neupane'),
            ]],
            'aboutPage' => self::page('Page — About', 'ABOUT', 'The person behind the work.', 'About', 'About Sarthak Neupane — IT student, full-stack developer, designer and visual editor from Biratnagar, Nepal.'),
            'workPage' => self::page('Page — Work', 'WORK', 'Built & made.', 'Work', 'Selected development projects and creative work by Sarthak Neupane: SathiPro, EZ-Bus, a PUBG Mobile championship site and creative media.'),
            'travelPage' => self::page('Page — Travel', 'FIELD NOTES · TRAVEL JOURNAL', 'Out there, somewhere.', 'Travel Journal', 'Field notes and travel stories — treks, road trips and destinations in Nepal and beyond.', 'New roads, unfamiliar places, mountain trails, long journeys, and the stories worth bringing home.'),
            'notesPage' => self::page('Page — Notes', 'WRITING', 'Notes from the process.', 'Notes', 'Notes from the process — writing on building software, design and travel.'),
            'contactPage' => ['label' => 'Page — Contact (search results)', 'fields' => [
                'metaTitle' => self::text('Search/browser title', 'Contact'),
                'metaDescription' => self::area('Search description', 'Get in touch with Sarthak Neupane for freelance development, design, video editing and creative collaborations.'),
            ]],
        ];
    }

    public static function settingKey(string $section, string $field): string
    {
        return "copy.{$section}.{$field}";
    }

    /**
     * @return array<string, string|list<string>>
     */
    public static function defaults(): array
    {
        $defaults = [];

        foreach (self::sections() as $section => $definition) {
            foreach ($definition['fields'] as $field => $spec) {
                if ($spec['default'] !== '' && $spec['default'] !== []) {
                    $defaults[self::settingKey($section, $field)] = $spec['default'];
                }
            }
        }

        return $defaults;
    }

    /**
     * @return array<string, array<string, string|list<string>>>
     */
    public static function defaultTree(): array
    {
        $tree = [];

        foreach (self::sections() as $section => $definition) {
            foreach ($definition['fields'] as $field => $spec) {
                $tree[$section][$field] = $spec['default'];
            }
        }

        return $tree;
    }

    /**
     * @param  array{default: string|list<string>}  $spec
     */
    public static function defaultText(array $spec): string
    {
        return is_array($spec['default']) ? implode("\n\n", $spec['default']) : $spec['default'];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        $rules = ['copy' => ['nullable', 'array']];

        foreach (self::sections() as $section => $definition) {
            foreach ($definition['fields'] as $field => $spec) {
                $rules["copy.{$section}.{$field}"] = ['nullable', 'string', 'max:'.$spec['max']];
            }
        }

        return $rules;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string|list<string>|null>
     */
    public static function toSettings(array $input): array
    {
        $settings = [];

        foreach (self::sections() as $section => $definition) {
            foreach ($definition['fields'] as $field => $spec) {
                $raw = trim((string) data_get($input, "copy.{$section}.{$field}", ''));

                $settings[self::settingKey($section, $field)] = match (true) {
                    $raw === '' => null,
                    $spec['type'] === self::PARAGRAPHS => array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $raw) ?: []))),
                    default => $raw,
                };
            }
        }

        return $settings;
    }

    /**
     * @param  array<string, mixed>  $settings  All site_settings values keyed by setting key.
     * @return array<string, array<string, string|list<string>>>
     */
    public static function apiShape(array $settings): array
    {
        $copy = [];

        foreach (self::sections() as $section => $definition) {
            foreach (array_keys($definition['fields']) as $field) {
                $value = $settings[self::settingKey($section, $field)] ?? null;

                if ($value === null || $value === '' || $value === []) {
                    continue;
                }

                $copy[$section][$field] = $value;
            }
        }

        return $copy;
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, array<string, string>>
     */
    public static function formValues(array $settings): array
    {
        $values = [];

        foreach (self::sections() as $section => $definition) {
            foreach (array_keys($definition['fields']) as $field) {
                $value = $settings[self::settingKey($section, $field)] ?? null;

                $values[$section][$field] = is_array($value) ? implode("\n\n", $value) : (string) ($value ?? '');
            }
        }

        return $values;
    }

    /**
     * @return array{label: string, type: string, max: int, default: string}
     */
    private static function text(string $label, string $default, int $max = 255): array
    {
        return ['label' => $label, 'type' => self::TEXT, 'max' => $max, 'default' => $default];
    }

    /**
     * @return array{label: string, type: string, max: int, default: string}
     */
    private static function area(string $label, string $default, int $max = 1000): array
    {
        return ['label' => $label, 'type' => self::TEXTAREA, 'max' => $max, 'default' => $default];
    }

    /**
     * @param  list<string>  $default
     * @return array{label: string, type: string, max: int, default: list<string>}
     */
    private static function paragraphs(string $label, array $default): array
    {
        return ['label' => $label, 'type' => self::PARAGRAPHS, 'max' => 4000, 'default' => $default];
    }

    /**
     * @return array{label: string, fields: array<string, array{label: string, type: string, max: int, default: string}>}
     */
    private static function heading(string $sectionLabel, string $label, string $title): array
    {
        return ['label' => $sectionLabel, 'fields' => [
            'label' => self::text('Small label', $label),
            'title' => self::text('Title', $title),
        ]];
    }

    /**
     * @return array{label: string, fields: array<string, array{label: string, type: string, max: int, default: string}>}
     */
    private static function page(string $sectionLabel, string $label, string $title, string $metaTitle, string $metaDescription, ?string $body = null): array
    {
        $fields = [
            'label' => self::text('Small label', $label),
            'title' => self::text('Title', $title),
        ];

        if ($body !== null) {
            $fields['body'] = self::area('Intro text', $body);
        }

        $fields['metaTitle'] = self::text('Search/browser title', $metaTitle);
        $fields['metaDescription'] = self::area('Search description', $metaDescription);

        return ['label' => $sectionLabel, 'fields' => $fields];
    }
}
```

- [ ] **Step 4: Run the tests to verify they pass**

Run: `php artisan test --compact tests/Feature/PageCopyTest.php`
Expected: PASS (5 tests).

- [ ] **Step 5: Format**

Run: `vendor/bin/pint --dirty --format agent`

---

## Task 2: Seed defaults and expose `copy` from `/api/v1/site`

**Files:**
- Modify: `backend/database/seeders/PortfolioSeeder.php` (method `settings`)
- Modify: `backend/app/Http/Controllers/Api/V1/SiteController.php` (add `copy` to the response)
- Test: `backend/tests/Feature/PageCopyApiTest.php`

**Interfaces:**
- Consumes: `PageCopy::defaults()`, `PageCopy::apiShape()` (Task 1).
- Produces: `GET /api/v1/site` → `data.copy` object (`{}` when nothing is stored), nested `section → field → string | string[]`.

- [ ] **Step 1: Create the test file**

Run: `php artisan make:test --pest PageCopyApiTest --no-interaction`, then replace its contents with:

```php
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
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `php artisan test --compact tests/Feature/PageCopyApiTest.php`
Expected: FAIL — `data.copy` path missing from the response.

- [ ] **Step 3: Seed the defaults**

In `database/seeders/PortfolioSeeder.php`, add `use App\Support\PageCopy;` to the imports (alphabetical, after `use App\Support\ArticleBlocks;`), and in the `settings` method replace the final loop:

```php
        foreach ($values as $key => $value) {
            SiteSetting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
```

with:

```php
        foreach ([...$values, ...PageCopy::defaults()] as $key => $value) {
            SiteSetting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
```

- [ ] **Step 4: Return `copy` from the API**

In `app/Http/Controllers/Api/V1/SiteController.php`, add `use App\Support\PageCopy;` after `use App\Support\MediaLookup;`, and add one key to the returned array, directly after `'education' => (string) ($settings['education'] ?? ''),`:

```php
            'copy' => (object) PageCopy::apiShape($settings),
```

- [ ] **Step 5: Run the tests to verify they pass**

Run: `php artisan test --compact tests/Feature/PageCopyApiTest.php tests/Feature/PublicApiTest.php tests/Feature/SeederTest.php`
Expected: PASS (existing public API and seeder tests still green).

- [ ] **Step 6: Format**

Run: `vendor/bin/pint --dirty --format agent`

---

## Task 3: "Page content" admin screen

**Files:**
- Create: `backend/app/Http/Controllers/Admin/PageContentController.php`
- Create: `backend/resources/views/admin/page-content.blade.php`
- Modify: `backend/routes/web.php`
- Modify: `backend/resources/views/components/admin/layout.blade.php`
- Test: `backend/tests/Feature/PageContentAdminTest.php`

**Interfaces:**
- Consumes: `PageCopy::sections()`, `rules()`, `toSettings()`, `formValues()`, `defaultText()`; `SiteSetting::allValues()`, `SiteSetting::write()`.
- Produces: routes `admin.page-content.edit` (`GET /admin/page-content`) and `admin.page-content.update` (`PUT /admin/page-content`); form fields named `copy[<section>][<field>]`.

- [ ] **Step 1: Create the test file**

Run: `php artisan make:test --pest PageContentAdminTest --no-interaction`, then replace its contents with:

```php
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
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `php artisan test --compact tests/Feature/PageContentAdminTest.php`
Expected: FAIL — routes return 404.

- [ ] **Step 3: Create the controller**

Create `app/Http/Controllers/Admin/PageContentController.php`:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Support\PageCopy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PageContentController extends Controller
{
    public function edit(): View
    {
        return view('admin.page-content', [
            'sections' => PageCopy::sections(),
            'values' => PageCopy::formValues(SiteSetting::allValues()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(PageCopy::rules());

        $settings = PageCopy::toSettings($request->all());

        DB::transaction(function () use ($settings) {
            foreach ($settings as $key => $value) {
                SiteSetting::write($key, $value);
            }
        });

        return redirect()->route('admin.page-content.edit')->with('status', 'Page content saved.');
    }
}
```

- [ ] **Step 4: Register the routes**

In `routes/web.php`, add `use App\Http\Controllers\Admin\PageContentController;` after the `LoginController` import (keep imports alphabetical: it goes between `DashboardController` and `ResourceController`), and add directly after the two `settings` routes:

```php
        Route::get('page-content', [PageContentController::class, 'edit'])->name('page-content.edit');
        Route::put('page-content', [PageContentController::class, 'update'])->name('page-content.update');
```

- [ ] **Step 5: Add the sidebar link**

In `resources/views/components/admin/layout.blade.php`, replace

```php
            ['Site settings', '/admin/settings', 'admin/settings*'],
```

with

```php
            ['Page content', '/admin/page-content', 'admin/page-content*'],
            ['Site settings', '/admin/settings', 'admin/settings*'],
```

- [ ] **Step 6: Create the view**

Create `resources/views/admin/page-content.blade.php`:

```blade
<x-admin.layout title="Page content">
    <h1 class="mb-2 text-2xl font-semibold tracking-tight">Page content</h1>
    <p class="mb-6 max-w-3xl text-sm text-slate-500">
        Text shown across the public site. Leave a field empty to use the built-in default, shown as the placeholder.
        Separate paragraphs with a blank line.
    </p>

    <form method="POST" action="{{ route('admin.page-content.update') }}" class="max-w-3xl space-y-4">
        @csrf
        @method('PUT')

        @foreach ($sections as $section => $definition)
            <details class="rounded-xl border border-slate-200 bg-white shadow-sm" @if ($errors->has("copy.{$section}.*")) open @endif>
                <summary class="cursor-pointer select-none px-6 py-4 text-sm font-semibold">{{ $definition['label'] }}</summary>
                <div class="space-y-5 border-t border-slate-100 p-6">
                    @foreach ($definition['fields'] as $field => $spec)
                        @php
                            $inputName = "copy[{$section}][{$field}]";
                            $errorKey = "copy.{$section}.{$field}";
                            $inputId = "field-{$section}-{$field}";
                            $current = old($errorKey, $values[$section][$field] ?? '');
                            $placeholder = \App\Support\PageCopy::defaultText($spec);
                        @endphp
                        <div class="space-y-1.5">
                            <label for="{{ $inputId }}" class="block text-sm font-medium text-slate-700">{{ $spec['label'] }}</label>
                            @if ($spec['type'] === 'text')
                                <input id="{{ $inputId }}" type="text" name="{{ $inputName }}" value="{{ $current }}" placeholder="{{ $placeholder }}" maxlength="{{ $spec['max'] }}" class="input">
                            @else
                                <textarea id="{{ $inputId }}" name="{{ $inputName }}" rows="{{ $spec['type'] === 'paragraphs' ? 6 : 3 }}" placeholder="{{ $placeholder }}" class="input">{{ $current }}</textarea>
                            @endif
                            @error($errorKey)
                                <p class="text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endforeach
                </div>
            </details>
        @endforeach

        <button type="submit" class="btn-primary">Save page content</button>
    </form>
</x-admin.layout>
```

- [ ] **Step 7: Run the tests to verify they pass**

Run: `php artisan test --compact tests/Feature/PageContentAdminTest.php tests/Feature/AdminSettingsTest.php`
Expected: PASS.

- [ ] **Step 8: Format**

Run: `vendor/bin/pint --dirty --format agent`

---

## Task 4: FrontendRevalidator service

**Files:**
- Create: `backend/app/Services/FrontendRevalidator.php`
- Modify: `backend/config/portfolio.php`
- Modify: `backend/app/Providers/AppServiceProvider.php` (register singleton)
- Modify: `backend/.env.example`
- Test: `backend/tests/Feature/FrontendRevalidatorTest.php`

**Interfaces:**
- Produces (used by Task 5):
  - `FrontendRevalidator::queue(string ...$tags): void` — records tags; the first call per request schedules one flush at app terminate. No-op when the secret is blank.
  - `FrontendRevalidator::flush(): void` — sends one `POST {frontend_url}/api/revalidate` with the collected unique tags (in first-queued order); never throws; logs failures.
  - `FrontendRevalidator::isEnabled(): bool`
  - Config: `portfolio.revalidate.secret` (`REVALIDATE_SECRET`), `portfolio.revalidate.timeout` (3).

- [ ] **Step 1: Create the test file**

Run: `php artisan make:test --pest FrontendRevalidatorTest --no-interaction`, then replace its contents with:

```php
<?php

use App\Services\FrontendRevalidator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['portfolio.frontend_url' => 'http://next.test', 'portfolio.revalidate.secret' => 's3cret']);
});

it('posts the unique queued tags once with the shared secret', function () {
    Http::fake();
    $revalidator = app(FrontendRevalidator::class);

    $revalidator->queue('site', 'projects');
    $revalidator->queue('site');

    Http::assertNothingSent();

    $revalidator->flush();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->url() === 'http://next.test/api/revalidate'
        && $request->hasHeader('x-revalidate-secret', 's3cret')
        && $request['tags'] === ['site', 'projects']);
});

it('sends nothing when there is nothing queued', function () {
    Http::fake();

    app(FrontendRevalidator::class)->flush();

    Http::assertNothingSent();
});

it('is disabled when the secret is blank', function () {
    config(['portfolio.revalidate.secret' => null]);
    Http::fake();
    $revalidator = app(FrontendRevalidator::class);

    $revalidator->queue('site');
    $revalidator->flush();

    expect($revalidator->isEnabled())->toBeFalse();
    Http::assertNothingSent();
});

it('swallows connection failures', function () {
    Http::fake(fn () => throw new ConnectionException('down'));
    $revalidator = app(FrontendRevalidator::class);
    $revalidator->queue('site');

    expect(fn () => $revalidator->flush())->not->toThrow(Throwable::class);
});

it('swallows error responses', function () {
    Http::fake(['*' => Http::response('', 500)]);
    $revalidator = app(FrontendRevalidator::class);
    $revalidator->queue('site');

    expect(fn () => $revalidator->flush())->not->toThrow(Throwable::class);
});
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `php artisan test --compact tests/Feature/FrontendRevalidatorTest.php`
Expected: FAIL — `Class "App\Services\FrontendRevalidator" not found`.

- [ ] **Step 3: Add config**

In `config/portfolio.php`, add after the `'frontend_url'` entry:

```php
    // Shared secret for POST {frontend_url}/api/revalidate. Blank disables cache pinging (local dev).
    'revalidate' => [
        'secret' => env('REVALIDATE_SECRET'),
        'timeout' => 3,
    ],
```

- [ ] **Step 4: Create the service**

Create `app/Services/FrontendRevalidator.php`:

```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tells the Next.js site which cache tags changed so edits show up immediately.
 *
 * Tags are collected while the request runs and sent once when the application terminates,
 * i.e. after the response and after every database transaction has finished. A failing or
 * unreachable frontend is logged and never affects the admin request.
 */
class FrontendRevalidator
{
    /** @var array<string, true> */
    private array $pending = [];

    private bool $flushScheduled = false;

    public function isEnabled(): bool
    {
        return filled(config('portfolio.revalidate.secret'));
    }

    public function queue(string ...$tags): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        foreach ($tags as $tag) {
            $this->pending[$tag] = true;
        }

        if (! $this->flushScheduled) {
            $this->flushScheduled = true;
            app()->terminating(fn () => $this->flush());
        }
    }

    public function flush(): void
    {
        $tags = array_keys($this->pending);
        $this->pending = [];
        $this->flushScheduled = false;

        if ($tags === [] || ! $this->isEnabled()) {
            return;
        }

        try {
            $response = Http::timeout((int) config('portfolio.revalidate.timeout'))
                ->withHeaders(['x-revalidate-secret' => (string) config('portfolio.revalidate.secret')])
                ->acceptJson()
                ->post(config('portfolio.frontend_url').'/api/revalidate', ['tags' => $tags]);

            if ($response->failed()) {
                Log::warning('Frontend revalidation was rejected.', ['status' => $response->status(), 'tags' => $tags]);
            }
        } catch (Throwable $exception) {
            Log::warning('Frontend revalidation failed.', ['error' => $exception->getMessage(), 'tags' => $tags]);
        }
    }
}
```

- [ ] **Step 5: Register the singleton**

In `app/Providers/AppServiceProvider.php`, add `use App\Services\FrontendRevalidator;` (before `use App\Support\MediaLookup;`) and, at the end of `register()`:

```php
        $this->app->singleton(FrontendRevalidator::class);
```

- [ ] **Step 6: Document the env keys**

Append under `# Portfolio` in `.env.example` (after `MEDIA_MAX_UPLOAD_KB=20480`):

```
# Must equal REVALIDATE_SECRET in the Next.js app. Leave blank to disable instant cache refresh.
REVALIDATE_SECRET=
```

- [ ] **Step 7: Run the tests to verify they pass**

Run: `php artisan test --compact tests/Feature/FrontendRevalidatorTest.php`
Expected: PASS (5 tests).

- [ ] **Step 8: Format**

Run: `vendor/bin/pint --dirty --format agent`

---

## Task 5: Fire revalidation when content changes

**Files:**
- Create: `backend/app/Support/FrontendTags.php`
- Modify: `backend/app/Providers/AppServiceProvider.php` (`boot`)
- Modify: `backend/app/Http/Controllers/Admin/Api/ReorderController.php`
- Test: `backend/tests/Feature/FrontendRevalidationHookTest.php`

**Interfaces:**
- Consumes: `FrontendRevalidator::queue()` (Task 4).
- Produces: `FrontendTags::MODELS` (`array<class-string<Model>, list<string>>`) and `FrontendTags::forModel(string $model): list<string>`. Every `saved`/`deleted` event on a listed model queues its tags; the reorder endpoint queues them explicitly because it uses a raw query update.

- [ ] **Step 1: Create the test file**

Run: `php artisan make:test --pest FrontendRevalidationHookTest --no-interaction`, then replace its contents with:

```php
<?php

use App\Models\Project;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['portfolio.frontend_url' => 'http://next.test', 'portfolio.revalidate.secret' => 's3cret']);
});

function makeProject(string $slug): Project
{
    return Project::create(['slug' => $slug, 'title' => strtoupper($slug), 'category' => 'c', 'description' => 'd']);
}

it('queues tags on model changes and flushes them once when the app terminates', function () {
    Http::fake();

    SiteSetting::write('site.name', 'X');
    makeProject('a');

    Http::assertNothingSent();

    app()->terminate();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request['tags'] === ['site', 'projects']);
});

it('revalidates the resource tag after a reorder request', function () {
    Http::fake();
    $this->actingAs(User::factory()->create());
    $a = makeProject('a');
    $b = makeProject('b');

    $this->postJson('/admin/api/reorder', ['resource' => 'projects', 'ids' => [$b->id, $a->id]])->assertOk();

    Http::assertSent(fn (Request $request) => $request['tags'] === ['projects']);
});

it('does not fail the admin request when the frontend is down', function () {
    Http::fake(fn () => throw new ConnectionException('down'));
    $this->actingAs(User::factory()->create());
    $a = makeProject('a');

    $this->postJson('/admin/api/reorder', ['resource' => 'projects', 'ids' => [$a->id]])->assertOk();
});

it('sends nothing without a secret', function () {
    config(['portfolio.revalidate.secret' => null]);
    Http::fake();

    makeProject('a');
    app()->terminate();

    Http::assertNothingSent();
});
```

- [ ] **Step 2: Run the tests to verify they fail**

Run: `php artisan test --compact tests/Feature/FrontendRevalidationHookTest.php`
Expected: FAIL — nothing is sent (`The expected request was not recorded` / assertSentCount 0).

- [ ] **Step 3: Create the tag map**

Create `app/Support/FrontendTags.php`:

```php
<?php

namespace App\Support;

use App\Models\Article;
use App\Models\CreativeItem;
use App\Models\Media;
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

/**
 * Which frontend cache tags each model feeds: "site" = GET /site, "projects" = GET /projects,
 * "articles" = GET /travel and /notes (including their detail endpoints).
 */
final class FrontendTags
{
    /** @var array<class-string<\Illuminate\Database\Eloquent\Model>, list<string>> */
    public const MODELS = [
        SiteSetting::class => ['site'],
        NavLink::class => ['site'],
        SocialLink::class => ['site'],
        TimelineEntry::class => ['site'],
        SkillGroup::class => ['site'],
        Skill::class => ['site'],
        Service::class => ['site'],
        CreativeItem::class => ['site'],
        TravelPhoto::class => ['site'],
        TravelCategory::class => ['site', 'articles'],
        Project::class => ['projects'],
        Article::class => ['articles'],
        Media::class => ['site', 'projects', 'articles'],
    ];

    /**
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model
     * @return list<string>
     */
    public static function forModel(string $model): array
    {
        return self::MODELS[$model] ?? [];
    }
}
```

- [ ] **Step 4: Hook model events**

In `app/Providers/AppServiceProvider.php`, add `use App\Support\FrontendTags;` (before `use App\Support\MediaLookup;`) and replace the empty `boot()` body:

```php
    public function boot(): void
    {
        foreach (FrontendTags::MODELS as $model => $tags) {
            $queueRevalidation = fn () => app(FrontendRevalidator::class)->queue(...$tags);

            $model::saved($queueRevalidation);
            $model::deleted($queueRevalidation);
        }
    }
```

- [ ] **Step 5: Queue tags on reorder**

In `app/Http/Controllers/Admin/Api/ReorderController.php`, add `use App\Services\FrontendRevalidator;` and `use App\Support\FrontendTags;` to the imports (alphabetical, after `use App\Models\TravelPhoto;`), change the invokable signature to inject the service, and queue after the transaction:

```php
    public function __invoke(Request $request, FrontendRevalidator $revalidator): JsonResponse
```

and replace the end of the method:

```php
        DB::transaction(function () use ($model, $data) {
            foreach ($data['ids'] as $index => $id) {
                $model::query()->whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });

        $revalidator->queue(...FrontendTags::forModel($model));

        return response()->json(['message' => 'Order saved.']);
```

- [ ] **Step 6: Run the tests to verify they pass**

Run: `php artisan test --compact tests/Feature/FrontendRevalidationHookTest.php`
Expected: PASS (4 tests).

- [ ] **Step 7: Run the whole backend suite**

Run: `php artisan test --compact`
Expected: PASS. If an older test that creates models now sees extra `Http` activity it will not fail (no secret is set in tests by default); investigate any failure before moving on.

- [ ] **Step 8: Format**

Run: `vendor/bin/pint --dirty --format agent`

---

## Task 6: Frontend types, default copy, fallback data and merge logic

**Files:**
- Create: `frontend/types/site.ts`
- Create: `frontend/data/copy.ts`
- Create: `frontend/data/siteFallback.ts`
- Create: `frontend/lib/merge.ts`
- Test: `frontend/lib/merge.test.mjs`
- Modify: `frontend/types/common.ts`

**Interfaces:**
- Produces (used by Tasks 7–10):
  - `ImageRef.src: string | null` (`types/common.ts`).
  - `Copy` (= `typeof copyDefaults`) and `copyDefaults` from `data/copy.ts`.
  - `SiteInfo`, `SiteData` from `types/site.ts`.
  - `siteFallback: SiteData` from `data/siteFallback.ts`.
  - `mergeCopy<T>(defaults: T, incoming: unknown): T`, `mergeSite(fallback: SiteData, incoming: unknown): SiteData`, `splitName(name: string): [string, string]` from `lib/merge.ts`.

- [ ] **Step 1: Allow API images without a file**

Replace `frontend/types/common.ts` with:

```ts
export interface ImageRef {
  /** Path under /public ("/images/..."), an absolute http(s) URL from the API, or null when nothing is uploaded yet. */
  src: string | null;
  alt: string;
  /** Shown on the placeholder when the file does not exist yet. */
  label?: string;
}
```

- [ ] **Step 2: Create the site types**

Create `frontend/types/site.ts`:

```ts
import type { Copy } from "@/data/copy";
import type { ImageRef } from "./common";
import type { CreativeItem } from "./project";
import type { TravelPhoto } from "./travel";

export interface SiteInfo {
  name: string;
  shortName: string;
  title: string;
  description: string;
  url: string;
  email: string;
  location: string;
  cvPath: string | null;
  portrait: ImageRef;
  portrait2: ImageRef;
  /** `url: null` renders as "coming soon" instead of a dead link. */
  socials: { label: string; url: string | null }[];
}

export interface Service {
  index: string;
  title: string;
  body: string;
  tech: string;
  cta: string;
  href: string;
}

/** Shape of `GET /api/v1/site`, after merging over the local fallback. */
export interface SiteData {
  site: SiteInfo;
  navLinks: { label: string; href: string }[];
  marqueeItems: string[];
  collabAreas: string[];
  education: string;
  timeline: { title: string; detail: string }[];
  skillGroups: { title: string; items: string[] }[];
  services: Service[];
  creativeItems: CreativeItem[];
  travelFilters: string[];
  travelPhotos: TravelPhoto[];
  copy: Copy;
}
```

- [ ] **Step 3: Create the default copy**

Create `frontend/data/copy.ts` (every string must equal the matching default in `App\Support\PageCopy`; Task 11 checks this):

```ts
/**
 * Default page copy. The API overrides any field the admin has filled in
 * (Admin → Page content); everything else falls back to these strings.
 * Keep identical to backend/app/Support/PageCopy.php.
 */
export const copyDefaults = {
  hero: {
    eyebrow: "Developer · Designer · Creator · Traveler",
    intro: "I build digital products, create visual stories, and explore the world one journey at a time.",
    locationLine: "BASED IN BIRATNAGAR, NEPAL",
    primaryCta: "EXPLORE MY WORK ↓",
    secondaryCta: "LET'S CONNECT ↗",
  },
  nav: { cta: "LET'S CONNECT" },
  aboutIntro: {
    label: "A LITTLE ABOUT ME",
    headline: "Curious by nature. Creative by practice.",
    headlineAccent: "Technical by choice.",
    paragraphs: [
      "I'm an IT student and multi-disciplinary creator from Biratnagar, Nepal. My interests span software development, interface design, video editing, graphic design, and travel.",
      "I enjoy solving practical problems, learning new technologies, visiting new places, and turning ideas into tangible projects.",
    ],
    linkLabel: "MORE ABOUT ME ↗",
  },
  aboutFull: {
    lead: "I'm Sarthak Neupane, an IT student and multidisciplinary creator based in Biratnagar, Nepal.",
    paragraphs: [
      "My path began with video editing and graphic design — roughly two years of creative project work associated with Himalaya Darshan College — and has moved steadily toward full-stack development and building digital products.",
      "That background shapes how I build: I care about how a product looks and feels as much as how it works.",
    ],
    cvLabel: "DOWNLOAD CV ↗",
  },
  services: { label: "WHAT I DO", title: "Three ways I work." },
  projects: { label: "SELECTED WORK", title: "Things I've built." },
  creative: { label: "CREATIVE STUDIO", title: "Beyond code." },
  skills: { label: "SKILLS & INTERESTS", title: "Tools of the trade." },
  experience: { label: "EXPERIENCE", title: "The path so far." },
  travelTeaser: {
    label: "FIELD NOTES · TRAVEL JOURNAL",
    title: "Out there, somewhere.",
    body: "New roads, unfamiliar places, mountain trails, long journeys, and the stories worth bringing home.",
    featuredLabel: "FEATURED STORY",
    allLink: "ALL TRAVEL STORIES ↗",
  },
  travelGallery: { label: "TRAVEL PHOTOGRAPHY", title: "Frames from the road.", note: "" },
  notes: { label: "WRITING", title: "Notes from the process.", footnote: "" },
  philosophy: {
    label: "PHILOSOPHY",
    headline: "Build the system. Understand the problem. Make it simple.",
    headlineAccent: "Make it useful.",
    body: "Good software starts with understanding the problem before writing a line of code. I try to combine practical engineering with thoughtful design, so what gets built is both solid underneath and clear on the surface.",
    aside: "Sometimes the best ideas come from stepping away from the screen.",
  },
  contact: {
    heading: "Have something worth building? Let's talk.",
    body: "Tell me what you're working on, what problem you're solving, or where your next idea might lead.",
  },
  footer: {
    tagline: "Developer · Designer · Visual Editor · Traveler",
    copyright: "© 2026 Sarthak Neupane",
  },
  aboutPage: {
    label: "ABOUT",
    title: "The person behind the work.",
    metaTitle: "About",
    metaDescription:
      "About Sarthak Neupane — IT student, full-stack developer, designer and visual editor from Biratnagar, Nepal.",
  },
  workPage: {
    label: "WORK",
    title: "Built & made.",
    metaTitle: "Work",
    metaDescription:
      "Selected development projects and creative work by Sarthak Neupane: SathiPro, EZ-Bus, a PUBG Mobile championship site and creative media.",
  },
  travelPage: {
    label: "FIELD NOTES · TRAVEL JOURNAL",
    title: "Out there, somewhere.",
    body: "New roads, unfamiliar places, mountain trails, long journeys, and the stories worth bringing home.",
    metaTitle: "Travel Journal",
    metaDescription: "Field notes and travel stories — treks, road trips and destinations in Nepal and beyond.",
  },
  notesPage: {
    label: "WRITING",
    title: "Notes from the process.",
    metaTitle: "Notes",
    metaDescription: "Notes from the process — writing on building software, design and travel.",
  },
  contactPage: {
    metaTitle: "Contact",
    metaDescription:
      "Get in touch with Sarthak Neupane for freelance development, design, video editing and creative collaborations.",
  },
};

export type Copy = typeof copyDefaults;
```

- [ ] **Step 4: Create the fallback site data**

Create `frontend/data/siteFallback.ts`:

```ts
import type { SiteData } from "@/types/site";
import { copyDefaults } from "./copy";
import { education, timeline } from "./experience";
import { creativeItems } from "./projects";
import { collabAreas, marqueeItems, navLinks, site } from "./site";
import { services, skillGroups } from "./skills";
import { travelFilters, travelPhotos } from "./travel";

/** Everything `GET /api/v1/site` returns, built from the local data files. Used when the API is off or unreachable. */
export const siteFallback: SiteData = {
  site: { ...site, socials: [...site.socials] },
  navLinks: [...navLinks],
  marqueeItems: [...marqueeItems],
  collabAreas: [...collabAreas],
  education,
  timeline: [...timeline],
  skillGroups: [...skillGroups],
  services: [...services],
  creativeItems: [...creativeItems],
  travelFilters: [...travelFilters],
  travelPhotos: [...travelPhotos],
  copy: copyDefaults,
};
```

- [ ] **Step 5: Write the failing merge tests**

Create `frontend/lib/merge.test.mjs`:

```js
import assert from "node:assert/strict";
import { test } from "node:test";
import { mergeCopy, mergeSite, splitName } from "./merge.ts";

const defaults = { hero: { eyebrow: "Default eyebrow", intro: "" }, about: { paragraphs: ["a", "b"] } };

test("mergeCopy uses API text, falls back for missing, blank and wrong-typed values", () => {
  const merged = mergeCopy(defaults, {
    hero: { eyebrow: "From API", intro: "   " },
    about: { paragraphs: "not a list" },
  });
  assert.equal(merged.hero.eyebrow, "From API");
  assert.equal(merged.hero.intro, "");
  assert.deepEqual(merged.about.paragraphs, ["a", "b"]);
});

test("mergeCopy accepts a paragraph list and ignores a non-object payload", () => {
  assert.deepEqual(mergeCopy(defaults, { about: { paragraphs: ["x", "y"] } }).about.paragraphs, ["x", "y"]);
  assert.deepEqual(mergeCopy(defaults, null), defaults);
  assert.deepEqual(mergeCopy(defaults, []), defaults);
});

const fallback = {
  site: {
    name: "Fallback Name",
    shortName: "FN.",
    title: "t",
    description: "d",
    url: "https://fallback.example",
    email: "fallback@example.com",
    location: "L",
    cvPath: "/cv/fallback.pdf",
    portrait: { src: "/images/portrait.png", alt: "p" },
    portrait2: { src: "/images/portrait2.jpg", alt: "p2" },
    socials: [{ label: "GitHub", url: null }],
  },
  navLinks: [{ label: "Home", href: "/" }],
  marqueeItems: ["A"],
  collabAreas: ["B"],
  education: "EDU",
  timeline: [],
  skillGroups: [],
  services: [],
  creativeItems: [],
  travelFilters: ["All Stories"],
  travelPhotos: [],
  copy: defaults,
};

test("mergeSite returns the fallback for a non-object payload", () => {
  assert.equal(mergeSite(fallback, undefined), fallback);
  assert.equal(mergeSite(fallback, "oops"), fallback);
});

test("mergeSite prefers API scalars and lists, keeps the fallback for blanks", () => {
  const merged = mergeSite(fallback, {
    site: {
      name: "API Name",
      shortName: "",
      cvPath: null,
      portrait: { src: null, alt: "Portrait", label: "Upload an image in the admin" },
      portrait2: { src: "http://api.test/storage/media/p2.webp", alt: "Portrait 2" },
      socials: [{ label: "GitHub", url: "https://github.com/x" }],
    },
    navLinks: [],
    marqueeItems: ["X", "Y"],
    education: "API EDU",
    copy: { hero: { eyebrow: "From API" } },
  });

  assert.equal(merged.site.name, "API Name");
  assert.equal(merged.site.shortName, "FN.");
  assert.equal(merged.site.cvPath, "/cv/fallback.pdf");
  assert.equal(merged.site.portrait.src, "/images/portrait.png");
  assert.equal(merged.site.portrait2.src, "http://api.test/storage/media/p2.webp");
  assert.deepEqual(merged.site.socials, [{ label: "GitHub", url: "https://github.com/x" }]);
  assert.deepEqual(merged.navLinks, []);
  assert.deepEqual(merged.marqueeItems, ["X", "Y"]);
  assert.deepEqual(merged.collabAreas, ["B"]);
  assert.equal(merged.education, "API EDU");
  assert.equal(merged.copy.hero.eyebrow, "From API");
  assert.deepEqual(merged.copy.about.paragraphs, ["a", "b"]);
});

test("splitName splits the first word from the rest", () => {
  assert.deepEqual(splitName("Sarthak Neupane"), ["Sarthak", "Neupane"]);
  assert.deepEqual(splitName("  Madonna "), ["Madonna", ""]);
  assert.deepEqual(splitName("Mary Jane Watson"), ["Mary", "Jane Watson"]);
});
```

- [ ] **Step 6: Run the tests to verify they fail**

Run (in `frontend/`): `node --test lib/merge.test.mjs`
Expected: FAIL — cannot find module `./merge.ts`.

- [ ] **Step 7: Implement the merge logic**

Create `frontend/lib/merge.ts` (type-only imports so Node can run it directly):

```ts
import type { ImageRef } from "@/types/common";
import type { SiteData } from "@/types/site";

const isRecord = (value: unknown): value is Record<string, unknown> =>
  typeof value === "object" && value !== null && !Array.isArray(value);

const text = (value: unknown, fallback: string): string =>
  typeof value === "string" && value.trim() !== "" ? value : fallback;

/** An API list wins even when empty, so the admin can really remove every item. */
const list = <T>(value: unknown, fallback: T[]): T[] => (Array.isArray(value) ? (value as T[]) : fallback);

function image(value: unknown, fallback: ImageRef): ImageRef {
  if (isRecord(value) && typeof value.src === "string" && value.src !== "" && typeof value.alt === "string") {
    return { src: value.src, alt: value.alt, ...(typeof value.label === "string" && { label: value.label }) };
  }
  return fallback;
}

/** Per-field merge of API copy over the defaults; blank, missing or wrong-typed API values keep the default. */
export function mergeCopy<T extends Record<string, Record<string, string | string[]>>>(
  defaults: T,
  incoming: unknown,
): T {
  const result: Record<string, Record<string, string | string[]>> = {};

  for (const [section, fields] of Object.entries(defaults)) {
    const rawSection = isRecord(incoming) ? incoming[section] : undefined;
    const sectionIn = isRecord(rawSection) ? rawSection : {};
    result[section] = {};

    for (const [field, fallback] of Object.entries(fields)) {
      const value = sectionIn[field];
      if (Array.isArray(fallback)) {
        const valid =
          Array.isArray(value) && value.length > 0 && value.every((v) => typeof v === "string" && v.trim() !== "");
        result[section][field] = valid ? (value as string[]) : fallback;
      } else {
        result[section][field] = text(value, fallback);
      }
    }
  }

  return result as T;
}

/** Merge a `GET /site` payload over the local fallback. A payload that is not an object returns the fallback itself. */
export function mergeSite(fallback: SiteData, incoming: unknown): SiteData {
  if (!isRecord(incoming)) return fallback;
  const s = isRecord(incoming.site) ? incoming.site : {};
  const base = fallback.site;

  return {
    site: {
      name: text(s.name, base.name),
      shortName: text(s.shortName, base.shortName),
      title: text(s.title, base.title),
      description: text(s.description, base.description),
      url: text(s.url, base.url),
      email: text(s.email, base.email),
      location: text(s.location, base.location),
      cvPath: typeof s.cvPath === "string" && s.cvPath !== "" ? s.cvPath : base.cvPath,
      portrait: image(s.portrait, base.portrait),
      portrait2: image(s.portrait2, base.portrait2),
      socials: list(s.socials, base.socials),
    },
    navLinks: list(incoming.navLinks, fallback.navLinks),
    marqueeItems: list(incoming.marqueeItems, fallback.marqueeItems),
    collabAreas: list(incoming.collabAreas, fallback.collabAreas),
    education: text(incoming.education, fallback.education),
    timeline: list(incoming.timeline, fallback.timeline),
    skillGroups: list(incoming.skillGroups, fallback.skillGroups),
    services: list(incoming.services, fallback.services),
    creativeItems: list(incoming.creativeItems, fallback.creativeItems),
    travelFilters: list(incoming.travelFilters, fallback.travelFilters),
    travelPhotos: list(incoming.travelPhotos, fallback.travelPhotos),
    copy: mergeCopy(fallback.copy, incoming.copy),
  };
}

/** "Sarthak Neupane" → ["Sarthak", "Neupane"]; a single word returns an empty second part. */
export function splitName(name: string): [string, string] {
  const [first = "", ...rest] = name.trim().split(/\s+/);
  return [first, rest.join(" ")];
}
```

- [ ] **Step 8: Run the tests to verify they pass**

Run: `node --test lib/merge.test.mjs`
Expected: PASS (4 tests).

- [ ] **Step 9: Type-check**

Run: `yarn tsc --noEmit`
Expected: it may report errors in `data/siteFallback.ts` if a source file's shape differs (e.g. `services` entries or `travelFilters` typing) — fix those at the `siteFallback` assignment by adjusting the spread/map there, not by weakening `SiteData`. It will also report `image.src` possibly-null errors in `components/ImageSlot.tsx` — those are fixed in Task 7. Any other error must be resolved now.

---

## Task 7: API data layer, revalidate route, remote images

**Files:**
- Modify: `frontend/lib/api.ts` (full rewrite)
- Create: `frontend/app/api/revalidate/route.ts`
- Modify: `frontend/next.config.ts`
- Modify: `frontend/components/ImageSlot.tsx`
- Modify: `frontend/.env.example`

**Interfaces:**
- Consumes: `mergeSite`, `siteFallback` (Task 6).
- Produces (used by Tasks 8–10): `getSite(): Promise<SiteData>`, `getProjects(): Promise<Project[]>`, `getTravelStories(): Promise<TravelStory[]>`, `getNotes(): Promise<Note[]>`, `getTravelStory(slug: string): Promise<TravelStory | undefined>`, `getNote(slug: string): Promise<Note | undefined>`, `API_BASE_URL`. Cache tags: `site`, `projects`, `articles`. Route: `POST /api/revalidate`.

- [ ] **Step 1: Rewrite the data layer**

Replace `frontend/lib/api.ts` with:

```ts
import { cacheLife, cacheTag } from "next/cache";
import { notes } from "@/data/notes";
import { projects } from "@/data/projects";
import { siteFallback } from "@/data/siteFallback";
import { travelStories } from "@/data/travel";
import { mergeSite } from "@/lib/merge";
import type { Note } from "@/types/note";
import type { Project } from "@/types/project";
import type { SiteData } from "@/types/site";
import type { TravelStory } from "@/types/travel";

/**
 * Laravel API base URL including the version prefix, e.g. http://localhost:8000/api/v1.
 * When unset (the default), NO network requests are made and the local data files are used.
 */
export const API_BASE_URL = process.env.NEXT_PUBLIC_API_BASE_URL?.replace(/\/$/, "");

type ApiResult = { ok: true; data: unknown } | { ok: false; status: number };

async function request(path: string): Promise<ApiResult> {
  if (!API_BASE_URL) return { ok: false, status: 0 };
  try {
    const res = await fetch(`${API_BASE_URL}${path}`, { headers: { Accept: "application/json" } });
    if (!res.ok) {
      if (res.status !== 404) console.error(`[api] GET ${path} → ${res.status}`);
      return { ok: false, status: res.status };
    }
    const json = await res.json();
    return { ok: true, data: json.data ?? json };
  } catch (error) {
    console.error(`[api] GET ${path} failed`, error);
    return { ok: false, status: 0 };
  }
}

/** Site-wide content: info, navigation, skills, services, timeline, gallery data and page copy. */
export async function getSite(): Promise<SiteData> {
  "use cache";
  cacheTag("site");
  cacheLife({ revalidate: 300, expire: 3600 });

  const res = await request("/site");
  return res.ok ? mergeSite(siteFallback, res.data) : siteFallback;
}

export async function getProjects(): Promise<Project[]> {
  "use cache";
  cacheTag("projects");
  cacheLife({ revalidate: 300, expire: 3600 });

  const res = await request("/projects");
  return res.ok && Array.isArray(res.data) ? (res.data as Project[]) : projects;
}

export async function getTravelStories(): Promise<TravelStory[]> {
  "use cache";
  cacheTag("articles");
  cacheLife({ revalidate: 300, expire: 3600 });

  const res = await request("/travel");
  return res.ok && Array.isArray(res.data) ? (res.data as TravelStory[]) : travelStories;
}

export async function getNotes(): Promise<Note[]> {
  "use cache";
  cacheTag("articles");
  cacheLife({ revalidate: 300, expire: 3600 });

  const res = await request("/notes");
  return res.ok && Array.isArray(res.data) ? (res.data as Note[]) : notes;
}

/** A 404 from the API means hidden or unknown: never fall back to local data for it. */
export async function getTravelStory(slug: string): Promise<TravelStory | undefined> {
  "use cache";
  cacheTag("articles");
  cacheLife({ revalidate: 300, expire: 3600 });

  const res = await request(`/travel/${encodeURIComponent(slug)}`);
  if (res.ok) return res.data as TravelStory;
  if (res.status === 404) return undefined;
  return travelStories.find((s) => s.slug === slug);
}

export async function getNote(slug: string): Promise<Note | undefined> {
  "use cache";
  cacheTag("articles");
  cacheLife({ revalidate: 300, expire: 3600 });

  const res = await request(`/notes/${encodeURIComponent(slug)}`);
  if (res.ok) return res.data as Note;
  if (res.status === 404) return undefined;
  return notes.find((n) => n.slug === slug);
}
```

- [ ] **Step 2: Create the revalidate route**

Create `frontend/app/api/revalidate/route.ts`:

```ts
import { timingSafeEqual } from "node:crypto";
import { revalidateTag } from "next/cache";
import type { NextRequest } from "next/server";

const ALLOWED_TAGS = new Set(["site", "projects", "articles"]);

function secretMatches(provided: string | null): boolean {
  const secret = process.env.REVALIDATE_SECRET;
  if (!secret || !provided) return false;
  const a = Buffer.from(provided);
  const b = Buffer.from(secret);
  return a.length === b.length && timingSafeEqual(a, b);
}

/** Called by Laravel after an admin save: `{ "tags": ["site", ...] }` with the shared secret header. */
export async function POST(request: NextRequest) {
  if (!secretMatches(request.headers.get("x-revalidate-secret"))) {
    return Response.json({ message: "Unauthorized." }, { status: 401 });
  }

  let body: unknown;
  try {
    body = await request.json();
  } catch {
    return Response.json({ message: "Invalid JSON." }, { status: 400 });
  }

  const tags = (body as { tags?: unknown } | null)?.tags;
  if (!Array.isArray(tags) || tags.length === 0 || !tags.every((t) => typeof t === "string" && ALLOWED_TAGS.has(t))) {
    return Response.json({ message: "Unknown or missing tags." }, { status: 400 });
  }

  for (const tag of tags as string[]) {
    revalidateTag(tag, { expire: 0 });
  }

  return Response.json({ revalidated: tags });
}
```

- [ ] **Step 3: Allow backend images**

Replace `frontend/next.config.ts` with:

```ts
import type { NextConfig } from "next";

/** Hosts allowed for next/image: the API origin plus optional extras (e.g. a CDN) from IMAGE_HOSTS. */
function remoteImagePatterns() {
  const sources = [process.env.NEXT_PUBLIC_API_BASE_URL, ...(process.env.IMAGE_HOSTS ?? "").split(",")]
    .map((value) => value?.trim())
    .filter((value): value is string => Boolean(value));

  return sources.map((source) => {
    const url = new URL(source.includes("://") ? source : `https://${source}`);
    return {
      protocol: url.protocol.replace(":", "") as "http" | "https",
      hostname: url.hostname,
      port: url.port,
    };
  });
}

const nextConfig: NextConfig = {
  /* config options here */
  experimental: {
    agentFeedback: true,
  },
  cacheComponents: true,
  partialPrefetching: true,
  images: {
    remotePatterns: remoteImagePatterns(),
    // Next 16 refuses to optimise images from local addresses; the local Laravel dev server needs this.
    dangerouslyAllowLocalIP: process.env.NODE_ENV !== "production",
  },
  turbopack: {
    rules: {
      "*.css": {
        // Skip Next internals (e.g. next/font/google CSS modules), which must not go through Tailwind.
        condition: { not: "foreign" },
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;
```

- [ ] **Step 4: Let `ImageSlot` render remote images**

In `frontend/components/ImageSlot.tsx`, replace the `exists` helper and the first lines of `ImageSlot`:

```tsx
function exists(src: string) {
  try {
    return fs.existsSync(path.join(process.cwd(), "public", src));
  } catch {
    return false;
  }
}

/**
 * Fills its (relatively positioned) parent. If the file isn't in /public yet,
 * renders an honest, labelled placeholder instead of a broken image.
 */
export function ImageSlot({ image, sizes = "100vw", priority, className = "" }: Props) {
  if (exists(image.src)) {
    return (
      <Image
        src={image.src}
```

with:

```tsx
const isRemote = (src: string) => /^https?:\/\//i.test(src);

function exists(src: string) {
  try {
    return fs.existsSync(path.join(process.cwd(), "public", src));
  } catch {
    return false;
  }
}

/**
 * Fills its (relatively positioned) parent. Absolute http(s) URLs (from the API) and files that exist in
 * /public render as images; anything else renders an honest, labelled placeholder instead of a broken image.
 */
export function ImageSlot({ image, sizes = "100vw", priority, className = "" }: Props) {
  const { src } = image;
  if (src && (isRemote(src) || exists(src))) {
    return (
      <Image
        src={src}
```

- [ ] **Step 5: Document the env vars**

Replace `frontend/.env.example` with:

```
NEXT_PUBLIC_SITE_URL=https://your-domain.example
NEXT_PUBLIC_CONTACT_EMAIL=you@example.com
# Laravel API including the version prefix, e.g. http://localhost:8000/api/v1. Empty = use the local data/*.ts files.
NEXT_PUBLIC_API_BASE_URL=
# Must equal REVALIDATE_SECRET in the Laravel .env (never prefix with NEXT_PUBLIC_).
REVALIDATE_SECRET=
# Optional extra image hosts (comma-separated), e.g. a CDN or bucket domain serving the media library.
IMAGE_HOSTS=
```

- [ ] **Step 6: Type-check and lint**

Run (in `frontend/`): `yarn tsc --noEmit` then `yarn lint`
Expected: no errors from `lib/api.ts`, `app/api/revalidate/route.ts`, `next.config.ts`, `ImageSlot.tsx`. Existing components still import `@/data/*` and compile unchanged (they are converted next). If `yarn tsc` complains that `"use cache"` functions must be async or have serializable returns, re-read `node_modules/next/dist/docs/01-app/03-api-reference/01-directives/use-cache.md` and adjust.

- [ ] **Step 7: Verify the revalidate route**

Start the dev server in a terminal: `REVALIDATE_SECRET=test-secret yarn dev` (PowerShell: `$env:REVALIDATE_SECRET="test-secret"; yarn dev`). In another terminal:

```powershell
curl.exe -s -o NUL -w "%{http_code}`n" -X POST http://localhost:3000/api/revalidate -H "content-type: application/json" -d "{\"tags\":[\"site\"]}"
curl.exe -s -o NUL -w "%{http_code}`n" -X POST http://localhost:3000/api/revalidate -H "x-revalidate-secret: wrong" -H "content-type: application/json" -d "{\"tags\":[\"site\"]}"
curl.exe -s -o NUL -w "%{http_code}`n" -X POST http://localhost:3000/api/revalidate -H "x-revalidate-secret: test-secret" -H "content-type: application/json" -d "{\"tags\":[\"bogus\"]}"
curl.exe -s -X POST http://localhost:3000/api/revalidate -H "x-revalidate-secret: test-secret" -H "content-type: application/json" -d "{\"tags\":[\"site\",\"projects\"]}"
```

Expected: `401`, `401`, `400`, then `{"revalidated":["site","projects"]}`. Stop the dev server afterwards.

---

## Task 8: Layout, navigation, footer and hero

**Files:**
- Modify: `frontend/app/layout.tsx`
- Modify: `frontend/app/page.tsx`
- Modify: `frontend/components/Navbar.tsx`
- Modify: `frontend/components/Footer.tsx`
- Modify: `frontend/components/Hero.tsx`
- Modify: `frontend/components/SocialLinks.tsx`

**Interfaces:**
- Consumes: `getSite()`, `splitName()`, `Copy`.
- Produces: `Navbar({ shortName, name, links, cta })`, `Hero({ portrait, name, copy })`, async server components `Footer()` and `SocialLinks({ className? })`.

- [ ] **Step 1: Root layout reads site data**

Replace `frontend/app/layout.tsx` with:

```tsx
import type { Metadata, Viewport } from "next";
import { Inter, Syne } from "next/font/google";
import "./globals.css";
import { Cursor } from "@/components/Cursor";
import { Footer } from "@/components/Footer";
import { MotionProvider } from "@/components/Motion";
import { Navbar } from "@/components/Navbar";
import { getSite } from "@/lib/api";

const syne = Syne({ variable: "--font-syne", subsets: ["latin"], weight: ["600", "800"] });
const inter = Inter({ variable: "--font-inter", subsets: ["latin"], weight: ["300", "400", "500"] });

export async function generateMetadata(): Promise<Metadata> {
  const { site } = await getSite();
  return {
    metadataBase: new URL(site.url),
    title: { default: site.title, template: `%s — ${site.name}` },
    description: site.description,
    alternates: { canonical: "/" },
    openGraph: {
      type: "website",
      siteName: site.name,
      title: site.title,
      description: site.description,
      url: "/",
    },
    twitter: { card: "summary_large_image", title: site.title, description: site.description },
  };
}

export const viewport: Viewport = { themeColor: "#0f0f0f" };

export default async function RootLayout({ children }: LayoutProps<"/">) {
  const { site, navLinks, copy } = await getSite();
  return (
    <html lang="en" className={`${syne.variable} ${inter.variable}`}>
      <body className="flex min-h-screen flex-col">
        <a href="#main" className="skip-link">
          Skip to content
        </a>
        <MotionProvider>
          <Navbar shortName={site.shortName} name={site.name} links={navLinks} cta={copy.nav.cta} />
          <main id="main" className="flex-1">
            {children}
          </main>
          <Footer />
          <Cursor />
        </MotionProvider>
      </body>
    </html>
  );
}
```

- [ ] **Step 2: Navbar takes props**

In `frontend/components/Navbar.tsx` make these exact replacements:

1. Remove the line `import { navLinks, site } from "@/data/site";`.
2. Replace `export function Navbar() {` with:

```tsx
interface NavbarProps {
  shortName: string;
  name: string;
  links: { label: string; href: string }[];
  cta: string;
}

export function Navbar({ shortName, name, links, cta }: NavbarProps) {
```

3. Replace `aria-label="Sarthak Neupane — home">` with ``aria-label={`${name} — home`}>``.
4. Replace both `{site.shortName}` occurrences (logo link and mobile menu header) with `{shortName}`.
5. Replace both `navLinks.map(` occurrences (desktop list and mobile list) with `links.map(`.
6. Replace both `LET&apos;S CONNECT` occurrences (desktop button and mobile button) with `{cta}`.

- [ ] **Step 3: Footer reads site data**

Replace `frontend/components/Footer.tsx` with:

```tsx
import Link from "next/link";
import { getSite } from "@/lib/api";
import { SocialLinks } from "./SocialLinks";

export async function Footer() {
  const { site, navLinks, copy } = await getSite();
  const links = navLinks.filter((l) => l.href !== "/");

  return (
    <footer className="border-t border-border bg-black">
      <div className="mx-auto grid max-w-[1280px] gap-10 px-5 py-14 md:grid-cols-2 md:px-8">
        <div>
          <p className="font-display text-2xl font-extrabold tracking-tight">{site.name.toUpperCase()}</p>
          <p className="mt-2 text-sm text-muted-foreground">{copy.footer.tagline}</p>
          <a href={`mailto:${site.email}`} className="link-arrow mt-6 inline-block">
            {site.email}
          </a>
        </div>
        <div className="space-y-6 md:text-right">
          <nav aria-label="Footer">
            <ul className="flex flex-wrap gap-x-6 gap-y-2 md:justify-end">
              {links.map((l) => (
                <li key={l.href}>
                  <Link href={l.href} className="text-sm hover:text-primary">
                    {l.label}
                  </Link>
                </li>
              ))}
            </ul>
          </nav>
          <SocialLinks className="md:justify-end" />
        </div>
      </div>
      <div className="border-t border-border py-5 text-center text-xs text-muted-foreground">
        {copy.footer.copyright}
      </div>
    </footer>
  );
}
```

- [ ] **Step 4: SocialLinks reads site data**

Replace `frontend/components/SocialLinks.tsx` with:

```tsx
import { getSite } from "@/lib/api";

/** Renders real links when a URL is set in the admin, otherwise an honest "soon" label. */
export async function SocialLinks({ className = "" }: { className?: string }) {
  const { site } = await getSite();
  return (
    <ul className={`flex flex-wrap gap-x-6 gap-y-2 ${className}`}>
      {site.socials.map((s) => (
        <li key={s.label}>
          {s.url ? (
            <a href={s.url} target="_blank" rel="noopener noreferrer" className="link-arrow">
              {s.label}
            </a>
          ) : (
            <span className="text-sm opacity-60" title="Link coming soon">
              {s.label} <span className="text-xs">(soon)</span>
            </span>
          )}
        </li>
      ))}
    </ul>
  );
}
```

- [ ] **Step 5: Hero takes copy**

In `frontend/components/Hero.tsx` make these exact replacements:

1. After `import type { ReactNode } from "react";` add:

```tsx
import type { Copy } from "@/data/copy";
import { splitName } from "@/lib/merge";
```

2. Replace

```tsx
export function Hero({ portrait }: { portrait: ReactNode }) {
  return (
```

with

```tsx
export function Hero({ portrait, name, copy }: { portrait: ReactNode; name: string; copy: Copy["hero"] }) {
  const [firstName, lastName] = splitName(name);
  return (
```

3. Replace `<h1 className="sr-only">Sarthak Neupane</h1>` with `<h1 className="sr-only">{name}</h1>`.
4. Replace the text `Developer · Designer · Creator · Traveler` (inside the first `<motion.p>`) with `{copy.eyebrow}`.
5. Replace `<Line delay={0.15}>Sarthak</Line>` with `<Line delay={0.15}>{firstName}</Line>` and `<Line delay={0.3}>Neupane</Line>` with `<Line delay={0.3}>{lastName}</Line>`.
6. Replace the sentence `I build digital products, create visual stories, and explore the world one journey at a time.` with `{copy.intro}`.
7. Replace `BASED IN BIRATNAGAR, NEPAL` with `{copy.locationLine}`.
8. Replace `EXPLORE MY WORK ↓` with `{copy.primaryCta}` and `LET&apos;S CONNECT ↗` with `{copy.secondaryCta}`.

- [ ] **Step 6: Home page passes data to the hero**

In `frontend/app/page.tsx`: replace `import { site } from "@/data/site";` with `import { getSite } from "@/lib/api";`, and replace the `Home` function's opening lines

```tsx
export default function Home() {
  return (
    <>
      <Hero portrait={<ImageSlot image={site.portrait} sizes="(min-width: 768px) 34vw, 70vw" priority />} />
```

with

```tsx
export default async function Home() {
  const { site, copy } = await getSite();
  return (
    <>
      <Hero
        portrait={<ImageSlot image={site.portrait} sizes="(min-width: 768px) 34vw, 70vw" priority />}
        name={site.name}
        copy={copy.hero}
      />
```

- [ ] **Step 7: Verify**

Run: `yarn tsc --noEmit`
Expected: no errors in the files edited in this task (other components still compile against `@/data/*`).

---

## Task 9: Home-page sections and shared section components

**Files:**
- Modify: `frontend/components/{About,Services,Marquee,Projects,CreativeWork,TechStack,Philosophy,Notes,Contact,Experience,TravelJournal,TravelGrid}.tsx`

**Interfaces:**
- Consumes: `getSite()` and the existing `getProjects/getNotes/getTravelStories`.
- Produces: all section components are async server components reading `getSite()` themselves; `TravelGrid` takes `filters: string[]`.

- [ ] **Step 1: About**

Replace `frontend/components/About.tsx` with:

```tsx
import Link from "next/link";
import { getSite } from "@/lib/api";
import { ImageSlot } from "./ImageSlot";
import { Reveal, ZoomFrame } from "./Motion";
import { Container } from "./ui";

/** Short intro used on the home page. */
export async function AboutIntro() {
  const { site, copy } = await getSite();
  const c = copy.aboutIntro;
  return (
    <section id="about" className="py-24 md:py-40">
      <Container className="grid items-center gap-12 md:grid-cols-12 md:gap-8">
        <Reveal className="md:col-span-7">
          <p className="label mb-6">{c.label}</p>
          <h2 className="font-display text-[clamp(2.25rem,6vw,5.5rem)] font-extrabold leading-[1] tracking-tight">
            {c.headline} <span className="text-primary">{c.headlineAccent}</span>
          </h2>
          <div className="mt-8 max-w-xl space-y-4 text-lg leading-relaxed text-muted-foreground">
            {c.paragraphs.map((p) => (
              <p key={p}>{p}</p>
            ))}
          </div>
          <Link href="/about" className="link-arrow mt-8 inline-block">
            {c.linkLabel}
          </Link>
        </Reveal>
        <div className="md:col-span-4 md:col-start-9">
          <ZoomFrame className="aspect-[4/5]">
            <ImageSlot image={site.portrait2} sizes="(min-width: 768px) 30vw, 90vw" />
          </ZoomFrame>
        </div>
      </Container>
    </section>
  );
}

/** Full two-column about used on /about. */
export async function AboutFull() {
  const { site, education, copy } = await getSite();
  const c = copy.aboutFull;
  return (
    <section className="pb-24 md:pb-32">
      <Container className="grid gap-12 md:grid-cols-12 md:gap-10">
        <div className="md:col-span-5">
          <ZoomFrame className="aspect-[4/5]">
            <ImageSlot image={site.portrait} sizes="(min-width: 768px) 40vw, 90vw" />
          </ZoomFrame>
        </div>
        <Reveal className="md:col-span-6 md:col-start-7">
          <p className="font-display text-3xl font-extrabold leading-tight tracking-tight md:text-4xl">{c.lead}</p>
          <div className="mt-8 space-y-5 text-lg leading-relaxed text-muted-foreground">
            {c.paragraphs.map((p) => (
              <p key={p}>{p}</p>
            ))}
          </div>
          <p className="label mt-10 !text-foreground">{education}</p>
          {site.cvPath && (
            <a href={site.cvPath} download className="link-arrow mt-8 inline-block text-primary">
              {c.cvLabel}
            </a>
          )}
        </Reveal>
      </Container>
    </section>
  );
}
```

- [ ] **Step 2: Services**

Replace `frontend/components/Services.tsx` with:

```tsx
import Link from "next/link";
import { getSite } from "@/lib/api";
import { Reveal } from "./Motion";
import { Container, SectionHeading } from "./ui";

export async function Services() {
  const { services, copy } = await getSite();
  return (
    <section className="border-t border-border py-24 md:py-32">
      <Container>
        <SectionHeading label={copy.services.label} title={copy.services.title} />
        <div className="grid gap-px border border-border bg-border md:grid-cols-3">
          {services.map((s, i) => (
            <Reveal key={s.index} delay={i * 0.1} className="flex flex-col bg-background p-8 md:p-10">
              <span className="font-display text-sm font-semibold text-primary">{s.index} —</span>
              <h3 className="mt-6 font-display text-3xl font-extrabold tracking-tight">{s.title}</h3>
              <p className="mt-5 leading-relaxed text-muted-foreground">{s.body}</p>
              <p className="label mt-6 !normal-case !tracking-wide">{s.tech}</p>
              <Link href={s.href} className="link-arrow mt-auto self-start pt-10">
                {s.cta}
              </Link>
            </Reveal>
          ))}
        </div>
      </Container>
    </section>
  );
}
```

- [ ] **Step 3: Marquee**

Replace `frontend/components/Marquee.tsx` with:

```tsx
import { getSite } from "@/lib/api";

export async function Marquee() {
  const { marqueeItems } = await getSite();
  const row = (hidden: boolean) => (
    <ul className="flex shrink-0 items-center" aria-hidden={hidden || undefined}>
      {marqueeItems.map((item) => (
        <li
          key={item}
          className="flex items-center whitespace-nowrap font-display text-3xl font-semibold tracking-tight md:text-5xl"
        >
          <span className="px-6 md:px-10">{item}</span>
          <span className="text-primary">·</span>
        </li>
      ))}
    </ul>
  );
  return (
    <section
      aria-label="Technologies and disciplines"
      className="group overflow-hidden border-y border-border py-6 text-muted-foreground opacity-60 transition-opacity hover:opacity-100 md:py-8"
    >
      <div className="marquee-track flex w-max group-hover:[animation-play-state:paused]">
        {row(false)}
        {row(true)}
      </div>
    </section>
  );
}
```

- [ ] **Step 4: Projects heading**

In `frontend/components/Projects.tsx` replace

```tsx
  const projects = await getProjects();
```

with

```tsx
  const [projects, { copy }] = await Promise.all([getProjects(), getSite()]);
```

replace `import { getProjects } from "@/lib/api";` with `import { getProjects, getSite } from "@/lib/api";`, and replace `<SectionHeading label="SELECTED WORK" title="Things I've built." />` with `<SectionHeading label={copy.projects.label} title={copy.projects.title} />`.

- [ ] **Step 5: Creative work**

In `frontend/components/CreativeWork.tsx`: replace `import { creativeItems } from "@/data/projects";` with `import { getSite } from "@/lib/api";`; replace `export function CreativeWork() {\n  return (` with:

```tsx
export async function CreativeWork() {
  const { creativeItems, copy } = await getSite();
  return (
```

and replace `<SectionHeading label="CREATIVE STUDIO" title="Beyond code." />` with `<SectionHeading label={copy.creative.label} title={copy.creative.title} />`.

- [ ] **Step 6: Skills, experience, philosophy**

Replace `frontend/components/TechStack.tsx` with:

```tsx
import { getSite } from "@/lib/api";
import { Reveal } from "./Motion";
import { Container, SectionHeading } from "./ui";

export async function TechStack() {
  const { skillGroups, copy } = await getSite();
  return (
    <section className="border-t border-border py-24 md:py-32">
      <Container>
        <SectionHeading label={copy.skills.label} title={copy.skills.title} />
        <div className="space-y-16">
          {skillGroups.map((g) => (
            <Reveal key={g.title}>
              <h3 className="label mb-6 !text-primary">{g.title}</h3>
              <ul className="flex flex-wrap gap-x-6 gap-y-2 md:gap-x-10">
                {g.items.map((i) => (
                  <li
                    key={i}
                    className="font-display text-3xl font-semibold tracking-tight text-foreground/90 transition-colors hover:text-primary md:text-5xl"
                  >
                    {i}
                  </li>
                ))}
              </ul>
            </Reveal>
          ))}
        </div>
      </Container>
    </section>
  );
}
```

Replace `frontend/components/Experience.tsx` with:

```tsx
import { getSite } from "@/lib/api";
import { Reveal } from "./Motion";
import { Container, SectionHeading } from "./ui";

export async function Experience() {
  const { timeline, copy } = await getSite();
  return (
    <section className="border-t border-border py-24 md:py-32">
      <Container>
        <SectionHeading label={copy.experience.label} title={copy.experience.title} />
        <ol className="border-t border-border">
          {timeline.map((t, i) => (
            <Reveal as="li" key={t.title} className="grid gap-3 border-b border-border py-8 md:grid-cols-12 md:gap-8">
              <span className="label md:col-span-1">0{i + 1}</span>
              <h3 className="font-display text-2xl font-semibold md:col-span-4">{t.title}</h3>
              <p className="text-muted-foreground md:col-span-6 md:col-start-7">{t.detail}</p>
            </Reveal>
          ))}
        </ol>
      </Container>
    </section>
  );
}
```

Replace `frontend/components/Philosophy.tsx` with:

```tsx
import { getSite } from "@/lib/api";
import { Reveal } from "./Motion";
import { Container } from "./ui";

export async function Philosophy() {
  const { copy } = await getSite();
  const c = copy.philosophy;
  return (
    <section className="border-t border-border py-28 md:py-44">
      <Container>
        <Reveal>
          <p className="label mb-8">{c.label}</p>
          <p className="font-display text-[clamp(2.25rem,7vw,6.5rem)] font-extrabold leading-[1] tracking-tight">
            {c.headline} <span className="text-primary">{c.headlineAccent}</span>
          </p>
        </Reveal>
        <div className="mt-14 grid gap-10 md:grid-cols-12">
          <Reveal className="md:col-span-5 md:col-start-1">
            <p className="text-lg leading-relaxed text-muted-foreground">{c.body}</p>
          </Reveal>
          <Reveal delay={0.1} className="md:col-span-5 md:col-start-8">
            <p className="font-display text-2xl font-semibold leading-snug md:text-3xl">{c.aside}</p>
          </Reveal>
        </div>
      </Container>
    </section>
  );
}
```

- [ ] **Step 7: Notes list and contact**

In `frontend/components/Notes.tsx`: replace `import { getNotes } from "@/lib/api";` with `import { getNotes, getSite } from "@/lib/api";`; replace `const notes = await getNotes();` with `const [notes, { copy }] = await Promise.all([getNotes(), getSite()]);`; replace `{withHeading && <SectionHeading label="WRITING" title="Notes from the process." />}` with `{withHeading && <SectionHeading label={copy.notes.label} title={copy.notes.title} />}`; and replace the footnote paragraph

```tsx
        <p className="mt-6 text-sm text-muted-foreground">
          These are editable draft topics, not published articles. Add real writing in data/notes.ts.
        </p>
```

with

```tsx
        {copy.notes.footnote && <p className="mt-6 text-sm text-muted-foreground">{copy.notes.footnote}</p>}
```

Replace `frontend/components/Contact.tsx` with:

```tsx
import { getSite } from "@/lib/api";
import { Reveal } from "./Motion";
import { SocialLinks } from "./SocialLinks";
import { Container } from "./ui";

export async function Contact() {
  const { site, collabAreas, copy } = await getSite();
  return (
    <section id="contact" className="bg-primary text-primary-foreground">
      <Container className="py-24 md:py-36">
        <Reveal>
          <h2 className="font-display text-[clamp(2.5rem,9vw,8.5rem)] font-extrabold leading-[0.95] tracking-tight">
            {copy.contact.heading}
          </h2>
          <p className="mt-8 max-w-xl text-lg">{copy.contact.body}</p>
        </Reveal>
        <ul className="mt-12 grid gap-x-8 gap-y-3 sm:grid-cols-2 lg:grid-cols-3">
          {collabAreas.map((a) => (
            <li key={a} className="border-t border-primary-foreground/40 pt-3 text-sm font-medium">
              {a}
            </li>
          ))}
        </ul>
        <div className="mt-14 flex flex-col gap-8 md:flex-row md:items-end md:justify-between">
          <a
            href={`mailto:${site.email}`}
            className="font-display text-2xl font-extrabold underline decoration-2 underline-offset-8 md:text-4xl"
          >
            {site.email}
          </a>
          <SocialLinks />
        </div>
      </Container>
    </section>
  );
}
```

- [ ] **Step 8: Travel components**

In `frontend/components/TravelJournal.tsx`:

1. Replace the two imports

```tsx
import { getTravelStories } from "@/lib/api";
import { travelPhotos } from "@/data/travel";
```

with

```tsx
import { getSite, getTravelStories } from "@/lib/api";
```

2. In `TravelFeatured`, replace `const story = (await getTravelStories()).find((s) => s.featured);\n  if (!story) return null;` with:

```tsx
  const [stories, { copy }] = await Promise.all([getTravelStories(), getSite()]);
  const story = stories.find((s) => s.featured);
  if (!story) return null;
```

   replace `FEATURED STORY {story.draft && <DraftTag className="ml-3" />}` with `{copy.travelTeaser.featuredLabel} {story.draft && <DraftTag className="ml-3" />}`, and replace the hardcoded heading text `LANGTANG VALLEY` with `{story.title.toUpperCase()}`.

3. Replace `TravelIntro` with:

```tsx
export async function TravelIntro() {
  const { copy } = await getSite();
  const c = copy.travelTeaser;
  return (
    <Container className="pb-12 pt-24 md:pb-16 md:pt-32">
      <Reveal>
        <p className="label mb-5">{c.label}</p>
        <h2 className="font-display text-[clamp(2.5rem,8vw,7rem)] font-extrabold leading-[0.95] tracking-tight">
          {c.title}
        </h2>
        <p className="mt-6 max-w-xl text-lg text-muted-foreground">{c.body}</p>
      </Reveal>
    </Container>
  );
}
```

4. In `TravelTeaser`, replace `const stories = (await getTravelStories()).slice(0, 3);` with `const [allStories, { copy }] = await Promise.all([getTravelStories(), getSite()]);\n  const stories = allStories.slice(0, 3);` and replace `ALL TRAVEL STORIES ↗` with `{copy.travelTeaser.allLink}`.

5. In `TravelListing`, replace `const stories = await getTravelStories();` with `const [stories, { travelFilters }] = await Promise.all([getTravelStories(), getSite()]);` and replace `<TravelGrid stories={stories} cards=` with `<TravelGrid stories={stories} filters={travelFilters} cards=`.

6. Replace `TravelGallery` with:

```tsx
export async function TravelGallery() {
  const { travelPhotos, copy } = await getSite();
  const c = copy.travelGallery;
  return (
    <section className="border-t border-border py-24 md:py-32">
      <Container>
        <Reveal className="mb-12">
          <p className="label mb-5">{c.label}</p>
          <h2 className="font-display text-[clamp(2rem,6vw,5rem)] font-extrabold leading-none tracking-tight">
            {c.title}
          </h2>
          {c.note && <p className="mt-4 text-sm text-muted-foreground">{c.note}</p>}
        </Reveal>
        <div className="grid grid-cols-2 gap-4 md:grid-cols-3 md:gap-6">
          {travelPhotos.map((p) => (
            <figure key={p.id} className={p.aspect === "landscape" ? "col-span-2 md:col-span-1" : ""}>
              <ZoomFrame cursor className={p.aspect === "landscape" ? "aspect-[4/3]" : "aspect-[3/4]"}>
                <ImageSlot image={p.image} sizes="(min-width: 768px) 33vw, 50vw" />
              </ZoomFrame>
              <figcaption className="label mt-3">{p.theme}</figcaption>
            </figure>
          ))}
        </div>
      </Container>
    </section>
  );
}
```

In `frontend/components/TravelGrid.tsx`: remove `import { travelFilters } from "@/data/travel";` and the line `type Filter = (typeof travelFilters)[number];`; replace the component signature and first state line

```tsx
export function TravelGrid({ stories, cards }: { stories: TravelStory[]; cards: ReactNode[] }) {
  const [active, setActive] = useState<Filter>("All Stories");
```

with

```tsx
export function TravelGrid({
  stories,
  cards,
  filters,
}: {
  stories: TravelStory[];
  cards: ReactNode[];
  filters: string[];
}) {
  const [active, setActive] = useState("All Stories");
```

and replace `{travelFilters.map((f) => (` with `{filters.map((f) => (`. In the `.filter(...)` call replace `s.categories.includes(active as never)` with `(s.categories as string[]).includes(active)`.

- [ ] **Step 9: Verify**

Run: `yarn tsc --noEmit` then `yarn lint`
Expected: no errors. (`app/**` pages still need updating in Task 10; they compile because the components keep the same names.) Run `Grep` for `@/data` in `components/` — only `components/ui.tsx` must be absent from the list and no component may import `@/data/*`.

---

## Task 10: Pages, article routes, SEO files

**Files:**
- Modify: `frontend/app/{about,work,travel,notes,contact}/page.tsx`
- Modify: `frontend/app/travel/[slug]/page.tsx`, `frontend/app/notes/[slug]/page.tsx`
- Modify: `frontend/components/ArticleLayout.tsx`
- Modify: `frontend/app/sitemap.ts`, `frontend/app/robots.ts`, `frontend/app/opengraph-image.tsx`

**Interfaces:**
- Consumes: `getSite()`, `getTravelStories()`, `getNotes()`, `getTravelStory()`, `getNote()`.

- [ ] **Step 1: Static pages**

Replace `frontend/app/about/page.tsx` with:

```tsx
import type { Metadata } from "next";
import { AboutFull } from "@/components/About";
import { Experience } from "@/components/Experience";
import { Philosophy } from "@/components/Philosophy";
import { TechStack } from "@/components/TechStack";
import { PageHeader } from "@/components/ui";
import { getSite } from "@/lib/api";

export async function generateMetadata(): Promise<Metadata> {
  const { site, copy } = await getSite();
  const page = copy.aboutPage;
  return {
    title: page.metaTitle,
    description: page.metaDescription,
    alternates: { canonical: "/about" },
    openGraph: { url: "/about", title: `${page.metaTitle} — ${site.name}` },
  };
}

export default async function AboutPage() {
  const { copy } = await getSite();
  return (
    <>
      <PageHeader label={copy.aboutPage.label} title={copy.aboutPage.title} />
      <AboutFull />
      <Experience />
      <TechStack />
      <Philosophy />
    </>
  );
}
```

Replace `frontend/app/work/page.tsx` with:

```tsx
import type { Metadata } from "next";
import { Contact } from "@/components/Contact";
import { CreativeWork } from "@/components/CreativeWork";
import { Projects } from "@/components/Projects";
import { PageHeader } from "@/components/ui";
import { getSite } from "@/lib/api";

export async function generateMetadata(): Promise<Metadata> {
  const { site, copy } = await getSite();
  const page = copy.workPage;
  return {
    title: page.metaTitle,
    description: page.metaDescription,
    alternates: { canonical: "/work" },
    openGraph: { url: "/work", title: `${page.metaTitle} — ${site.name}` },
  };
}

export default async function WorkPage() {
  const { copy } = await getSite();
  return (
    <>
      <PageHeader label={copy.workPage.label} title={copy.workPage.title} />
      <Projects />
      <CreativeWork />
      <Contact />
    </>
  );
}
```

Replace `frontend/app/travel/page.tsx` with:

```tsx
import type { Metadata } from "next";
import { TravelFeatured, TravelGallery, TravelListing } from "@/components/TravelJournal";
import { PageHeader } from "@/components/ui";
import { getSite } from "@/lib/api";

export async function generateMetadata(): Promise<Metadata> {
  const { site, copy } = await getSite();
  const page = copy.travelPage;
  return {
    title: page.metaTitle,
    description: page.metaDescription,
    alternates: { canonical: "/travel" },
    openGraph: { url: "/travel", title: `${page.metaTitle} — ${site.name}` },
  };
}

export default async function TravelPage() {
  const { copy } = await getSite();
  return (
    <>
      <PageHeader label={copy.travelPage.label} title={copy.travelPage.title}>
        {copy.travelPage.body}
      </PageHeader>
      <TravelFeatured />
      <TravelListing />
      <TravelGallery />
    </>
  );
}
```

Replace `frontend/app/notes/page.tsx` with:

```tsx
import type { Metadata } from "next";
import { NotesList } from "@/components/Notes";
import { PageHeader } from "@/components/ui";
import { getSite } from "@/lib/api";

export async function generateMetadata(): Promise<Metadata> {
  const { site, copy } = await getSite();
  const page = copy.notesPage;
  return {
    title: page.metaTitle,
    description: page.metaDescription,
    alternates: { canonical: "/notes" },
    openGraph: { url: "/notes", title: `${page.metaTitle} — ${site.name}` },
  };
}

export default async function NotesPage() {
  const { copy } = await getSite();
  return (
    <>
      <PageHeader label={copy.notesPage.label} title={copy.notesPage.title} />
      <NotesList withHeading={false} />
    </>
  );
}
```

Replace `frontend/app/contact/page.tsx` with:

```tsx
import type { Metadata } from "next";
import { Contact } from "@/components/Contact";
import { getSite } from "@/lib/api";

export async function generateMetadata(): Promise<Metadata> {
  const { site, copy } = await getSite();
  const page = copy.contactPage;
  return {
    title: page.metaTitle,
    description: page.metaDescription,
    alternates: { canonical: "/contact" },
    openGraph: { url: "/contact", title: `${page.metaTitle} — ${site.name}` },
  };
}

export default function ContactPage() {
  return (
    <div className="pt-[72px]">
      <Contact />
    </div>
  );
}
```

- [ ] **Step 2: Article routes use the API list for static params**

In `frontend/app/travel/[slug]/page.tsx` remove `import { travelStories } from "@/data/travel";` and replace

```tsx
export function generateStaticParams() {
  return travelStories.map((s) => ({ slug: s.slug }));
}
```

with

```tsx
export async function generateStaticParams() {
  return (await getTravelStories()).map((s) => ({ slug: s.slug }));
}
```

In `frontend/app/notes/[slug]/page.tsx` remove `import { notes } from "@/data/notes";` and replace

```tsx
export function generateStaticParams() {
  return notes.map((n) => ({ slug: n.slug }));
}
```

with

```tsx
export async function generateStaticParams() {
  return (await getNotes()).map((n) => ({ slug: n.slug }));
}
```

- [ ] **Step 3: ArticleLayout reads the site URL**

In `frontend/components/ArticleLayout.tsx` replace `import { site } from "@/data/site";` with `import { getSite } from "@/lib/api";`, replace `export function ArticleLayout({ article, basePath, backLabel, kicker, siblings }: Props) {` with:

```tsx
export async function ArticleLayout({ article, basePath, backLabel, kicker, siblings }: Props) {
  const { site } = await getSite();
```

- [ ] **Step 4: Sitemap, robots, social image**

Replace `frontend/app/sitemap.ts` with:

```ts
import type { MetadataRoute } from "next";
import { getNotes, getSite, getTravelStories } from "@/lib/api";

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const [{ site }, travelStories, notes] = await Promise.all([getSite(), getTravelStories(), getNotes()]);
  const pages = ["", "/about", "/work", "/travel", "/notes", "/contact"].map((p) => ({
    url: `${site.url}${p}`,
  }));
  return [
    ...pages,
    ...travelStories.map((s) => ({ url: `${site.url}/travel/${s.slug}`, ...(s.date && { lastModified: s.date }) })),
    ...notes.map((n) => ({ url: `${site.url}/notes/${n.slug}`, ...(n.date && { lastModified: n.date }) })),
  ];
}
```

Replace `frontend/app/robots.ts` with:

```ts
import type { MetadataRoute } from "next";
import { getSite } from "@/lib/api";

export default async function robots(): Promise<MetadataRoute.Robots> {
  const { site } = await getSite();
  return { rules: { userAgent: "*", allow: "/" }, sitemap: `${site.url}/sitemap.xml` };
}
```

In `frontend/app/opengraph-image.tsx` add `import { getSite } from "@/lib/api";` after the `next/og` import, change `export default function OgImage() {` to:

```tsx
export default async function OgImage() {
  const { site, copy } = await getSite();
```

replace the text `DEVELOPER · DESIGNER · CREATOR · TRAVELER` with `{copy.hero.eyebrow.toUpperCase()}` and `SARTHAK NEUPANE` (inside the large `fontSize: 150` div) with `{site.name.toUpperCase()}`. Leave the exported `alt` constant as is (it must be a static export).

- [ ] **Step 5: Verify no component imports local data directly**

Use the Grep tool: pattern `@/data`, path `frontend/app` and `frontend/components`.
Expected: no matches.

- [ ] **Step 6: Type-check, lint, build without the API**

Run: `yarn tsc --noEmit`, then `yarn lint`, then (with `NEXT_PUBLIC_API_BASE_URL` unset) `yarn build`.
Expected: all succeed and the build output lists every route. If the build reports that a dynamic route accesses uncached data outside a Suspense boundary, read `node_modules/next/dist/docs/01-app/01-getting-started/` (the caching guide) and fix according to its instructions for routes using `generateStaticParams` — do not downgrade `cacheComponents`.

---

## Task 11: End-to-end verification

**Files:** none created; this task proves the whole integration.

- [ ] **Step 1: Cross-check that backend and frontend defaults are identical**

In `backend/`, write the backend defaults to a file:

```powershell
php artisan tinker --execute 'echo json_encode(App\Support\PageCopy::defaultTree(), JSON_UNESCAPED_UNICODE);' | Out-File -Encoding utf8 ..\frontend\copy-backend.json
```

In `frontend/`, compare them with the TypeScript defaults, then delete the temporary file:

```powershell
node --input-type=module -e "import { readFileSync } from 'node:fs'; import assert from 'node:assert/strict'; import { copyDefaults } from './data/copy.ts'; const backend = JSON.parse(readFileSync('copy-backend.json', 'utf8').replace(/^﻿/, '')); assert.deepEqual(copyDefaults, backend); console.log('defaults match');"
Remove-Item copy-backend.json
```

Expected: `defaults match`. If it fails, `assert` prints the differing path; fix the string in whichever file is wrong so both match exactly.

- [ ] **Step 2: Whole backend suite and formatting**

Run (in `backend/`): `php artisan test --compact` then `vendor/bin/pint --dirty --format agent`
Expected: all tests pass; Pint reports nothing left to fix.

- [ ] **Step 3: Whole frontend checks**

Run (in `frontend/`): `node --test lib/merge.test.mjs`, `yarn tsc --noEmit`, `yarn lint`
Expected: all pass.

- [ ] **Step 4: Configure both apps for a live test**

Set (never commit secrets): in `backend/.env`: `FRONTEND_URL=http://localhost:3000`, `REVALIDATE_SECRET=dev-secret`. In `frontend/.env.local`: `NEXT_PUBLIC_API_BASE_URL=http://localhost:8000/api/v1`, `REVALIDATE_SECRET=dev-secret`. In `backend/`: `php artisan migrate --seed` (idempotent; adds the copy rows) and `php artisan admin:create` if no admin exists. Start the backend (`composer run dev` or `php artisan serve`) and the frontend (`yarn build` then `yarn start`, so caching behaves as in production).

- [ ] **Step 5: Verify the API and the connected site**

Run: `curl.exe -s http://localhost:8000/api/v1/site` → the JSON contains `data.copy.hero.eyebrow`. Open `http://localhost:3000` in the browser; the page renders from the API (View source shows the seeded hero text).

- [ ] **Step 6: Verify instant refresh for each content kind**

In the admin (`http://localhost:8000/admin`), make one change per kind, reload the matching site page (no restart of either server), and confirm it appears within a few seconds:
1. **Page content → Home — hero → Tagline:** change the text → home page eyebrow updates.
2. **Site settings → Contact email:** change → footer and contact section update.
3. **Projects:** edit a project's title → `/work` updates.
4. **Notes:** edit a note's title → `/notes` and `/notes/<slug>` update; set a note to *hidden* → `/notes/<slug>` returns 404.
5. **Media library / Site settings:** upload and set a portrait → the home hero shows the uploaded image (this exercises `remotePatterns` and `ImageSlot`).
6. Reorder two projects by dragging → `/work` order updates.

- [ ] **Step 7: Verify the fallback paths**

Stop the backend and restart the frontend with `yarn start` after a fresh `yarn build` with the API URL still set: the site must still render (from the local data), and `[api] GET /site failed` appears in the frontend log. Then unset `NEXT_PUBLIC_API_BASE_URL`, rebuild, and confirm the site renders from the local data with no network calls.

- [ ] **Step 8: Verify the revalidate route rejects bad calls**

Repeat the four `curl.exe` commands from Task 7 Step 7 against the running production server using the real secret; expect `401`, `401`, `400` and `{"revalidated":["site","projects"]}`.

- [ ] **Step 9: Final report**

Record, in the hand-off message, which of Steps 1–8 passed, anything skipped (e.g. no admin account available), and that the project has no git history so nothing was committed.
