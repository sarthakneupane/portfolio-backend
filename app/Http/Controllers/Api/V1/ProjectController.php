<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\ProjectResource;
use App\Models\Project;
use App\Support\MediaLookup;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProjectController extends Controller
{
    public function __invoke(MediaLookup $lookup): AnonymousResourceCollection
    {
        $projects = Project::query()->where('is_visible', true)->ordered()->get()
            ->values()
            ->each(fn (Project $project, int $i) => $project->setAttribute('position', $i + 1));

        $lookup->preload($projects->pluck('cover_media_id'));

        return ProjectResource::collection($projects);
    }
}
