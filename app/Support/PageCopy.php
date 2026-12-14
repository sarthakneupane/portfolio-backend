<?php

namespace App\Support;

use Illuminate\Validation\Rule;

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

    /** Stored as a media id; keys end in "_media_id" so MediaUsage sees where a file is used. */
    public const MEDIA = 'media';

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
                'image1_media_id' => self::media('Image 1 (top)'),
                'image2_media_id' => self::media('Image 2 (middle)'),
                'image3_media_id' => self::media('Image 3 (bottom)'),
            ]],
            'aboutFull' => ['label' => 'About page — story', 'fields' => [
                'lead' => self::area('Lead sentence', "I'm Sarthak Neupane, an IT student and multidisciplinary creator based in Biratnagar, Nepal."),
                'paragraphs' => self::paragraphs('Paragraphs', [
                    'My path began with video editing and graphic design — roughly two years of creative project work associated with Himalaya Darshan College — and has moved steadily toward full-stack development and building digital products.',
                    'That background shapes how I build: I care about how a product looks and feels as much as how it works.',
                ]),
                'cvLabel' => self::text('CV link text', 'DOWNLOAD CV ↗'),
                'image_media_id' => self::media('Image (falls back to the site portrait)'),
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
            'travelPage' => self::page('Page — Travel', 'FIELD NOTES · TRAVEL JOURNAL', 'Out there, somewhere.', 'Travel Journal', 'Field notes and travel stories — treks, road trips and destinations in Nepal and beyond.', 'New roads, unfamiliar places, mountain trails, long journeys, and the stories worth bringing home.', ['galleryTitle' => self::text('Story gallery heading', 'Gallery')]),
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
     * @return array<string, list<mixed>>
     */
    public static function rules(): array
    {
        $rules = ['copy' => ['nullable', 'array']];

        foreach (self::sections() as $section => $definition) {
            foreach ($definition['fields'] as $field => $spec) {
                $rules["copy.{$section}.{$field}"] = $spec['type'] === self::MEDIA
                    ? ['nullable', 'integer', Rule::exists('media', 'id')->whereNull('deleted_at')]
                    : ['nullable', 'string', 'max:'.$spec['max']];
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
                    $spec['type'] === self::MEDIA => (int) $raw,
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
            foreach ($definition['fields'] as $field => $spec) {
                $value = $settings[self::settingKey($section, $field)] ?? null;

                // Media ids are resolved to image URLs by SiteController, not exposed as copy.
                if ($spec['type'] === self::MEDIA || $value === null || $value === '' || $value === []) {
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
     * @return array{label: string, type: string, max: int, default: string}
     */
    private static function media(string $label): array
    {
        return ['label' => $label, 'type' => self::MEDIA, 'max' => 0, 'default' => ''];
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
     * @param  array<string, array{label: string, type: string, max: int, default: string}>  $extra  Extra fields placed before the search meta fields.
     * @return array{label: string, fields: array<string, array{label: string, type: string, max: int, default: string}>}
     */
    private static function page(string $sectionLabel, string $label, string $title, string $metaTitle, string $metaDescription, ?string $body = null, array $extra = []): array
    {
        $fields = [
            'label' => self::text('Small label', $label),
            'title' => self::text('Title', $title),
        ];

        if ($body !== null) {
            $fields['body'] = self::area('Intro text', $body);
        }

        foreach ($extra as $key => $field) {
            $fields[$key] = $field;
        }

        $fields['metaTitle'] = self::text('Search/browser title', $metaTitle);
        $fields['metaDescription'] = self::area('Search description', $metaDescription);

        return ['label' => $sectionLabel, 'fields' => $fields];
    }
}
