@extends('layouts.app')
@section('title', 'Barang · Inventaris RT')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h1 class="font-display text-2xl font-bold md:text-3xl">Semua barang</h1>
    <div class="flex gap-2">
        <a href="{{ route('items.export', request()->query()) }}" class="rounded-xl border border-line bg-white px-4 py-2.5 text-sm font-medium hover:bg-paper">Unduh Excel (CSV)</a>
        <a href="{{ route('items.create') }}" data-press class="hidden rounded-xl bg-pine px-4 py-2.5 text-sm font-semibold text-white hover:bg-pine-dark md:inline-block">Tambah barang</a>
    </div>
</div>

<form method="GET" class="mb-4 grid gap-2 sm:grid-cols-[1fr_auto_auto_auto]" role="search">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama atau kode barang" aria-label="Cari barang"
           class="rounded-xl border border-line bg-white px-4 py-3 focus:border-pine focus:ring-0">
    <select name="category" aria-label="Kategori" onchange="this.form.submit()" class="rounded-xl border border-line bg-white px-3 py-3">
        <option value="">Semua kategori</option>
        @foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <select name="location" aria-label="Lokasi" onchange="this.form.submit()" class="rounded-xl border border-line bg-white px-3 py-3">
        <option value="">Semua lokasi</option>
        @foreach($locations as $l)<option value="{{ $l->id }}" @selected(request('location') == $l->id)>{{ $l->name }}</option>@endforeach
    </select>
    <label class="flex items-center gap-2 rounded-xl border border-line bg-white px-4 py-3 text-sm">
        <input type="checkbox" name="low" value="1" @checked(request('low') === '1') onchange="this.form.submit()" class="rounded border-line text-pine"> Stok menipis
    </label>
</form>

@if($items->isEmpty())
    <div class="rounded-2xl border border-dashed border-line bg-white px-6 py-14 text-center">
        <p class="font-display text-xl font-bold">{{ request()->hasAny(['q','category','location','low']) ? 'Tidak ada barang yang cocok' : 'Belum ada barang' }}</p>
        <p class="mt-1 text-mute">{{ request()->hasAny(['q','category','location','low']) ? 'Ubah kata kunci atau hapus filter.' : 'Foto barang pertama Anda, selesai dalam hitungan detik.' }}</p>
        <a href="{{ route('items.create') }}" class="mt-4 inline-block rounded-xl bg-pine px-5 py-3 font-semibold text-white">Tambah barang</a>
    </div>
@else
    <div data-stagger class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4">
        @foreach($items as $i)
            <a href="{{ route('items.show', $i) }}" class="group overflow-hidden rounded-2xl border border-line bg-white transition hover:border-pine/50">
                <div class="relative aspect-square overflow-hidden">
                    @include('partials.thumb', ['item' => $i, 'size' => 400])
                    <span class="absolute right-2 top-2 rounded-full px-2.5 py-1 text-sm font-semibold shadow {{ $i->isLow() ? 'bg-amber-100 text-amber2' : 'bg-white/95 text-ink' }}">{{ $i->quantity }} {{ $i->unit }}</span>
                    @if($i->condition !== 'baik')<span class="absolute bottom-2 left-2 rounded-full bg-brick px-2.5 py-0.5 text-xs font-medium text-white">{{ ucfirst($i->condition) }}</span>@endif
                </div>
                <div class="p-3">
                    <p class="truncate font-medium">{{ $i->name }}</p>
                    <p class="truncate text-sm text-mute">{{ $i->category?->name ?? 'Tanpa kategori' }} · {{ $i->location?->name ?? '—' }}</p>
                </div>
            </a>
        @endforeach
    </div>
    <div class="mt-5">{{ $items->links() }}</div>
@endif
@endsection
