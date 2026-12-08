@extends('layouts.app')
@section('title', 'Beranda · Inventaris RT')
@section('content')
<div class="mb-5 flex items-end justify-between gap-3">
    <div>
        <h1 class="font-display text-2xl font-bold md:text-3xl">Halo, {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}</h1>
        <p class="text-mute">Ringkasan barang rumah tangga hari ini.</p>
    </div>
    <a href="{{ route('items.create') }}" data-press class="hidden rounded-xl bg-pine px-5 py-3 font-semibold text-white hover:bg-pine-dark md:inline-block">Tambah barang</a>
</div>

<section data-stagger class="grid grid-cols-2 gap-3 md:grid-cols-4" aria-label="Ringkasan">
    <div class="rounded-2xl border border-line bg-white p-4">
        <p class="text-sm text-mute">Jenis barang</p>
        <p class="font-display text-4xl font-bold" data-count="{{ $stats['items'] }}">0</p>
    </div>
    <div class="rounded-2xl border border-line bg-white p-4">
        <p class="text-sm text-mute">Total unit</p>
        <p class="font-display text-4xl font-bold" data-count="{{ $stats['units'] }}">0</p>
    </div>
    <a href="{{ route('items.index', ['low' => 1]) }}" class="rounded-2xl border p-4 {{ $stats['low'] ? 'border-amber2/40 bg-amber-50' : 'border-line bg-white' }}">
        <p class="text-sm {{ $stats['low'] ? 'text-amber2' : 'text-mute' }}">Stok menipis</p>
        <p class="font-display text-4xl font-bold {{ $stats['low'] ? 'text-amber2' : '' }}" data-count="{{ $stats['low'] }}">0</p>
    </a>
    <div class="rounded-2xl border border-line bg-white p-4">
        <p class="text-sm text-mute">Rusak atau hilang</p>
        <p class="font-display text-4xl font-bold" data-count="{{ $stats['damaged'] }}">0</p>
    </div>
</section>

<div class="mt-5 grid gap-4 md:grid-cols-2">
    <section class="rounded-2xl border border-line bg-white p-4">
        <h2 class="mb-3 font-display text-lg font-bold">Perlu diisi ulang</h2>
        @forelse($lowItems as $i)
            <a href="{{ route('items.show', $i) }}" class="flex items-center gap-3 border-t border-line py-2.5 first:border-0">
                <div class="h-11 w-11 shrink-0 overflow-hidden rounded-lg">@include('partials.thumb', ['item' => $i, 'size' => 120])</div>
                <div class="min-w-0 flex-1">
                    <p class="truncate font-medium">{{ $i->name }}</p>
                    <p class="truncate text-sm text-mute">{{ $i->location?->name ?? 'Lokasi belum diisi' }}</p>
                </div>
                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-sm font-semibold text-amber2">{{ $i->quantity }} {{ $i->unit }}</span>
            </a>
        @empty
            <p class="py-6 text-center text-mute">Semua stok aman. Tidak ada yang perlu diisi ulang.</p>
        @endforelse
    </section>

    <section class="rounded-2xl border border-line bg-white p-4">
        <h2 class="mb-3 font-display text-lg font-bold">Barang per kategori</h2>
        @php $max = max(1, collect($stats['byCategory'])->max('total')); @endphp
        @forelse($stats['byCategory'] as $c)
            <div class="mb-3">
                <div class="mb-1 flex justify-between text-sm"><span>{{ $c['label'] }}</span><span class="font-semibold">{{ $c['total'] }}</span></div>
                <div class="h-2.5 rounded-full bg-paper"><div data-bar="{{ round($c['total'] / $max * 100) }}" class="h-2.5 w-0 rounded-full bg-pine"></div></div>
            </div>
        @empty
            <p class="py-6 text-center text-mute">Belum ada barang. Tap <b>Tambah</b> untuk mulai.</p>
        @endforelse
    </section>
</div>

<section class="mt-4 rounded-2xl border border-line bg-white p-4">
    <h2 class="mb-3 font-display text-lg font-bold">Aktivitas terbaru</h2>
    @forelse($movements as $m)
        <div class="flex items-center gap-3 border-t border-line py-2.5 first:border-0">
            <span class="grid h-9 w-9 place-items-center rounded-full {{ $m->type === 'in' ? 'bg-mint text-pine' : 'bg-red-50 text-brick' }} font-bold">{{ $m->type === 'in' ? '+' : '−' }}</span>
            <div class="min-w-0 flex-1">
                <p class="truncate"><a class="font-medium hover:underline" href="{{ route('items.show', $m->item_id) }}">{{ $m->item->name }}</a></p>
                <p class="text-sm text-mute">{{ $m->user?->name ?? 'Sistem' }} · {{ $m->created_at->diffForHumans() }}</p>
            </div>
            <span class="font-semibold">{{ $m->type === 'in' ? '+' : '−' }}{{ $m->qty }}</span>
        </div>
    @empty
        <p class="py-6 text-center text-mute">Belum ada aktivitas.</p>
    @endforelse
</section>
@endsection
