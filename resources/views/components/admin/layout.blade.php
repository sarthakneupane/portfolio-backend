@props(['title' => 'Admin'])
@php
    $nav = [
        'Overview' => [['Dashboard', '/admin', 'admin']],
        'Content' => [
            ['Projects', '/admin/projects', 'admin/projects*'],
            ['Travel stories', '/admin/travel', 'admin/travel*'],
            ['Notes', '/admin/notes', 'admin/notes*'],
            ['Creative work', '/admin/creative-items', 'admin/creative-items*'],
            ['Travel photos', '/admin/travel-photos', 'admin/travel-photos*'],
            ['Travel categories', '/admin/travel-categories', 'admin/travel-categories*'],
        ],
        'About' => [
            ['Skills', '/admin/skill-groups', 'admin/skill-groups*'],
            ['Services', '/admin/services', 'admin/services*'],
            ['Timeline', '/admin/timeline', 'admin/timeline*'],
        ],
        'Site' => [
            ['Media library', '/admin/media', 'admin/media*'],
            ['Navigation', '/admin/nav-links', 'admin/nav-links*'],
            ['Social links', '/admin/social-links', 'admin/social-links*'],
            ['Page content', '/admin/page-content', 'admin/page-content*'],
            ['Site settings', '/admin/settings', 'admin/settings*'],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · Portfolio admin</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/islands.jsx'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-40 hidden w-64 overflow-y-auto bg-slate-900 text-slate-300 lg:block">
        <div class="flex h-16 items-center gap-3 border-b border-white/10 px-5">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white text-sm font-bold text-slate-900">SN</span>
            <span class="text-sm font-semibold text-white">Portfolio admin</span>
        </div>
        <nav class="space-y-6 px-3 py-5">
            @foreach ($nav as $group => $items)
                <div>
                    <p class="mb-2 px-3 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">{{ $group }}</p>
                    @foreach ($items as [$label, $href, $pattern])
                        <a href="{{ $href }}" @class([
                            'block rounded-lg px-3 py-2 text-sm',
                            'bg-white/10 font-medium text-white' => request()->is($pattern),
                            'hover:bg-white/5 hover:text-white' => ! request()->is($pattern),
                        ])>{{ $label }}</a>
                    @endforeach
                </div>
            @endforeach
        </nav>
    </aside>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6">
            <button type="button" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Open menu"
                onclick="document.getElementById('admin-sidebar').classList.toggle('hidden')">☰</button>
            <span class="text-sm text-slate-500">{{ $title }}</span>
            <form method="POST" action="{{ route('admin.logout') }}" class="ml-auto">
                @csrf
                <button type="submit" class="text-sm text-slate-600 hover:text-slate-900">Sign out ({{ auth()->user()->name }})</button>
            </form>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
            @if (session('status'))
                <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">Please fix the highlighted fields.</div>
            @endif
            {{ $slot }}
        </main>
    </div>
</body>
</html>
