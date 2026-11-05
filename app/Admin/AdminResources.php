<?php

namespace App\Admin;

use App\Admin\Resources\CreativeItems;
use App\Admin\Resources\NavLinks;
use App\Admin\Resources\Projects;
use App\Admin\Resources\Services;
use App\Admin\Resources\SkillGroups;
use App\Admin\Resources\SocialLinks;
use App\Admin\Resources\TimelineEntries;
use App\Admin\Resources\TravelCategories;
use App\Admin\Resources\TravelPhotos;

final class AdminResources
{
    /** @var list<class-string<AdminResource>> */
    public const ALL = [
        Projects::class, Services::class, TimelineEntries::class, SkillGroups::class, CreativeItems::class,
        TravelPhotos::class, NavLinks::class, SocialLinks::class, TravelCategories::class,
    ];

    /** @return list<string> */
    public static function keys(): array
    {
        return array_map(fn (string $class) => $class::key(), self::ALL);
    }

    /** @return class-string<AdminResource> */
    public static function find(string $key): string
    {
        foreach (self::ALL as $class) {
            if ($class::key() === $key) {
                return $class;
            }
        }

        abort(404);
    }
}
