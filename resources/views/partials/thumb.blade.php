@if($item->photo_url)
    <img src="{{ $item->thumb($size ?? 400) }}" alt="Foto {{ $item->name }}" loading="lazy" decoding="async" class="h-full w-full object-cover">
@else
    <div class="grid h-full w-full place-items-center bg-mint text-pine/60" aria-label="Belum ada foto">
        <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/></svg>
    </div>
@endif
