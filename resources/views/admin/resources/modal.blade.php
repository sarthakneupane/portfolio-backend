{{-- Add/edit dialog for one record. Expects $definition and one entry of $forms as $form. --}}
<dialog id="{{ $form['id'] }}" aria-labelledby="{{ $form['id'] }}-title"
    class="m-auto max-h-[92vh] w-[min(40rem,94vw)] overflow-hidden rounded-xl border border-slate-200 bg-white p-0 text-ad-text shadow-xl backdrop:bg-black/50">
    <form method="POST" action="{{ $form['action'] }}" class="flex max-h-[92vh] flex-col">
        @csrf
        @if ($form['record']->exists)
            @method('PUT')
        @endif
        <input type="hidden" name="_modal" value="{{ $form['key'] }}">

        <header class="flex items-center justify-between gap-4 border-b border-slate-200 px-6 py-4">
            <h2 id="{{ $form['id'] }}-title" class="text-lg font-semibold tracking-tight">{{ $form['heading'] }}</h2>
            <button type="button" data-close-modal class="text-slate-500 hover:text-slate-900" aria-label="Close">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </header>

        <div class="space-y-5 overflow-y-auto px-6 py-5">
            @foreach ($definition::fields() as $field)
                @include('admin.partials.field', [
                    'field' => $field,
                    'value' => $form['values'][$field['name']] ?? null,
                    'previews' => $form['previews'],
                    'useOld' => $form['useOld'],
                    'idPrefix' => $form['id'].'-',
                ])
            @endforeach
        </div>

        <footer class="flex gap-3 border-t border-slate-200 px-6 py-4">
            <button type="submit" class="btn-primary">Save</button>
            <button type="button" data-close-modal class="btn-secondary">Cancel</button>
        </footer>
    </form>
</dialog>
