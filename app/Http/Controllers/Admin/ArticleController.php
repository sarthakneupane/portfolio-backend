<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleStatus;
use App\Enums\ArticleType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ArticleRequest;
use App\Http\Resources\Admin\MediaResource;
use App\Models\Article;
use App\Models\Media;
use App\Models\TravelCategory;
use App\Support\ArticleBlocks;
use App\Support\GalleryField;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $type = $this->type($request);

        $items = Article::query()->where('type', $type->value)->ordered()->get()->map(fn (Article $a) => [
            'id' => $a->id,
            'label' => $a->title,
            'sublabel' => ucfirst($a->status->value).' · '.$a->category,
            'status' => $a->status->value,
            'editUrl' => route("admin.{$type->segment()}.edit", $a),
            'deleteUrl' => route("admin.{$type->segment()}.destroy", $a),
        ])->all();

        return view('admin.articles.index', ['type' => $type, 'items' => $items]);
    }

    public function create(Request $request): View
    {
        return $this->form($this->type($request), new Article(['status' => ArticleStatus::Draft, 'blocks' => []]));
    }

    public function store(ArticleRequest $request): RedirectResponse
    {
        $type = $request->articleType();
        $this->save($request, new Article(['type' => $type]));

        return redirect()->route("admin.{$type->segment()}.index")->with('status', 'Saved.');
    }

    public function edit(Request $request, Article $article): View
    {
        $type = $this->type($request);
        abort_unless($article->type === $type, 404);

        return $this->form($type, $article);
    }

    public function update(ArticleRequest $request, Article $article): RedirectResponse
    {
        $type = $request->articleType();
        abort_unless($article->type === $type, 404);
        $this->save($request, $article);

        return redirect()->route("admin.{$type->segment()}.index")->with('status', 'Saved.');
    }

    public function destroy(Request $request, Article $article): RedirectResponse|Response
    {
        $type = $this->type($request);
        abort_unless($article->type === $type, 404);
        $article->delete();

        return $request->expectsJson()
            ? response()->noContent()
            : redirect()->route("admin.{$type->segment()}.index")->with('status', 'Deleted.');
    }

    private function save(ArticleRequest $request, Article $article): void
    {
        $type = $request->articleType();

        DB::transaction(function () use ($request, $article, $type) {
            $article->fill($request->safe()->except(['slug', 'blocks', 'travel_category_ids', 'gallery_media_ids']));
            $article->type = $type;
            $article->slug = Slug::unique(Article::query()->where('type', $type->value), $request->input('slug') ?: $request->input('title'), $article->id);
            $article->blocks = $request->blocks();

            if ($article->status === ArticleStatus::Published && $article->published_at === null) {
                $article->published_at = $article->getOriginal('published_at') ?? now();
            }

            $article->save();

            if ($type === ArticleType::Travel) {
                $article->travelCategories()->sync($request->input('travel_category_ids', []));

                if ($request->has('gallery_media_ids')) {
                    $article->syncGallery(GalleryField::parse($request->input('gallery_media_ids')));
                }
            }
        });
    }

    private function form(ArticleType $type, Article $article): View
    {
        $oldBlocks = old('blocks');
        $decodedBlocks = $oldBlocks !== null ? json_decode((string) $oldBlocks, true) : null;
        $blocks = $oldBlocks !== null ? (is_array($decodedBlocks) ? $decodedBlocks : []) : ($article->blocks ?? []);
        $mediaIds = [...ArticleBlocks::mediaIds($blocks), (int) old('cover_media_id', $article->cover_media_id)];
        $media = Media::query()->whereIn('id', array_filter($mediaIds))->get()->keyBy('id');
        $errors = collect(session('errors')?->getBag('default')->getMessages() ?? [])
            ->filter(fn ($messages, string $key) => str_starts_with($key, 'blocks.'))->all();
        $cover = $media->get((int) old('cover_media_id', $article->cover_media_id));

        return view('admin.articles.form', [
            'type' => $type,
            'article' => $article,
            'categories' => $type === ArticleType::Travel ? TravelCategory::query()->ordered()->get() : collect(),
            'selectedCategories' => array_map('intval', old('travel_category_ids', $article->exists ? $article->travelCategories->pluck('id')->all() : [])),
            'galleryPreviews' => $type === ArticleType::Travel ? GalleryField::previews(GalleryField::parse(old('gallery_media_ids', $article->galleryMediaIds()))) : [],
            'coverPreview' => $cover ? (new MediaResource($cover))->resolve() : null,
            'editorProps' => [
                'name' => 'blocks',
                'value' => $blocks,
                'previews' => $media->map(fn (Media $m) => (new MediaResource($m))->resolve())->all(),
                'errors' => $errors,
            ],
        ]);
    }

    private function type(Request $request): ArticleType
    {
        return ArticleType::from((string) $request->route('type'));
    }
}
