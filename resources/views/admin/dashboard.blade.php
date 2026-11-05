<x-admin.layout title="Dashboard">
    <h1 class="mb-6 text-2xl font-semibold tracking-tight">Dashboard</h1>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($counts as $label => $count)
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">{{ $label }}</p>
                <p class="mt-2 text-3xl font-semibold">{{ $count }}</p>
            </div>
        @endforeach
    </div>

    <section class="mt-8 rounded-xl border border-slate-200 bg-white shadow-sm">
        <h2 class="border-b border-slate-100 px-5 py-3 text-sm font-semibold">Drafts to finish</h2>
        @forelse ($drafts as $draft)
            <a href="/admin/{{ $draft->type->segment() }}/{{ $draft->id }}/edit" class="flex items-center justify-between border-b border-slate-100 px-5 py-3 text-sm last:border-0 hover:bg-slate-50">
                <span class="font-medium">{{ $draft->title }}</span>
                <span class="text-xs text-slate-500">{{ $draft->type->label() }} · {{ $draft->updated_at->diffForHumans() }}</span>
            </a>
        @empty
            <p class="px-5 py-6 text-sm text-slate-500">No drafts. Everything is published.</p>
        @endforelse
    </section>
</x-admin.layout>
