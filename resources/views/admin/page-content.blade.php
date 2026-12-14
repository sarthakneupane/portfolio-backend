@php
    $meta = [
        'hero' => ['home', 'Primary above-the-fold introduction on the home page.'],
        'nav' => ['dock_to_bottom', 'Top-level header call to action shown across all public pages.'],
        'aboutIntro' => ['short_text', 'Short bio teaser displayed on the home page.'],
        'aboutFull' => ['auto_stories', 'Long-form narrative on the dedicated About page.'],
        'services' => ['design_services', 'Heading for the services section.'],
        'projects' => ['folder_open', 'Heading for the projects section.'],
        'creative' => ['palette', 'Heading for the creative work section.'],
        'skills' => ['bolt', 'Heading for the skills section.'],
        'experience' => ['timeline', 'Heading for the experience timeline.'],
        'travelTeaser' => ['explore', 'Travel introduction and featured story on the home page.'],
        'travelGallery' => ['photo_library', 'Heading for the travel photo gallery.'],
        'notes' => ['sticky_note_2', 'Heading and footnote for the notes section.'],
        'philosophy' => ['lightbulb', 'Philosophy statement and side quote.'],
        'contact' => ['campaign', 'Closing call to action above the site footer.'],
        'footer' => ['bottom_navigation', 'Tagline and copyright shown in the site footer.'],
        'aboutPage' => ['person', 'Page header and search metadata for the About page.'],
        'workPage' => ['work', 'Page header and search metadata for the Work page.'],
        'travelPage' => ['luggage', 'Page header and search metadata for the Travel page.'],
        'notesPage' => ['edit_note', 'Page header and search metadata for the Notes page.'],
        'contactPage' => ['mail', 'Search metadata for the Contact page.'],
    ];
    $firstSection = array_key_first($sections);
    $activeSection = $firstSection;
    foreach ($sections as $key => $definition) {
        if ($errors->has("copy.{$key}.*")) { $activeSection = $key; break; }
    }
    $inputClass = 'w-full rounded-[8px] border border-ad-line bg-ad-field px-3 py-2 text-sm text-ad-text focus:border-ad-brand focus:ring-1 focus:ring-ad-brand focus:outline-none';
@endphp
<x-admin.layout title="Page content">
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex flex-col gap-1">
                <h1 class="font-headline text-[28px] leading-9 font-semibold tracking-[-0.25px] text-ad-text">Page content</h1>
                <p class="max-w-2xl text-sm text-pretty text-ad-muted">
                    Text shown across the public site. Leave a field empty to use the built-in default, shown as the placeholder.
                    Separate paragraphs with a blank line.
                </p>
            </div>
            <button type="submit" form="page-content-form" class="btn-primary">Save changes</button>
        </div>

        <form id="page-content-form" method="POST" action="{{ route('admin.page-content.update') }}" class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            @csrf
            @method('PUT')

            <aside aria-label="Page sections" class="flex flex-col gap-1 rounded-md border border-ad-line bg-ad-card p-2 lg:col-span-4">
                <span class="px-3 py-2 text-[11px] leading-[14px] font-semibold tracking-wider text-ad-muted uppercase">Page sections</span>
                @foreach ($sections as $section => $definition)
                    @php $isActive = $section === $activeSection; @endphp
                    <button type="button" data-section="{{ $section }}" aria-controls="panel-{{ $section }}" aria-selected="{{ $isActive ? 'true' : 'false' }}"
                        class="section-tab flex w-full items-center justify-between gap-2 rounded-sm px-3 py-2.5 text-left transition-colors duration-[120ms] {{ $isActive ? 'bg-ad-active text-ad-active-text' : 'text-ad-muted hover:bg-ad-hover hover:text-ad-text' }}">
                        <span class="flex items-center gap-2.5">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">{{ $meta[$section][0] ?? 'short_text' }}</span>
                            <span class="text-sm font-medium">{{ $definition['label'] }}</span>
                        </span>
                        <span class="text-xs font-medium tabular-nums">{{ count($definition['fields']) }}</span>
                    </button>
                @endforeach
            </aside>

            <section aria-label="Section fields" class="flex flex-col gap-6 rounded-md border border-ad-line bg-ad-card p-6 lg:col-span-8">
                @foreach ($sections as $section => $definition)
                    <div id="panel-{{ $section }}" class="section-panel flex flex-col gap-5" @if ($section !== $activeSection) hidden @endif>
                        <div class="flex items-center justify-between gap-4 border-b border-ad-line pb-4">
                            <div>
                                <h2 class="font-headline text-lg leading-6 font-semibold text-ad-text">{{ $definition['label'] }}</h2>
                                <p class="text-xs text-ad-muted">{{ $meta[$section][1] ?? 'Text shown in this part of the public site.' }}</p>
                            </div>
                            <span class="font-mono text-xs text-ad-muted">copy.{{ $section }}</span>
                        </div>

                        @foreach ($definition['fields'] as $field => $spec)
                            @php
                                $inputName = "copy[{$section}][{$field}]";
                                $errorKey = "copy.{$section}.{$field}";
                                $inputId = "field-{$section}-{$field}";
                                $current = old($errorKey, $values[$section][$field] ?? '');
                                $placeholder = \App\Support\PageCopy::defaultText($spec);
                            @endphp
                            <div class="flex w-full flex-col gap-1.5">
                                <label @if ($spec['type'] !== 'media') for="{{ $inputId }}" @endif class="text-xs font-medium text-ad-text">{{ $spec['label'] }}</label>
                                @if ($spec['type'] === 'media')
                                    <x-admin.media-picker
                                        :name="$inputName"
                                        :value="$current ? (int) $current : null"
                                        :preview="$previews[(int) $current] ?? null" />
                                @elseif ($spec['type'] === 'text')
                                    <input id="{{ $inputId }}" type="text" name="{{ $inputName }}" value="{{ $current }}" placeholder="{{ $placeholder }}" maxlength="{{ $spec['max'] }}" class="{{ $inputClass }}">
                                @else
                                    <textarea id="{{ $inputId }}" name="{{ $inputName }}" rows="{{ $spec['type'] === 'paragraphs' ? 6 : 3 }}" placeholder="{{ $placeholder }}" class="{{ $inputClass }}">{{ $current }}</textarea>
                                @endif
                                @error($errorKey)
                                    <p class="text-xs text-ad-error">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </section>
        </form>
    </div>

    <script>
        (function () {
            var tabs = document.querySelectorAll('.section-tab');
            var panels = document.querySelectorAll('.section-panel');
            var on = ['bg-ad-active', 'text-ad-active-text'];
            var off = ['text-ad-muted', 'hover:bg-ad-hover', 'hover:text-ad-text'];
            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    tabs.forEach(function (t) {
                        t.classList.remove.apply(t.classList, on);
                        t.classList.add.apply(t.classList, off);
                        t.setAttribute('aria-selected', 'false');
                    });
                    tab.classList.remove.apply(tab.classList, off);
                    tab.classList.add.apply(tab.classList, on);
                    tab.setAttribute('aria-selected', 'true');
                    panels.forEach(function (p) {
                        p.toggleAttribute('hidden', p.id !== 'panel-' + tab.dataset.section);
                    });
                });
            });
        })();
    </script>
</x-admin.layout>
