@php
    $statusMessage = session('status');
    $errorMessage = session('error')
        ?? ($errors->count() === 1 ? $errors->first() : ($errors->any() ? 'Please fix the highlighted fields.' : null));
@endphp
{{-- Toasts for every admin page: server flashes (status / error / validation) and window.adminToast() from scripts. --}}
<div id="toast-region" aria-live="polite" class="pointer-events-none fixed right-4 bottom-4 z-[100] flex w-[min(24rem,calc(100vw-2rem))] flex-col gap-2"></div>
<script>
    (function () {
        var region = document.getElementById('toast-region');
        var kinds = {
            success: { icon: 'check_circle', tone: 'text-emerald-500', border: 'border-emerald-500/40', duration: 4000 },
            error: { icon: 'error', tone: 'text-red-500', border: 'border-red-500/40', duration: 8000 },
            info: { icon: 'info', tone: 'text-ad-primary', border: 'border-ad-line', duration: 4000 },
            loading: { icon: 'progress_activity', tone: 'text-ad-primary', border: 'border-ad-line', duration: 0 }
        };

        /**
         * window.adminToast(message, { type: 'success' | 'error' | 'info' | 'loading', duration: ms (0 = stay) })
         * Returns { update(message, options), close() } so a long task can change its own toast.
         */
        window.adminToast = function (message, options) {
            var el = document.createElement('div');
            el.setAttribute('role', 'status');
            el.className = 'pointer-events-auto flex translate-y-2 items-start gap-3 rounded-md border bg-ad-menu px-4 py-3 text-sm text-ad-text opacity-0 shadow-lg transition-all duration-200';
            el.innerHTML = '<span data-icon class="material-symbols-outlined mt-px text-[20px]" aria-hidden="true"></span>'
                + '<p data-message class="min-w-0 flex-1 break-words"></p>'
                + '<button type="button" data-close aria-label="Dismiss" class="text-ad-muted hover:text-ad-text"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span></button>';
            region.appendChild(el);

            var timer = null;
            var handle = { update: update, close: close };

            function close() {
                clearTimeout(timer);
                el.classList.add('translate-y-2', 'opacity-0');
                setTimeout(function () { el.remove(); }, 200);
            }

            function update(nextMessage, nextOptions) {
                var opts = nextOptions || {};
                var kind = kinds[opts.type] || kinds.info;
                var icon = el.querySelector('[data-icon]');
                icon.textContent = kind.icon;
                icon.className = 'material-symbols-outlined mt-px text-[20px] ' + kind.tone + (opts.type === 'loading' ? ' animate-spin' : '');
                el.classList.remove('border-emerald-500/40', 'border-red-500/40', 'border-ad-line');
                el.classList.add(kind.border);
                el.querySelector('[data-message]').textContent = nextMessage;
                el.querySelector('[data-close]').hidden = opts.type === 'loading';

                clearTimeout(timer);
                var duration = opts.duration !== undefined ? opts.duration : kind.duration;
                if (duration > 0) { timer = setTimeout(close, duration); }
            }

            el.querySelector('[data-close]').addEventListener('click', close);
            update(message, options);
            requestAnimationFrame(function () { el.classList.remove('translate-y-2', 'opacity-0'); });

            return handle;
        };

        @if ($statusMessage)
            window.adminToast(@json($statusMessage), { type: 'success' });
        @endif
        @if ($errorMessage)
            window.adminToast(@json($errorMessage), { type: 'error' });
        @endif
    })();
</script>
