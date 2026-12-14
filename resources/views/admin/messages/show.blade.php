<x-admin.layout title="Message">
    <div class="flex flex-col gap-6">
        <a href="{{ route('admin.messages.index') }}" class="inline-flex w-fit items-center gap-1 text-sm text-ad-muted hover:text-ad-text">
            <span class="material-symbols-outlined text-base" aria-hidden="true">arrow_back</span> All messages
        </a>

        <article class="flex flex-col gap-5 rounded-md border border-ad-line bg-ad-card p-6">
            <header class="flex flex-wrap items-start justify-between gap-4 border-b border-ad-line pb-4">
                <div>
                    <h1 class="font-headline text-lg leading-6 font-semibold text-ad-text">{{ $message->subject ?: 'No subject' }}</h1>
                    <p class="mt-1 text-sm text-ad-text">{{ $message->name }} · <a href="mailto:{{ $message->email }}" class="text-ad-primary underline underline-offset-2">{{ $message->email }}</a></p>
                </div>
                <time datetime="{{ $message->created_at->toIso8601String() }}" class="font-mono text-xs text-ad-muted">{{ $message->created_at->format('M j, Y · H:i') }}</time>
            </header>

            <div class="text-sm leading-6 whitespace-pre-line text-ad-text">{{ $message->message }}</div>

            <footer class="flex flex-wrap items-center gap-3 border-t border-ad-line pt-4">
                <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.($message->subject ?: 'your message')) }}" class="btn-primary">Reply by email</a>
                <form method="POST" action="{{ route('admin.messages.read', $message) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn-secondary">{{ $message->isRead() ? 'Mark as unread' : 'Mark as read' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.messages.destroy', $message) }}" class="ml-auto" data-confirm="Delete this message permanently? This cannot be undone.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-danger">Delete</button>
                </form>
            </footer>
        </article>
    </div>
</x-admin.layout>
