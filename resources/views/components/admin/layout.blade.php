@props(['title' => 'Admin'])
@php
    $nav = [
        'Overview' => [
            ['Dashboard', '/admin', 'admin', 'dashboard'],
            ['Messages', '/admin/messages', 'admin/messages*', 'mail'],
        ],
        'Content' => [
            ['Projects', '/admin/projects', 'admin/projects*', 'folder_open'],
            ['Travel stories', '/admin/travel', ['admin/travel', 'admin/travel/*'], 'article'],
            ['Notes', '/admin/notes', 'admin/notes*', 'sticky_note_2'],
            ['Creative work', '/admin/creative-items', 'admin/creative-items*', 'palette'],
            ['Travel photos', '/admin/travel-photos', 'admin/travel-photos*', 'photo_library'],
            ['Travel categories', '/admin/travel-categories', 'admin/travel-categories*', 'category'],
        ],
        'About' => [
            ['Skills', '/admin/skill-groups', 'admin/skill-groups*', 'bolt'],
            ['Services', '/admin/services', 'admin/services*', 'design_services'],
            ['Timeline', '/admin/timeline', 'admin/timeline*', 'timeline'],
        ],
        'Site' => [
            ['Media library', '/admin/media', 'admin/media*', 'perm_media'],
            ['Navigation', '/admin/nav-links', 'admin/nav-links*', 'menu'],
            ['Social links', '/admin/social-links', 'admin/social-links*', 'share'],
            ['Page content', '/admin/page-content', 'admin/page-content*', 'web'],
            ['Site settings', '/admin/settings', 'admin/settings*', 'settings'],
        ],
    ];
    $unreadMessages = \App\Models\ContactMessage::unread()->count();
    $user = auth()->user();
    $initials = collect(preg_split('/\s+/', trim((string) $user->name)))->filter()->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'AD';
@endphp
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · Portfolio admin</title>
    <x-admin.head-assets />
    @vite(['resources/css/app.css'])
    <script src="{{ asset('js/media-picker.js') }}" defer></script>
    <script src="{{ asset('js/admin-forms.js') }}" defer></script>
