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
use Illuminate\Database\Eloquent\Model;

/**
 * Which frontend cache tags each model feeds: "site" = GET /site, "projects" = GET /projects,
 * "articles" = GET /travel and /notes (including their detail endpoints).
 */
final class FrontendTags
{
    /** @var array<class-string<Model>, list<string>> */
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
     * @param  class-string<Model>  $model
     * @return list<string>
     */
    public static function forModel(string $model): array
    {
        return self::MODELS[$model] ?? [];
    }
}
