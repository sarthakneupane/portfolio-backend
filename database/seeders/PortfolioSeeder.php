<?php

namespace Database\Seeders;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Models\Article;
use App\Models\CreativeItem;
use App\Models\NavLink;
use App\Models\Project;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\SkillGroup;
use App\Models\SocialLink;
use App\Models\TimelineEntry;
use App\Models\TravelCategory;
use App\Models\TravelPhoto;
use App\Support\ArticleBlocks;
use App\Support\PageCopy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Recreates the content of frontend/data/*.ts (exported to data/frontend.json).
 * Idempotent: existing rows (matched by natural key) are left untouched.
 */
class PortfolioSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(database_path('seeders/data/frontend.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data) {
            $this->settings($data);
            $this->navigation($data);
            $this->portfolio($data);
            $this->travel($data);
            $this->notes($data);
        });
    }

    private function settings(array $data): void
    {
        $site = $data['site'];
        $values = [
            'site.name' => $site['name'],
            'site.short_name' => $site['shortName'],
            'site.title' => $site['title'],
            'site.description' => $site['description'],
            'site.url' => $site['url'],
            'site.email' => $site['email'],
            'site.location' => $site['location'],
            'site.cv_media_id' => null,
            'site.portrait_media_id' => null,
            'site.portrait2_media_id' => null,
            'education' => $data['education'],
            'marquee_items' => $data['marqueeItems'],
            'collab_areas' => $data['collabAreas'],
        ];

        foreach ([...$values, ...PageCopy::defaults()] as $key => $value) {
            SiteSetting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    private function navigation(array $data): void
    {
        foreach ($data['navLinks'] as $i => $link) {
            NavLink::query()->firstOrCreate(['label' => $link['label']], ['href' => $link['href'], 'sort_order' => $i + 1]);
        }

        foreach ($data['site']['socials'] as $i => $social) {
            SocialLink::query()->firstOrCreate(['label' => $social['label']], ['url' => $social['url'], 'sort_order' => $i + 1]);
        }
    }

    private function portfolio(array $data): void
    {
        foreach ($data['projects'] as $i => $p) {
            Project::query()->firstOrCreate(['slug' => $p['slug']], [
                'title' => $p['title'],
                'category' => $p['category'],
                'description' => $p['description'],
                'highlights' => $p['highlights'],
                'tech' => $p['tech'],
                'href' => $p['href'] ?? null,
                'sort_order' => $i + 1,
            ]);
        }

        foreach ($data['creativeItems'] as $i => $c) {
            CreativeItem::query()->firstOrCreate(['key' => $c['id']], [
                'title' => $c['title'], 'discipline' => $c['discipline'], 'shape' => $c['shape'], 'sort_order' => $i + 1,
            ]);
        }

        foreach ($data['skillGroups'] as $i => $g) {
            $group = SkillGroup::query()->firstOrCreate(['title' => $g['title']], ['sort_order' => $i + 1]);
            foreach ($g['items'] as $j => $name) {
                $group->skills()->firstOrCreate(['name' => $name], ['sort_order' => $j + 1]);
            }
        }

        foreach ($data['services'] as $i => $s) {
            Service::query()->firstOrCreate(['title' => $s['title']], [
                'body' => $s['body'], 'tech' => $s['tech'], 'cta_label' => $s['cta'], 'cta_href' => $s['href'], 'sort_order' => $i + 1,
            ]);
        }

        foreach ($data['timeline'] as $i => $t) {
            TimelineEntry::query()->firstOrCreate(['title' => $t['title']], ['detail' => $t['detail'], 'sort_order' => $i + 1]);
        }
    }

    private function travel(array $data): void
    {
        foreach (array_values(array_diff($data['travelFilters'], ['All Stories'])) as $i => $name) {
            TravelCategory::query()->firstOrCreate(['name' => $name], ['slug' => Str::slug($name), 'sort_order' => $i + 1]);
        }

        foreach ($data['travelPhotos'] as $i => $photo) {
            TravelPhoto::query()->firstOrCreate(['key' => $photo['id']], [
                'theme' => $photo['theme'], 'aspect' => $photo['aspect'], 'sort_order' => $i + 1,
            ]);
        }

        foreach ($data['travelStories'] as $i => $story) {
            $article = $this->article(ArticleType::Travel, $story, $i, ['destination' => $story['destination'], 'featured' => $story['featured'] ?? false]);

            if ($article->wasRecentlyCreated) {
                $article->travelCategories()->sync(TravelCategory::query()->whereIn('name', $story['categories'])->pluck('id'));
            }
        }
    }

    private function notes(array $data): void
    {
        foreach ($data['notes'] as $i => $note) {
            $this->article(ArticleType::Note, $note, $i, ['topic' => $note['topic']]);
        }
    }

    /**
     * @param  array<string, mixed>  $source
     * @param  array<string, mixed>  $extra
     */
    private function article(ArticleType $type, array $source, int $index, array $extra): Article
    {
        return Article::query()->firstOrCreate(['type' => $type->value, 'slug' => $source['slug']], [
            'title' => $source['title'],
            'subtitle' => $source['subtitle'] ?? null,
            'excerpt' => $source['excerpt'],
            'category' => $source['category'],
            'status' => ($source['draft'] ?? true) ? ArticleStatus::Draft : ArticleStatus::Published,
            'published_at' => $source['date'] ?? null,
            // normalize() turns frontend image blocks ({image: ImageRef, caption}) into {media_id: null, caption}.
            'blocks' => ArticleBlocks::normalize($source['blocks']),
            'sort_order' => $index + 1,
            ...$extra,
        ]);
    }
}
