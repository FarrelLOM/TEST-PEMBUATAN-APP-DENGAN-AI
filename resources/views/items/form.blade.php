@extends('layouts.app')
@php $editing = $item->exists; @endphp
@section('title', ($editing ? 'Ubah barang' : 'Tambah barang').' · Inventaris RT')
@section('content')
<div class="mx-auto max-w-xl" x-data="itemForm({ analyzeUrl: '{{ route('items.analyze') }}', ai: {{ $aiEnabled ? 'true' : 'false' }}, preview: @js($item->thumb(600)) })">
    <h1 class="mb-4 font-display text-2xl font-bold md:text-3xl">{{ $editing ? 'Ubah barang' : 'Tambah barang' }}</h1>

    <form method="POST" enctype="multipart/form-data" x-ref="form" x-on:submit="saving = true"
          action="{{ $editing ? route('items.update', $item) : route('items.store') }}" class="space-y-5">
        @csrf @if($editing) @method('PUT') @endif

        {{-- 1. Foto: langkah pertama, area besar agar mudah ditekan --}}
        <div>
            <label for="photo" class="relative block aspect-[4/3] cursor-pointer overflow-hidden rounded-2xl border-2 border-dashed border-pine/40 bg-mint/40"
                   x-bind:class="{ 'scan': busy }">
                <template x-if="preview"><img x-bind:src="preview" alt="Pratinjau foto" class="h-full w-full object-cover"></template>
                <div x-show="!preview" class="grid h-full place-items-center text-center text-pine">
                    <div>
                        <svg class="mx-auto" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg>
                        <p class="mt-2 font-semibold">Ambil atau pilih foto barang</p>
                        <p class="text-sm text-pine/70">Nama dan kategori bisa terisi otomatis</p>
                    </div>
                </div>
                <span x-show="busy" x-cloak class="absolute bottom-3 left-3 rounded-full bg-ink/80 px-3 py-1 text-sm text-white">Membaca foto…</span>
            </label>
            <input id="photo" name="photo" type="file" accept="image/*" capture="environment" class="sr-only" x-ref="photo" x-on:change="picked($event)">
            @error('photo')<p class="mt-1 text-sm text-brick">{{ $message }}</p>@enderror
        </div>

        {{-- 2. Isian wajib --}}
        <div>
            <label for="name" class="mb-1 block text-sm font-medium">Nama barang</label>
            <input id="name" name="name" x-model="name" value="{{ old('name', $item->name) }}" required maxlength="150" autocomplete="off"
                   class="w-full rounded-xl border border-line bg-white px-4 py-3 text-base focus:border-pine focus:ring-0" placeholder="Contoh: Kertas A4 80 gram">
            <p x-show="aiNote" x-cloak x-text="aiNote" class="mt-1 text-sm text-pine"></p>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="category_id" class="mb-1 block text-sm font-medium">Kategori</label>
                <select id="category_id" name="category_id" x-model="category" class="w-full rounded-xl border border-line bg-white px-3 py-3">
                    <option value="">Pilih kategori</option>
                    @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $item->category_id) == $c->id)>{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="location_id" class="mb-1 block text-sm font-medium">Lokasi simpan</label>
                <select id="location_id" name="location_id" class="w-full rounded-xl border border-line bg-white px-3 py-3">
                    <option value="">Pilih lokasi</option>
                    @foreach($locations as $l)<option value="{{ $l->id }}" @selected(old('location_id', $item->location_id) == $l->id)>{{ $l->name }}</option>@endforeach
                </select>
            </div>
        </div>

        @if(! $editing)
        <div>
            <label for="quantity" class="mb-1 block text-sm font-medium">Jumlah sekarang</label>
            <div class="flex items-center gap-2">
                <button type="button" data-press x-on:click="qty = Math.max(0, qty - 1)" class="h-12 w-12 rounded-xl border border-line bg-white text-2xl" aria-label="Kurangi">−</button>
                <input id="quantity" name="quantity" type="number" min="0" inputmode="numeric" x-model.number="qty" class="h-12 w-24 rounded-xl border border-line bg-white text-center text-lg font-semibold focus:border-pine focus:ring-0">
                <button type="button" data-press x-on:click="qty++" class="h-12 w-12 rounded-xl border border-line bg-white text-2xl" aria-label="Tambah">+</button>
                <span class="text-mute" x-text="unit"></span>
            </div>
        </div>
        @else
            <input type="hidden" name="quantity" value="{{ $item->quantity }}">
            <p class="rounded-xl bg-paper px-4 py-3 text-sm text-mute">Stok saat ini <b>{{ $item->quantity }} {{ $item->unit }}</b>. Ubah jumlah lewat tombol <b>Barang masuk/keluar</b> di halaman barang agar riwayatnya tercatat.</p>
        @endif

        {{-- 3. Detail lain disembunyikan agar form tetap singkat --}}
        <div x-data="{ open: {{ $errors->hasAny(['unit','min_stock','condition','notes']) || $editing ? 'true' : 'false' }} }">
            <button type="button" x-on:click="open = !open" class="text-sm font-semibold text-pine" x-text="open ? 'Sembunyikan detail lain' : 'Detail lain (satuan, stok minimum, kondisi, catatan)'"></button>
            <div x-show="open" x-cloak x-transition class="mt-3 space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="unit" class="mb-1 block text-sm font-medium">Satuan</label>
                        <input id="unit" name="unit" x-model="unit" value="{{ old('unit', $item->unit) }}" required maxlength="20" class="w-full rounded-xl border border-line bg-white px-4 py-3">
                    </div>
                    <div>
                        <label for="min_stock" class="mb-1 block text-sm font-medium">Ingatkan jika sisa ≤</label>
                        <input id="min_stock" name="min_stock" type="number" min="0" inputmode="numeric" value="{{ old('min_stock', $item->min_stock) }}" required class="w-full rounded-xl border border-line bg-white px-4 py-3">
                    </div>
                </div>
                <fieldset>
                    <legend class="mb-1 text-sm font-medium">Kondisi</legend>
                    <div class="flex gap-2">
                        @foreach(['baik' => 'Baik', 'rusak' => 'Rusak', 'hilang' => 'Hilang'] as $v => $label)
                            <label class="flex-1"><input type="radio" name="condition" value="{{ $v }}" class="peer sr-only" @checked(old('condition', $item->condition) === $v)>
                                <span class="block cursor-pointer rounded-xl border border-line bg-white py-2.5 text-center peer-checked:border-pine peer-checked:bg-mint peer-checked:font-semibold peer-focus-visible:ring-2 peer-focus-visible:ring-pine">{{ $label }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
                <div>
                    <label for="notes" class="mb-1 block text-sm font-medium">Catatan <span class="font-normal text-mute">(disimpan terenkripsi)</span></label>
                    <textarea id="notes" name="notes" rows="3" maxlength="2000" class="w-full rounded-xl border border-line bg-white px-4 py-3">{{ old('notes', $item->notes) }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex gap-3">
            <a href="{{ $editing ? route('items.show', $item) : route('items.index') }}" class="rounded-xl border border-line bg-white px-5 py-3.5 font-medium">Batal</a>
            <button data-press class="flex-1 rounded-xl bg-pine px-5 py-3.5 text-base font-semibold text-white hover:bg-pine-dark" x-bind:disabled="saving">
                <span x-show="!saving">Simpan barang</span><span x-show="saving" x-cloak>Menyimpan…</span>
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
function itemForm(cfg) {
    return {
        preview: cfg.preview, busy: false, saving: false, aiNote: '',
        name: @js(old('name', $item->name)), category: @js((string) old('category_id', $item->category_id)),
        unit: @js(old('unit', $item->unit)), qty: {{ (int) old('quantity', $item->quantity) }},

        // Kecilkan foto di browser (maks 1280px) → unggah lebih cepat, hemat kuota & kuota Cloudinary
        async compress(file) {
            try {
                const bmp = await createImageBitmap(file);
                const scale = Math.min(1, 1280 / Math.max(bmp.width, bmp.height));
                const c = document.createElement('canvas');
                c.width = Math.round(bmp.width * scale); c.height = Math.round(bmp.height * scale);
                c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
                const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', 0.82));
                return blob && blob.size < file.size ? new File([blob], 'foto.jpg', { type: 'image/jpeg' }) : file;
            } catch (e) { return file; }
        },

        async picked(e) {
            let file = e.target.files[0];
            if (!file) return;
            file = await this.compress(file);
            const dt = new DataTransfer(); dt.items.add(file); this.$refs.photo.files = dt.files;
            this.preview = URL.createObjectURL(file);
            if (!cfg.ai || this.name) return;

            this.busy = true; this.aiNote = '';
            try {
                const fd = new FormData(); fd.append('photo', file);
                const r = await fetch(cfg.analyzeUrl, { method: 'POST', body: fd, headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' } });
                const d = await r.json();
                if (d.ok) {
                    this.name = d.name; if (d.unit) this.unit = d.unit; if (d.category_id) this.category = String(d.category_id);
                    this.aiNote = 'Terisi otomatis dari foto. Periksa lagi sebelum menyimpan.';
                }
            } catch (err) { /* abaikan: pengguna tetap bisa mengisi manual */ }
            this.busy = false;
        },
    };
}
</script>
@endpush
