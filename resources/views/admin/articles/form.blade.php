@php
    use App\Enums\ArticleType;

    $isTravel = $type === ArticleType::Travel;
    $heading = $article->exists ? 'Edit '.($isTravel ? 'story' : 'note') : 'New '.($isTravel ? 'story' : 'note');
    $action = $article->exists ? route("admin.{$type->segment()}.update", $article) : route("admin.{$type->segment()}.store");
    $field = fn (string $name, string $label, string $fieldType = 'text', array $extra = []) => ['name' => $name, 'label' => $label, 'type' => $fieldType, ...$extra];
@endphp
<x-admin.layout :title="$heading">
    <a href="{{ route("admin.{$type->segment()}.index") }}" class="text-sm text-slate-500 hover:text-slate-800">← {{ $type->label() }}</a>
    <div class="mt-2 mb-6 flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-semibold tracking-tight">{{ $heading }}</h1>
        @if ($article->exists)
            <a href="{{ config('portfolio.frontend_url') }}/{{ $type->segment() }}/{{ $article->slug }}" target="_blank" rel="noreferrer" class="btn-secondary">Preview on site ↗</a>
        @endif
    </div>

    <form method="POST" action="{{ $action }}" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        @csrf
        @if ($article->exists)
            @method('PUT')
        @endif

        <div class="min-w-0 space-y-6">
            <section class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                @include('admin.partials.field', ['field' => $field('title', 'Title'), 'value' => $article->title, 'previews' => []])
                @include('admin.partials.field', ['field' => $field('subtitle', 'Subtitle'), 'value' => $article->subtitle, 'previews' => []])
                @include('admin.partials.field', ['field' => $field('excerpt', 'Excerpt', 'textarea'), 'value' => $article->excerpt, 'previews' => []])
                <div class="grid gap-5 sm:grid-cols-2">
                    @include('admin.partials.field', ['field' => $field('category', 'Category', 'text', ['hint' => 'Label shown on cards, e.g. Trekking.']), 'value' => $article->category, 'previews' => []])
                    @if ($isTravel)
                        @include('admin.partials.field', ['field' => $field('destination', 'Destination'), 'value' => $article->destination, 'previews' => []])
                    @else
                        @include('admin.partials.field', ['field' => $field('topic', 'Topic', 'text', ['hint' => 'Short label in the notes list.']), 'value' => $article->topic, 'previews' => []])
                    @endif
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="mb-1 text-sm font-semibold">Content</h2>
                <p class="mb-4 text-xs text-slate-500">Headings, paragraphs, images, quotes, route outlines and tips. Drag cards to reorder.</p>
                @error('blocks')
                    <p class="mb-3 text-xs text-red-600">{{ $message }}</p>
                @enderror
                <x-admin.block-editor name="blocks" :blocks="$editorProps['value']" :previews="$editorProps['previews']" :errors="$editorProps['errors']" />
            </section>
        </div>

        <aside class="space-y-6">
            <section class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                @include('admin.partials.field', ['field' => $field('status', 'Status', 'select', ['options' => ['draft' => 'Draft (not shown on the site)', 'published' => 'Published', 'hidden' => 'Hidden (not shown on the site)']]), 'value' => $article->status?->value, 'previews' => []])
                <div class="space-y-1.5">
                    <label for="field-published_at" class="block text-sm font-medium text-slate-700">Publication date</label>
                    <input id="field-published_at" type="datetime-local" name="published_at" class="input" value="{{ old('published_at', $article->published_at?->format('Y-m-d\TH:i')) }}">
                    <p class="text-xs text-slate-500">Set automatically when first published.</p>
                </div>
                @include('admin.partials.field', ['field' => $field('slug', 'Slug', 'text', ['hint' => 'Leave empty to generate from the title.']), 'value' => $article->slug, 'previews' => []])
                @include('admin.partials.field', ['field' => $field('reading_time', 'Reading time override', 'text', ['hint' => 'Leave empty to calculate, e.g. “6 min read”.']), 'value' => $article->reading_time, 'previews' => []])
                @if ($isTravel)
                    @include('admin.partials.field', ['field' => $field('featured', 'Featured on the home page', 'checkbox'), 'value' => $article->featured, 'previews' => []])
                @endif
            </section>

            <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                @include('admin.partials.field', ['field' => $field('cover_media_id', 'Cover image', 'media'), 'value' => $article->cover_media_id, 'previews' => ['cover_media_id' => $coverPreview]])
            </section>

            @if ($isTravel)
                <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    @include('admin.partials.field', ['field' => $field('gallery_media_ids', 'Gallery images', 'gallery', ['hint' => 'Shown as a gallery below the story. Drag to reorder.']), 'value' => null, 'previews' => ['gallery_media_ids' => $galleryPreviews]])
                </section>
            @endif

            @if ($isTravel)
                <section class="space-y-2 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-sm font-semibold">Travel categories</h2>
                    @forelse ($categories as $category)
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="travel_category_ids[]" value="{{ $category->id }}" class="h-4 w-4 rounded border-slate-300"
                                @checked(in_array($category->id, $selectedCategories, true))>
                            {{ $category->name }}
                        </label>
                    @empty
                        <p class="text-xs text-slate-500">Add categories under Travel categories.</p>
                    @endforelse
                </section>
            @endif

            <button type="submit" class="btn-primary w-full justify-center">Save</button>
        </aside>
    </form>
</x-admin.layout>
