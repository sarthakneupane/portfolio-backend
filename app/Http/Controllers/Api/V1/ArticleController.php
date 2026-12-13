<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\ArticleResource;
use App\Models\Article;
use App\Support\ArticleBlocks;
use App\Support\MediaLookup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ArticleController extends Controller
{
    public function index(Request $request, MediaLookup $lookup): AnonymousResourceCollection
    {
        $articles = $this->visible($request)->ordered()->get();
        $this->preload($articles, $lookup);

        return ArticleResource::collection($articles);
    }

    public function show(Request $request, MediaLookup $lookup): ArticleResource
    {
        $article = $this->visible($request)->where('slug', $request->route('slug'))->firstOrFail();
        $this->preload(new Collection([$article]), $lookup);

        return new ArticleResource($article);
    }

    /**
     * @return Builder<Article>
     */
    private function visible(Request $request): Builder
    {
        return Article::query()
            ->where('type', $request->route('type'))
            ->where('status', '!=', ArticleStatus::Hidden->value)
            ->with(['travelCategories', 'gallery']);
    }

    /**
     * @param  Collection<int, Article>  $articles
     */
    private function preload(Collection $articles, MediaLookup $lookup): void
    {
        $lookup->preload($articles->pluck('cover_media_id')
            ->merge($articles->flatMap(fn (Article $article) => ArticleBlocks::mediaIds($article->blocks)))
            ->merge($articles->flatMap(fn (Article $article) => $article->gallery->pluck('media_id'))));
    }
}
