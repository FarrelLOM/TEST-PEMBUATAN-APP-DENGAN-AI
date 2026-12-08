<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MovementController extends Controller
{
    public function store(Request $request, Item $item)
    {
        $data = $request->validate([
            'type' => ['required', 'in:in,out'],
            'qty' => ['required', 'integer', 'min:1', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ], ['qty.min' => 'Jumlah minimal 1.']);

        // Transaksi + kunci baris: dua petugas menekan tombol bersamaan tidak membuat stok salah hitung
        DB::transaction(function () use ($item, $data, $request) {
            $locked = Item::whereKey($item->id)->lockForUpdate()->firstOrFail();
            $delta = $data['type'] === 'in' ? $data['qty'] : -$data['qty'];
            $balance = $locked->quantity + $delta;

            if ($balance < 0) {
                throw ValidationException::withMessages([
                    'qty' => "Stok tidak cukup. Sisa saat ini {$locked->quantity} {$locked->unit}.",
                ]);
            }

            $locked->update(['quantity' => $balance]);
            StockMovement::create([
                'item_id' => $locked->id, 'type' => $data['type'], 'qty' => $data['qty'],
                'balance_after' => $balance, 'note' => $data['note'] ?? null, 'user_id' => $request->user()->id,
            ]);
        });

        return back()->with('ok', $data['type'] === 'in' ? 'Barang masuk tercatat.' : 'Barang keluar tercatat.');
    }
}
