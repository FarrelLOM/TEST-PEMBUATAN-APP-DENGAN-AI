@extends('layouts.app')
@section('title', 'Masuk · Inventaris RT')
@section('content')
<div data-stagger class="mx-auto mt-10 max-w-sm md:mt-20">
    <div class="mb-6 text-center">
        <div class="mx-auto mb-3 grid h-14 w-14 place-items-center rounded-2xl bg-pine text-white" data-pulse>
            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/></svg>
        </div>
        <h1 class="font-display text-3xl font-bold">Inventaris RT</h1>
        <p class="mt-1 text-mute">Catat barang cukup dengan satu foto.</p>
    </div>
    <form id="login-form" method="POST" action="/masuk" class="space-y-4 rounded-2xl border border-line bg-white p-5">
        @csrf
        <div>
            <label for="username" class="mb-1 block text-sm font-medium">Username</label>
            <input id="username" name="username" type="text" value="{{ old('username') }}" required autofocus autocomplete="username" autocapitalize="none" spellcheck="false"
                   class="w-full rounded-xl border border-line px-4 py-3 text-base focus:border-pine focus:ring-0">
            @error('username')<p class="mt-1 text-sm text-brick">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="mb-1 block text-sm font-medium">Kata sandi</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   class="w-full rounded-xl border border-line px-4 py-3 text-base focus:border-pine focus:ring-0">
        </div>
        <label class="flex items-center gap-2 text-sm text-mute"><input type="checkbox" name="remember" class="rounded border-line text-pine"> Tetap masuk di perangkat ini</label>
        <button data-press class="w-full rounded-xl bg-pine px-4 py-3.5 text-base font-semibold text-white hover:bg-pine-dark">Masuk</button>
    </form>
</div>
@endsection

@push('scripts')
@if($errors->has('username'))
<script>
    // Formulir bergetar singkat saat login gagal
    if (window.anime && !matchMedia('(prefers-reduced-motion: reduce)').matches)
        anime({ targets: '#login-form', translateX: [0, -10, 10, -6, 6, 0], duration: 450, easing: 'easeInOutSine', delay: 500 });
</script>
@endif
@endpush
