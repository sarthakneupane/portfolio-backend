<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CreativeItem;
use App\Models\NavLink;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\SkillGroup;
use App\Models\SocialLink;
use App\Models\TimelineEntry;
use App\Models\TravelCategory;
use App\Models\TravelPhoto;
use App\Support\ImageRef;
use App\Support\MediaLookup;
use App\Support\PageCopy;
use Illuminate\Http\JsonResponse;

/**
 * Everything the frontend imports from data/site.ts, skills.ts, experience.ts and the
 * non-article parts of projects.ts / travel.ts, in one request.
 */
class SiteController extends Controller
{
    public function __invoke(MediaLookup $lookup): JsonResponse
    {
        $settings = SiteSetting::allValues();
        $name = (string) ($settings['site.name'] ?? '');
        $creative = CreativeItem::query()->ordered()->get();
        $photos = TravelPhoto::query()->with('gallery')->ordered()->get();

        // Images are edited under Page content; image 1 falls back to the legacy "second portrait" setting.
        $homeImageIds = [
            $settings['copy.aboutIntro.image1_media_id'] ?? $settings['site.portrait2_media_id'] ?? null,
            $settings['copy.aboutIntro.image2_media_id'] ?? null,
            $settings['copy.aboutIntro.image3_media_id'] ?? null,
        ];
        $aboutImageId = $settings['copy.aboutFull.image_media_id'] ?? null;

        $lookup->preload([
            $settings['site.cv_media_id'] ?? null,
            $settings['site.portrait_media_id'] ?? null,
            ...$homeImageIds,
            $aboutImageId,
            ...$creative->pluck('media_id'),
            ...$photos->pluck('media_id'),
            ...$photos->flatMap(fn (TravelPhoto $p) => $p->gallery->pluck('media_id')),
        ]);

        $cv = $lookup->get($settings['site.cv_media_id'] ?? null);
        $pad = fn (int $i) => str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);

        return response()->json(['data' => [
            'site' => [
                'name' => $name,
                'shortName' => (string) ($settings['site.short_name'] ?? ''),
                'title' => (string) ($settings['site.title'] ?? ''),
                'description' => (string) ($settings['site.description'] ?? ''),
                'url' => (string) ($settings['site.url'] ?? ''),
                'email' => (string) ($settings['site.email'] ?? ''),
                'location' => (string) ($settings['site.location'] ?? ''),
                'cvPath' => $cv?->url(),
                'portrait' => ImageRef::make($lookup->get($settings['site.portrait_media_id'] ?? null), "Portrait of {$name}"),
                'homeImages' => array_map(fn ($id) => ImageRef::make($lookup->get($id), "Portrait of {$name}"), $homeImageIds),
                'aboutImage' => ImageRef::make($lookup->get($aboutImageId), "Portrait of {$name}"),
                'socials' => SocialLink::query()->ordered()->get()->map(fn (SocialLink $s) => ['label' => $s->label, 'url' => $s->url])->all(),
            ],
            'navLinks' => NavLink::query()->visible()->ordered()->get()->map(fn (NavLink $l) => ['label' => $l->label, 'href' => $l->href])->all(),
            'marqueeItems' => $settings['marquee_items'] ?? [],
            'collabAreas' => $settings['collab_areas'] ?? [],
            'education' => (string) ($settings['education'] ?? ''),
            'copy' => (object) PageCopy::apiShape($settings),
            'timeline' => TimelineEntry::query()->ordered()->get()->map(fn (TimelineEntry $t) => ['title' => $t->title, 'detail' => $t->detail])->all(),
            'skillGroups' => SkillGroup::query()->with('skills')->ordered()->get()
                ->map(fn (SkillGroup $g) => ['title' => $g->title, 'items' => $g->skills->pluck('name')->all()])->all(),
            'services' => Service::query()->ordered()->get()->values()->map(fn (Service $s, int $i) => [
                'index' => $pad($i),
                'title' => $s->title,
                'body' => $s->body,
                'tech' => (string) $s->tech,
                'cta' => (string) $s->cta_label,
                'href' => (string) $s->cta_href,
            ])->all(),
            'creativeItems' => $creative->map(fn (CreativeItem $c) => [
                'id' => $c->key,
                'title' => $c->title,
                'discipline' => $c->discipline,
                'shape' => $c->shape,
                'image' => ImageRef::make($lookup->get($c->media_id), $c->title, 'md'),
            ])->all(),
            'travelFilters' => ['All Stories', ...TravelCategory::query()->ordered()->pluck('name')->all()],
            'travelPhotos' => $photos->map(fn (TravelPhoto $p) => [
                'id' => $p->key,
                'theme' => $p->theme,
                'aspect' => $p->aspect,
                'image' => ImageRef::withSizes($lookup->get($p->media_id), $p->theme),
                'gallery' => $p->galleryImages($lookup, $p->theme),
            ])->all(),
        ]]);
    }
}
