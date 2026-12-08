<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::syncFromConfig();
        $admin = User::where('role', 'admin')->first();
        $staf = User::where('role', 'staf')->first() ?? $admin;

        $cat = collect(['Alat tulis', 'Kebersihan', 'Elektronik', 'Pantry', 'Perabot', 'Perlengkapan umum'])
            ->mapWithKeys(fn ($n) => [$n => Category::firstOrCreate(['name' => $n])->id]);
        $loc = collect(['Gudang utama', 'Lemari pantry', 'Ruang rapat', 'Lantai 2'])
            ->mapWithKeys(fn ($n) => [$n => Location::firstOrCreate(['name' => $n])->id]);

        if (! config('app.seed_demo', true) || Item::exists()) {
            return; // seeder aman dijalankan ulang
        }

        // [nama, kategori, lokasi, stok, minimum, satuan, kondisi, catatan]
        $rows = [
            ['Kertas A4 80 gram', 'Alat tulis', 'Gudang utama', 24, 10, 'rim', 'baik', 'Merek Sinar Dunia, pesan ulang lewat vendor langganan.'],
            ['Pulpen hitam', 'Alat tulis', 'Gudang utama', 6, 12, 'box', 'baik', null],
            ['Spidol whiteboard', 'Alat tulis', 'Ruang rapat', 14, 6, 'pcs', 'baik', null],
            ['Stapler besar', 'Alat tulis', 'Gudang utama', 5, 2, 'pcs', 'baik', null],
            ['Cairan pel lantai', 'Kebersihan', 'Gudang utama', 3, 4, 'botol', 'baik', null],
            ['Tisu toilet', 'Kebersihan', 'Gudang utama', 40, 20, 'roll', 'baik', null],
            ['Sabun cuci tangan', 'Kebersihan', 'Lantai 2', 2, 5, 'botol', 'baik', null],
            ['Kabel HDMI 3 meter', 'Elektronik', 'Ruang rapat', 3, 1, 'pcs', 'baik', null],
            ['Baterai AA', 'Elektronik', 'Gudang utama', 18, 8, 'pcs', 'baik', null],
            ['Proyektor portabel', 'Elektronik', 'Ruang rapat', 1, 1, 'unit', 'rusak', 'Lensa buram, menunggu servis. Garansi sampai 2027.'],
            ['Kopi sachet', 'Pantry', 'Lemari pantry', 120, 50, 'sachet', 'baik', null],
            ['Gula pasir 1 kg', 'Pantry', 'Lemari pantry', 4, 3, 'pak', 'baik', null],
            ['Gelas kaca', 'Pantry', 'Lemari pantry', 30, 15, 'pcs', 'baik', null],
            ['Kursi lipat', 'Perabot', 'Gudang utama', 12, 4, 'unit', 'baik', null],
            ['Troli barang', 'Perabot', 'Gudang utama', 1, 1, 'unit', 'baik', null],
            ['Kotak P3K', 'Perlengkapan umum', 'Lantai 2', 2, 2, 'kotak', 'baik', 'Periksa tanggal kedaluwarsa isi tiap 6 bulan.'],
        ];

        foreach ($rows as $n => [$name, $c, $l, $qty, $min, $unit, $cond, $notes]) {
            $item = Item::create([
                'code' => 'RT-'.str_pad((string) ($n + 1), 5, '0', STR_PAD_LEFT), 'name' => $name,
                'category_id' => $cat[$c], 'location_id' => $loc[$l], 'quantity' => $qty, 'min_stock' => $min,
                'unit' => $unit, 'condition' => $cond, 'notes' => $notes, 'created_by' => $admin?->id,
            ]);
            StockMovement::create(['item_id' => $item->id, 'type' => 'in', 'qty' => $qty, 'balance_after' => $qty, 'note' => 'Stok awal', 'user_id' => $admin?->id]);
        }

        // Beberapa aktivitas contoh agar dashboard tidak kosong
        foreach ([['Kertas A4 80 gram', 'out', 2, 'Diambil Divisi Keuangan'], ['Kopi sachet', 'out', 10, 'Pantry lantai 2'], ['Baterai AA', 'in', 8, 'Pembelian bulanan']] as [$name, $type, $q, $note]) {
            $item = Item::where('name', $name)->first();
            $balance = $item->quantity + ($type === 'in' ? $q : -$q);
            $item->update(['quantity' => $balance]);
            StockMovement::create(['item_id' => $item->id, 'type' => $type, 'qty' => $q, 'balance_after' => $balance, 'note' => $note, 'user_id' => $staf?->id]);
        }
    }
}
