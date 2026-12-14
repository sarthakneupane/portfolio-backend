<div data-stage class="flex items-start gap-2">
    <input type="text" data-field="stage-label" value="{{ $stage['label'] ?? '' }}" placeholder="Stage (e.g. Kathmandu → Syabrubesi)" class="input !w-1/3 shrink-0">
    <textarea data-field="stage-detail" rows="2" placeholder="Detail" class="input">{{ $stage['detail'] ?? '' }}</textarea>
    <button type="button" data-remove-stage aria-label="Remove stage" title="Remove stage" class="inline-flex shrink-0 items-center rounded-[8px] border border-ad-line p-2 text-ad-error transition-colors hover:bg-ad-error-bg/40">
        <span class="material-symbols-outlined text-base" aria-hidden="true">delete</span>
    </button>
</div>
