@extends('layouts.app')
@section('title', $item->name.' · Inventaris RT')
@section('content')
<a href="{{ route('items.index') }}" class="mb-3 inline-block text-sm font-medium text-pine">← Semua barang</a>

<div class="grid gap-5 md:grid-cols-2">
    <div>
        <div class="aspect-square overflow-hidden rounded-2xl border border-line bg-white">@include('partials.thumb', ['item' => $item, 'size' => 900])</div>
    </div>

    <div class="space-y-4">
        <div>
            <p class="text-sm text-mute">{{ $item->code }}</p>
            <h1 class="font-display text-2xl font-bold md:text-3xl">{{ $item->name }}</h1>
            <p class="mt-1 text-mute">{{ $item->category?->name ?? 'Tanpa kategori' }} · {{ $item->location?->name ?? 'Lokasi belum diisi' }}
                @if($item->condition !== 'baik') · <span class="font-semibold text-brick">{{ ucfirst($item->condition) }}</span>@endif</p>
        </div>

        <div class="rounded-2xl border {{ $item->isLow() ? 'border-amber2/40 bg-amber-50' : 'border-line bg-white' }} p-4">
            <p class="text-sm {{ $item->isLow() ? 'text-amber2' : 'text-mute' }}">{{ $item->isLow() ? 'Stok menipis' : 'Stok saat ini' }}</p>
            <p class="font-display text-5xl font-bold" data-count="{{ $item->quantity }}">0</p>
            <p class="text-mute">{{ $item->unit }} · batas ingatkan {{ $item->min_stock }}</p>
        </div>

        {{-- Catat barang masuk/keluar: pilih jenis, atur jumlah, simpan --}}
        <form method="POST" action="{{ route('items.stock', $item) }}" class="space-y-3 rounded-2xl border border-line bg-white p-4"
              x-data="{ type: 'out', qty: 1 }">
            @csrf
            <p class="font-display text-lg font-bold">Catat barang masuk atau keluar</p>
            <div class="grid grid-cols-2 gap-2">
                <label><input type="radio" name="type" value="out" x-model="type" class="peer sr-only">
                    <span class="block cursor-pointer rounded-xl border border-line py-3 text-center font-medium peer-checked:border-brick peer-checked:bg-red-50 peer-checked:text-brick peer-focus-visible:ring-2 peer-focus-visible:ring-pine">Keluar</span></label>
                <label><input type="radio" name="type" value="in" x-model="type" class="peer sr-only">
                    <span class="block cursor-pointer rounded-xl border border-line py-3 text-center font-medium peer-checked:border-pine peer-checked:bg-mint peer-checked:text-pine peer-focus-visible:ring-2 peer-focus-visible:ring-pine">Masuk</span></label>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" data-press x-on:click="qty = Math.max(1, qty - 1)" class="h-12 w-12 rounded-xl border border-line text-2xl" aria-label="Kurangi">−</button>
                <input name="qty" type="number" min="1" inputmode="numeric" x-model.number="qty" aria-label="Jumlah" class="h-12 w-24 rounded-xl border border-line text-center text-lg font-semibold focus:border-pine focus:ring-0">
                <button type="button" data-press x-on:click="qty++" class="h-12 w-12 rounded-xl border border-line text-2xl" aria-label="Tambah">+</button>
            </div>
            <input name="note" maxlength="255" placeholder="Catatan, misal: diambil Divisi Keuangan" class="w-full rounded-xl border border-line px-4 py-3">
            <button data-press class="w-full rounded-xl px-4 py-3.5 font-semibold text-white" x-bind:class="type === 'in' ? 'bg-pine hover:bg-pine-dark' : 'bg-brick hover:opacity-90'" x-text="type === 'in' ? 'Simpan barang masuk' : 'Simpan barang keluar'"></button>
        </form>

        @if($item->notes)
            <div class="rounded-2xl border border-line bg-white p-4"><p class="mb-1 text-sm text-mute">Catatan</p><p class="whitespace-pre-line">{{ $item->notes }}</p></div>
        @endif

        <div class="flex gap-2">
            <a href="{{ route('items.edit', $item) }}" class="flex-1 rounded-xl border border-line bg-white py-3 text-center font-medium">Ubah</a>
            @if(auth()->user()->isAdmin())
            <form method="POST" action="{{ route('items.destroy', $item) }}" class="flex-1" x-data x-on:submit="if(!confirm('Hapus “{{ addslashes($item->name) }}” beserta riwayatnya? Tindakan ini tidak bisa dibatalkan.')) $event.preventDefault()">
                @csrf @method('DELETE')
                <button class="w-full rounded-xl border border-brick/40 bg-white py-3 font-medium text-brick">Hapus</button>
            </form>
            @endif
        </div>
    </div>
</div>

<section class="mt-6 rounded-2xl border border-line bg-white p-4">
    <h2 class="mb-2 font-display text-lg font-bold">Riwayat stok</h2>
    @forelse($movements as $m)
        <div class="flex items-center gap-3 border-t border-line py-2.5 first:border-0">
            <span class="grid h-9 w-9 place-items-center rounded-full font-bold {{ $m->type === 'in' ? 'bg-mint text-pine' : 'bg-red-50 text-brick' }}">{{ $m->type === 'in' ? '+' : '−' }}</span>
            <div class="min-w-0 flex-1">
                <p>{{ $m->type === 'in' ? 'Masuk' : 'Keluar' }} {{ $m->qty }} {{ $item->unit }}{{ $m->note ? ' · '.$m->note : '' }}</p>
                <p class="text-sm text-mute">{{ $m->user?->name ?? 'Sistem' }} · {{ $m->created_at->translatedFormat('d M Y H:i') }}</p>
            </div>
            <span class="text-sm text-mute">sisa {{ $m->balance_after }}</span>
        </div>
    @empty
        <p class="py-4 text-center text-mute">Belum ada riwayat.</p>
    @endforelse
</section>
@endsection
