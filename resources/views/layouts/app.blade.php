<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0E5A4A">
    <title>@yield('title', 'Inventaris RT')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script>
        tailwind.config = { theme: { extend: {
            fontFamily: { display: ['"Bricolage Grotesque"', 'system-ui', 'sans-serif'], sans: ['"Instrument Sans"', 'system-ui', 'sans-serif'] },
            colors: { paper: '#F4F6F5', ink: '#12201B', pine: { DEFAULT: '#0E5A4A', dark: '#0A4538' }, mint: '#D3EADF',
                      amber2: '#B9770A', brick: '#B2392B', line: '#DCE3DF', mute: '#5B6B65' } } } };
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/animejs@3.2.2/lib/anime.min.js"></script>
    <style>
        [x-cloak]{display:none!important}
        :focus-visible{outline:3px solid #0E5A4A;outline-offset:2px}
        body{padding-bottom:env(safe-area-inset-bottom)}
        .scan::after{content:"";position:absolute;left:0;right:0;height:3px;background:linear-gradient(90deg,transparent,#7be0bd,transparent);animation:scan 1.1s ease-in-out infinite alternate}
        @keyframes scan{from{top:4%}to{top:94%}}
        @media (prefers-reduced-motion: reduce){.scan::after{animation:none}}
    </style>
    @stack('head')
</head>
<body class="bg-paper font-sans text-ink antialiased min-h-screen">
@auth
<header class="sticky top-0 z-30 border-b border-line bg-white/90 backdrop-blur">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-display text-lg font-bold text-pine">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/></svg>
            Inventaris RT
        </a>
        <nav class="hidden items-center gap-1 text-sm font-medium md:flex" aria-label="Menu utama">
            @php $links = [['Beranda','dashboard','dashboard'],['Barang','items.index','barang*']]; if(auth()->user()->isAdmin()) $links[]=['Pengaturan','settings.index','pengaturan*']; @endphp
            @foreach($links as [$label,$route,$pat])
                <a href="{{ route($route) }}" class="rounded-lg px-3 py-2 {{ request()->is($pat === 'dashboard' ? '/' : $pat) ? 'bg-mint text-pine' : 'text-mute hover:bg-paper' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <div class="flex items-center gap-3 text-sm">
            <span class="hidden text-mute sm:inline">{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="rounded-lg border border-line px-3 py-1.5 font-medium hover:bg-paper">Keluar</button>
            </form>
        </div>
    </div>
</header>
@endauth

<main class="mx-auto max-w-6xl px-4 pb-28 pt-5 md:pb-10">
    @if(session('ok'))
        <div data-toast role="status" class="mb-4 rounded-xl border border-pine/20 bg-mint px-4 py-3 text-sm font-medium text-pine">{{ session('ok') }}</div>
    @endif
    @if(session('warn'))
        <div data-toast role="alert" class="mb-4 rounded-xl border border-amber2/30 bg-amber-50 px-4 py-3 text-sm text-amber2">{{ session('warn') }}</div>
    @endif
    @if($errors->any() && ! request()->routeIs('login'))
        <div data-toast role="alert" class="mb-4 rounded-xl border border-brick/30 bg-red-50 px-4 py-3 text-sm text-brick">
            <p class="font-semibold">Ada yang perlu diperbaiki:</p>
            <ul class="mt-1 list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>

@auth
{{-- Bilah bawah untuk HP: tombol utama selalu terjangkau ibu jari --}}
<nav class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-white md:hidden" style="padding-bottom:env(safe-area-inset-bottom)" aria-label="Menu HP">
    <div class="mx-auto grid max-w-md grid-cols-3 items-end px-4 pb-2 pt-1 text-xs font-medium">
        <a href="{{ route('dashboard') }}" class="flex flex-col items-center gap-0.5 py-2 {{ request()->is('/') ? 'text-pine' : 'text-mute' }}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 11 9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>Beranda</a>
        <a href="{{ route('items.create') }}" class="-mt-6 flex flex-col items-center gap-1 text-pine">
            <span class="grid h-14 w-14 place-items-center rounded-full bg-pine text-white shadow-lg shadow-pine/30" data-pulse>
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg></span>Tambah</a>
        <a href="{{ route('items.index') }}" class="flex flex-col items-center gap-0.5 py-2 {{ request()->is('barang*') && ! request()->is('barang/create') ? 'text-pine' : 'text-mute' }}">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5"/></svg>Barang</a>
    </div>
</nav>
@endauth

<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
