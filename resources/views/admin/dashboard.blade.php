@php
    // Messages-per-day bar chart geometry (SVG viewBox units)
    $chartW = 640; $chartH = 180; $padL = 28; $padB = 22; $padT = 8;
    $maxValue = max(4, ...array_column($messagesPerDay, 'value'));
    $barSlot = ($chartW - $padL) / count($messagesPerDay);
    $plotH = $chartH - $padB - $padT;
    $messagesInPeriod = array_sum(array_column($messagesPerDay, 'value'));

    $contentMax = max(1, ...array_values($contentBreakdown));

    $statusTotal = array_sum($articleStatus);
    $statusColors = ['Published' => 'stroke-ad-primary', 'Draft' => 'stroke-amber-400', 'Hidden' => 'stroke-zinc-500'];
    $statusDots = ['Published' => 'bg-ad-primary', 'Draft' => 'bg-amber-400', 'Hidden' => 'bg-zinc-500'];
@endphp
<x-admin.layout title="Dashboard">
    <div class="flex flex-col gap-6">
        <h1 class="font-headline text-[28px] leading-9 font-semibold tracking-[-0.25px] text-ad-text">Dashboard</h1>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($counts as $label => $count)
                <div class="rounded-md border border-ad-line bg-ad-card p-5">
                    <p class="text-sm text-ad-muted">{{ $label }}</p>
                    <p class="mt-2 font-headline text-3xl font-semibold text-ad-text">{{ $count }}</p>
                </div>
            @endforeach
            <a href="{{ route('admin.messages.index', ['filter' => 'unread']) }}" class="rounded-md border border-ad-line bg-ad-card p-5 hover:bg-ad-hover">
                <p class="text-sm text-ad-muted">Unread messages</p>
                <p class="mt-2 font-headline text-3xl font-semibold text-ad-primary">{{ $unreadMessages }}</p>
            </a>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="rounded-md border border-ad-line bg-ad-card p-5 lg:col-span-2">
                <div class="mb-4 flex items-baseline justify-between gap-4">
                    <h2 class="font-headline text-base font-semibold text-ad-text">Messages received</h2>
                    <p class="text-xs text-ad-muted">Last {{ $messageDays }} days · {{ $messagesInPeriod }} total</p>
                </div>
                <svg viewBox="0 0 {{ $chartW }} {{ $chartH }}" class="h-auto w-full" role="img" aria-label="Messages received per day over the last {{ $messageDays }} days">
                    @foreach ([0, 0.5, 1] as $tick)
                        @php $y = $padT + $plotH * (1 - $tick); @endphp
                        <line x1="{{ $padL }}" x2="{{ $chartW }}" y1="{{ $y }}" y2="{{ $y }}" class="stroke-ad-line" stroke-width="1" />
                        <text x="{{ $padL - 6 }}" y="{{ $y + 3 }}" text-anchor="end" class="fill-ad-muted" font-size="10">{{ round($maxValue * $tick) }}</text>
                    @endforeach
                    @foreach ($messagesPerDay as $i => $day)
                        @php
                            $h = $day['value'] / $maxValue * $plotH;
                            $x = $padL + $i * $barSlot + $barSlot * 0.15;
                        @endphp
                        <rect x="{{ round($x, 2) }}" y="{{ round($padT + $plotH - $h, 2) }}" width="{{ round($barSlot * 0.7, 2) }}" height="{{ round($h, 2) }}" rx="2" class="fill-ad-primary"><title>{{ $day['label'] }}: {{ $day['value'] }}</title></rect>
                        @if ($i % 5 === 0 || $i === count($messagesPerDay) - 1)
                            <text x="{{ round($x + $barSlot * 0.35, 2) }}" y="{{ $chartH - 6 }}" text-anchor="middle" class="fill-ad-muted" font-size="10">{{ $day['label'] }}</text>
                        @endif
                    @endforeach
                </svg>
            </section>

            <section class="rounded-md border border-ad-line bg-ad-card p-5">
                <h2 class="mb-4 font-headline text-base font-semibold text-ad-text">Article status</h2>
                @if ($statusTotal > 0)
                    <div class="flex items-center gap-5">
                        <svg viewBox="0 0 36 36" class="h-32 w-32 shrink-0 -rotate-90" role="img" aria-label="Articles by status">
                            <circle cx="18" cy="18" r="15.915" fill="none" class="stroke-ad-line" stroke-width="4" />
                            @php $offset = 0; @endphp
                            @foreach ($articleStatus as $label => $value)
                                @if ($value > 0)
                                    @php $share = $value / $statusTotal * 100; @endphp
                                    <circle cx="18" cy="18" r="15.915" fill="none" stroke-width="4" class="{{ $statusColors[$label] }}" stroke-dasharray="{{ round($share, 3) }} {{ round(100 - $share, 3) }}" stroke-dashoffset="{{ -round($offset, 3) }}"><title>{{ $label }}: {{ $value }}</title></circle>
                                    @php $offset += $share; @endphp
                                @endif
                            @endforeach
                        </svg>
                        <ul class="flex flex-col gap-2 text-sm">
                            @foreach ($articleStatus as $label => $value)
                                <li class="flex items-center gap-2 text-ad-text">
                                    <span class="h-2.5 w-2.5 rounded-full {{ $statusDots[$label] }}"></span>
                                    {{ $label }} <span class="text-ad-muted tabular-nums">{{ $value }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <p class="py-8 text-center text-sm text-ad-muted">No articles yet.</p>
                @endif
            </section>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <section class="rounded-md border border-ad-line bg-ad-card p-5">
                <h2 class="mb-4 font-headline text-base font-semibold text-ad-text">Content overview</h2>
                <ul class="flex flex-col gap-3">
                    @foreach ($contentBreakdown as $label => $value)
                        <li>
                            <div class="mb-1 flex justify-between text-xs">
                                <span class="text-ad-muted">{{ $label }}</span>
                                <span class="font-medium text-ad-text tabular-nums">{{ $value }}</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-ad-line">
                                <div class="h-full rounded-full bg-ad-primary" style="width: {{ round($value / $contentMax * 100, 1) }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="overflow-hidden rounded-md border border-ad-line bg-ad-card">
                <div class="flex items-center justify-between border-b border-ad-line px-5 py-3">
                    <h2 class="font-headline text-base font-semibold text-ad-text">Recent messages</h2>
                    <a href="{{ route('admin.messages.index') }}" class="text-xs text-ad-primary hover:underline">View all ({{ $totalMessages }})</a>
                </div>
                @forelse ($recentMessages as $message)
                    <a href="{{ route('admin.messages.show', $message) }}" class="block border-b border-ad-line px-5 py-3 last:border-0 hover:bg-ad-hover">
                        <p class="flex items-center gap-2 truncate text-sm text-ad-text">
                            @unless ($message->isRead()) <span class="h-2 w-2 shrink-0 rounded-full bg-ad-primary"></span> @endunless
                            <span @class(['truncate', 'font-semibold' => ! $message->isRead(), 'font-medium' => $message->isRead()])>{{ $message->name }}</span>
                        </p>
                        <p class="truncate text-xs text-ad-muted">{{ \Illuminate\Support\Str::limit($message->message, 80) }} · {{ $message->created_at->diffForHumans() }}</p>
                    </a>
                @empty
                    <p class="px-5 py-6 text-sm text-ad-muted">No messages yet.</p>
                @endforelse
            </section>

            <section class="overflow-hidden rounded-md border border-ad-line bg-ad-card">
                <h2 class="border-b border-ad-line px-5 py-3 font-headline text-base font-semibold text-ad-text">Drafts to finish</h2>
                @forelse ($drafts as $draft)
                    <a href="/admin/{{ $draft->type->segment() }}/{{ $draft->id }}/edit" class="flex items-center justify-between gap-3 border-b border-ad-line px-5 py-3 text-sm last:border-0 hover:bg-ad-hover">
                        <span class="truncate font-medium text-ad-text">{{ $draft->title }}</span>
                        <span class="shrink-0 text-xs text-ad-muted">{{ $draft->type->label() }} · {{ $draft->updated_at->diffForHumans() }}</span>
                    </a>
                @empty
                    <p class="px-5 py-6 text-sm text-ad-muted">No drafts. Everything is published.</p>
                @endforelse
            </section>
        </div>
    </div>
</x-admin.layout>
