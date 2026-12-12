<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\CreativeItem;
use App\Models\NavLink;
use App\Models\Project;
use App\Models\Service;
use App\Models\SkillGroup;
use App\Models\SocialLink;
use App\Models\TimelineEntry;
use App\Models\TravelCategory;
use App\Models\TravelPhoto;
use App\Services\FrontendRevalidator;
use App\Support\FrontendTags;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReorderController extends Controller
{
    /** Table name (sent by the SortableList island) → model. */
    public const MODELS = [
        'projects' => Project::class,
        'services' => Service::class,
        'timeline_entries' => TimelineEntry::class,
        'skill_groups' => SkillGroup::class,
        'creative_items' => CreativeItem::class,
        'travel_photos' => TravelPhoto::class,
        'nav_links' => NavLink::class,
        'social_links' => SocialLink::class,
        'travel_categories' => TravelCategory::class,
        'articles' => Article::class,
    ];

    public function __invoke(Request $request, FrontendRevalidator $revalidator): JsonResponse
    {
        $data = $request->validate([
            'resource' => ['required', 'string', Rule::in(array_keys(self::MODELS))],
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer', 'distinct'],
        ]);

        $model = self::MODELS[$data['resource']];

        DB::transaction(function () use ($model, $data) {
            foreach ($data['ids'] as $index => $id) {
                $model::query()->whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });

        $revalidator->queue(...FrontendTags::forModel($model));

        return response()->json(['message' => 'Order saved.']);
    }
}
