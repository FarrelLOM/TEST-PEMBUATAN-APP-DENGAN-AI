@extends('layouts.app')
@section('title', 'Pengaturan · Inventaris RT')
@section('content')
<h1 class="mb-4 font-display text-2xl font-bold md:text-3xl">Pengaturan</h1>
<div class="grid gap-4 md:grid-cols-2">
    @foreach([['Kategori', 'settings.category.store', 'settings.category.destroy', $categories, 'category'], ['Lokasi simpan', 'settings.location.store', 'settings.location.destroy', $locations, 'location']] as [$title, $store, $destroy, $rows, $param])
    <section class="rounded-2xl border border-line bg-white p-4">
        <h2 class="mb-3 font-display text-lg font-bold">{{ $title }}</h2>
        <form method="POST" action="{{ route($store) }}" class="mb-3 flex gap-2">@csrf
            <input name="name" required maxlength="80" placeholder="Tambah {{ strtolower($title) }} baru" class="min-w-0 flex-1 rounded-xl border border-line px-4 py-2.5 focus:border-pine focus:ring-0">
            <button data-press class="rounded-xl bg-pine px-4 font-semibold text-white">Tambah</button>
        </form>
        @foreach($rows as $r)
            <div class="flex items-center justify-between border-t border-line py-2">
                <span>{{ $r->name }} <span class="text-sm text-mute">· {{ $r->items_count }} barang</span></span>
                <form method="POST" action="{{ route($destroy, [$param => $r]) }}" x-data x-on:submit="if(!confirm('Hapus {{ addslashes($r->name) }}? Barang terkait menjadi tanpa {{ strtolower($title) }}.')) $event.preventDefault()">
                    @csrf @method('DELETE')<button class="text-sm font-medium text-brick">Hapus</button></form>
            </div>
        @endforeach
    </section>
    @endforeach
</div>

<section class="mt-4 rounded-2xl border border-line bg-white p-4">
    <h2 class="mb-3 font-display text-lg font-bold">Pengguna</h2>
    <form method="POST" action="{{ route('settings.user.store') }}" class="mb-4 grid gap-2 md:grid-cols-5">@csrf
        <input name="name" required placeholder="Nama" class="rounded-xl border border-line px-3 py-2.5">
        <input name="username" required placeholder="Username (huruf/angka)" autocapitalize="none" class="rounded-xl border border-line px-3 py-2.5">
        <input name="password" type="password" required placeholder="Kata sandi (min. 8, huruf+angka)" autocomplete="new-password" class="rounded-xl border border-line px-3 py-2.5">
        <select name="role" class="rounded-xl border border-line px-3 py-2.5"><option value="staf">Staf RT</option><option value="admin">Admin</option></select>
        <button data-press class="rounded-xl bg-pine px-4 py-2.5 font-semibold text-white">Tambah pengguna</button>
    </form>
    @foreach($users as $u)
        <div class="flex items-center justify-between border-t border-line py-2">
            <span>{{ $u->name }} <span class="text-sm text-mute">· {{ $u->username }}</span></span>
            <span class="rounded-full bg-paper px-3 py-1 text-sm">{{ $u->role === 'admin' ? 'Admin' : 'Staf RT' }}</span>
        </div>
    @endforeach
</section>
@endsection
