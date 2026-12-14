<x-admin.layout :title="$definition::title()">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ $definition::title() }}</h1>
            <p class="mt-1 text-sm text-slate-500">Drag rows to change the order on the site. It saves automatically.</p>
        </div>
        @if ($definition::usesModal())
            <button type="button" data-open-modal="resource-modal-create" class="btn-primary">Add {{ strtolower($definition::singular()) }}</button>
        @else
            <a href="{{ route('admin.resources.create', $definition::key()) }}" class="btn-primary">Add {{ strtolower($definition::singular()) }}</a>
        @endif
    </div>

    <x-admin.sortable-list :resource="$definition::table()" :items="$items" />

    @foreach ($forms as $form)
        @include('admin.resources.modal', ['definition' => $definition, 'form' => $form])
    @endforeach

    @if ($definition::usesModal())
        <script>
            (function () {
                function dialogFor(id) { return document.getElementById(id); }

                document.addEventListener('click', function (event) {
                    var opener = event.target.closest('[data-open-modal]');
                    if (opener) {
                        var dialog = dialogFor(opener.getAttribute('data-open-modal'));
                        if (dialog) { dialog.showModal(); }
                        return;
                    }

                    var closer = event.target.closest('[data-close-modal]');
                    if (closer) { closer.closest('dialog').close(); return; }

                    // A click on the dimmed backdrop lands on the <dialog> element itself.
                    if (event.target instanceof HTMLDialogElement && event.target.id.indexOf('resource-modal-') === 0) {
                        event.target.close();
                    }
                });

                @if ($openModal)
                    var initial = dialogFor(@json('resource-modal-'.$openModal));
                    if (initial) { initial.showModal(); }
                @endif
            })();
        </script>
    @endif
</x-admin.layout>
