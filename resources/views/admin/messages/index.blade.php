<x-admin.layout title="Messages">
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex flex-col gap-1">
                <h1 class="font-headline text-[28px] leading-9 font-semibold tracking-[-0.25px] text-ad-text">Messages</h1>
                <p class="text-sm text-ad-muted">Messages left through the contact form on the public site.</p>
            </div>
            <div class="inline-flex rounded-sm border border-ad-line bg-ad-control p-0.5 text-xs font-medium">
                <a href="{{ route('admin.messages.index') }}" @class(['rounded-sm px-3 py-1.5', 'bg-ad-active text-ad-active-text' => $filter === 'all', 'text-ad-muted hover:text-ad-text' => $filter !== 'all'])>All</a>
                <a href="{{ route('admin.messages.index', ['filter' => 'unread']) }}" @class(['rounded-sm px-3 py-1.5', 'bg-ad-active text-ad-active-text' => $filter === 'unread', 'text-ad-muted hover:text-ad-text' => $filter !== 'unread'])>Unread ({{ $unreadCount }})</a>
            </div>
        </div>

        <section class="overflow-hidden rounded-md border border-ad-line bg-ad-card">
            @forelse ($messages as $message)
                <a href="{{ route('admin.messages.show', $message) }}" class="flex items-start gap-4 border-b border-ad-line px-5 py-4 last:border-0 hover:bg-ad-hover">
                    <span @class(['mt-1.5 h-2 w-2 shrink-0 rounded-full', 'bg-ad-primary' => ! $message->isRead(), 'bg-transparent' => $message->isRead()]) aria-label="{{ $message->isRead() ? 'Read' : 'Unread' }}"></span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-4">
                            <p @class(['truncate text-sm text-ad-text', 'font-semibold' => ! $message->isRead(), 'font-medium' => $message->isRead()])>{{ $message->name }} <span class="font-normal text-ad-muted">&lt;{{ $message->email }}&gt;</span></p>
                            <time datetime="{{ $message->created_at->toIso8601String() }}" class="shrink-0 text-xs text-ad-muted">{{ $message->created_at->diffForHumans() }}</time>
                        </div>
                        @if ($message->subject)
                            <p class="truncate text-sm text-ad-text">{{ $message->subject }}</p>
                        @endif
                        <p class="truncate text-sm text-ad-muted">{{ \Illuminate\Support\Str::limit($message->message, 140) }}</p>
                    </div>
                </a>
            @empty
                <p class="px-5 py-10 text-center text-sm text-ad-muted">{{ $filter === 'unread' ? 'No unread messages.' : 'No messages yet.' }}</p>
            @endforelse
        </section>

        {{ $messages->links() }}
    </div>
</x-admin.layout>