</head>
<body class="min-h-screen bg-ad-bg font-sans text-ad-text antialiased">
    <aside id="admin-sidebar" class="fixed inset-y-0 left-0 z-40 hidden w-60 flex-col border-r border-ad-line bg-ad-sidebar lg:flex">
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-ad-line px-5">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-sm bg-ad-logo font-headline text-sm font-semibold text-ad-on-logo">SN</span>
            <span class="font-headline text-base font-semibold text-ad-text">Portfolio admin</span>
        </div>
        <nav aria-label="Primary navigation" class="flex flex-1 flex-col gap-6 overflow-y-auto px-3 py-5">
            @foreach ($nav as $group => $items)
                <div class="flex flex-col gap-1">
                    <span class="px-3 pb-1 text-[11px] leading-[14px] font-semibold tracking-wider text-ad-muted uppercase">{{ $group }}</span>
                    @foreach ($items as [$label, $href, $pattern, $icon])
                        @php $active = request()->is(...(array) $pattern); @endphp
                        <a href="{{ $href }}" @if ($active) aria-current="page" @endif @class([
                            'flex items-center gap-2.5 rounded-sm px-3 py-2 transition-colors duration-[120ms]',
                            'bg-ad-active text-ad-active-text' => $active,
                            'text-ad-muted hover:bg-ad-hover hover:text-ad-text' => ! $active,
                        ])>
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ $icon }}</span>
                            <span class="text-sm font-medium">{{ $label }}</span>
                            @if ($label === 'Messages' && $unreadMessages > 0)
                                <span class="ml-auto rounded-full bg-ad-primary px-1.5 text-[11px] leading-4 font-semibold text-ad-on-primary">{{ $unreadMessages }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
    </aside>

    <div class="flex min-h-screen min-w-0 flex-col lg:pl-60">
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-ad-line bg-ad-card px-4 sm:px-7">
            <div class="flex items-center gap-2">
                <button type="button" class="rounded-sm p-1.5 text-ad-muted hover:bg-ad-hover lg:hidden" aria-label="Open menu"
                    onclick="var s=document.getElementById('admin-sidebar');s.classList.toggle('hidden');s.classList.toggle('flex')">
                    <span class="material-symbols-outlined text-[22px]" aria-hidden="true">menu</span>
                </button>
                <nav aria-label="Breadcrumb">
                    <span class="text-sm font-medium text-ad-text">{{ $title }}</span>
                </nav>
            </div>

            <div class="flex items-center gap-3">
                <button id="theme-toggle" type="button" aria-label="Toggle light and dark theme"
                    class="inline-flex items-center gap-2 rounded-sm border border-ad-line bg-ad-control px-3 py-1.5 text-ad-muted transition-colors duration-[120ms] hover:text-ad-text">
                    <span id="theme-icon" class="material-symbols-outlined text-base" aria-hidden="true">light_mode</span>
                    <span id="theme-label" class="text-xs font-medium">Light</span>
                </button>

                <div class="relative inline-block">
                    <button id="profile-menu-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="profile-menu"
                        class="inline-flex items-center gap-2.5 rounded-sm border border-ad-line bg-ad-control px-2.5 py-1.5 text-ad-text transition-colors duration-[120ms] hover:bg-ad-hover">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-ad-primary font-headline text-xs font-medium text-ad-on-primary">{{ $initials }}</span>
                        <span class="hidden text-xs font-medium sm:inline">Admin</span>
                        <span class="material-symbols-outlined text-base text-ad-muted" aria-hidden="true">expand_more</span>
                    </button>

                    <ul role="menu" id="profile-menu" hidden class="absolute right-0 z-50 mt-2 w-60 rounded-md border border-ad-line bg-ad-menu py-1.5 shadow-lg">
                        <li role="presentation" class="border-b border-ad-line px-3.5 py-2">
                            <p class="text-sm font-semibold text-ad-text">{{ $user->name }}</p>
                            <p class="truncate text-xs text-ad-muted">{{ $user->email }}</p>
                        </li>
                        <li role="none">
                            <a role="menuitem" href="{{ config('portfolio.frontend_url') }}" target="_blank" rel="noopener" class="flex items-center gap-2.5 px-3.5 py-2 text-sm text-ad-text hover:bg-ad-menu-hover">
                                <span class="material-symbols-outlined text-base text-ad-muted" aria-hidden="true">open_in_new</span>
                                <span>View public site</span>
                            </a>
                        </li>
                        <li role="separator" class="my-1 border-t border-ad-line"></li>
                        <li role="none">
                            <form method="POST" action="{{ route('admin.logout') }}">
                                @csrf
                                <button type="submit" role="menuitem" class="flex w-full items-center gap-2.5 px-3.5 py-2 text-left text-sm text-ad-error hover:bg-ad-error-bg/40">
                                    <span class="material-symbols-outlined text-base" aria-hidden="true">logout</span>
                                    <span>Sign out</span>
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="w-full flex-1 px-4 py-7 sm:px-7">
            {{ $slot }}
        </main>
    </div>

    <x-admin.toasts />

    <script>
        (function () {
            var root = document.documentElement;
            var icon = document.getElementById('theme-icon');
            var label = document.getElementById('theme-label');
            function sync() {
                var dark = root.classList.contains('dark');
                icon.textContent = dark ? 'light_mode' : 'dark_mode';
                label.textContent = dark ? 'Light' : 'Dark';
            }
            sync();
            document.getElementById('theme-toggle').addEventListener('click', function () {
                var dark = root.classList.toggle('dark');
                try { localStorage.setItem('admin-theme', dark ? 'dark' : 'light'); } catch (e) {}
                sync();
                window.dispatchEvent(new CustomEvent('admin-theme-change', { detail: { dark: dark } }));
            });

            var btn = document.getElementById('profile-menu-btn');
            var menu = document.getElementById('profile-menu');
            function setMenu(open) {
                menu.toggleAttribute('hidden', !open);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
            btn.addEventListener('click', function (e) { e.stopPropagation(); setMenu(menu.hasAttribute('hidden')); });
            document.addEventListener('click', function (e) { if (!menu.contains(e.target)) setMenu(false); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setMenu(false); });
        })();
    </script>
    <dialog id="confirm-dialog" aria-labelledby="confirm-title" class="m-auto w-[min(26rem,92vw)] rounded-xl border border-ad-line bg-ad-card p-0 text-ad-text shadow-xl backdrop:bg-black/50">
        <div class="space-y-2 px-6 pt-6">
            <h2 id="confirm-title" class="text-lg font-semibold tracking-tight">Are you sure?</h2>
            <p id="confirm-message" class="text-sm text-ad-muted"></p>
        </div>
        <div class="flex justify-end gap-3 px-6 py-5">
            <button type="button" data-confirm-cancel class="btn-secondary">Cancel</button>
            <button type="button" data-confirm-accept class="btn-danger">Delete</button>
        </div>
    </dialog>
</body>
</html>
