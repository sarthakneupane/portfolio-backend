@php
    $f = fn (string $name, string $label, string $type = 'text', array $extra = []) => ['name' => $name, 'label' => $label, 'type' => $type, ...$extra];
    $groups = [
        'Identity' => [
            $f('site_name', 'Name'),
            $f('site_short_name', 'Short name', 'text', ['hint' => 'Logo text, e.g. SN.']),
            $f('site_title', 'Site title', 'text', ['hint' => 'Browser tab and search results.']),
            $f('site_description', 'Description', 'textarea'),
            $f('site_url', 'Production URL', 'url'),
            $f('site_email', 'Contact email'),
            $f('site_location', 'Location'),
            $f('education', 'Education line'),
        ],
        'Home page' => [
            $f('marquee_items', 'Marquee words', 'tags'),
            $f('collab_areas', 'Collaboration areas', 'tags'),
        ],
        'Files' => [
            $f('portrait_media_id', 'Portrait (cut-out PNG)', 'media'),            $f('cv_media_id', 'CV (PDF)', 'media', ['accept' => 'any']),
        ],
    ];
@endphp
<x-admin.layout title="Site settings">
    <h1 class="mb-6 text-2xl font-semibold tracking-tight">Site settings</h1>

    {{-- Full-page layout like Notes and Travel stories: text settings on the left, files on the right. --}}
    <form method="POST" action="{{ route('admin.settings.update') }}" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        @csrf
        @method('PUT')

        <div class="min-w-0 space-y-6">
            @foreach (collect($groups)->except('Files') as $group => $fields)
                <section class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-sm font-semibold">{{ $group }}</h2>
                    @foreach ($fields as $field)
                        @include('admin.partials.field', ['field' => $field, 'value' => $values[$field['name']] ?? null, 'previews' => $previews])
                    @endforeach
                </section>
            @endforeach
        </div>

        <aside class="space-y-6">
            <section class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-sm font-semibold">Files</h2>
                @foreach ($groups['Files'] as $field)
                    @include('admin.partials.field', ['field' => $field, 'value' => $values[$field['name']] ?? null, 'previews' => $previews])
                @endforeach
            </section>

            <button type="submit" class="btn-primary w-full justify-center">Save settings</button>
        </aside>
    </form>
</x-admin.layout>
