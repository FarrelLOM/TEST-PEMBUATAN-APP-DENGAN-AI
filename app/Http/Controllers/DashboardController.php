<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function index()
    {
        // Agregat dihitung sekali lalu di-cache 5 menit (dibuang otomatis saat data berubah)
        $stats = Cache::remember('dashboard.stats', 300, fn () => [
            'items' => Item::count(),
            'units' => (int) Item::sum('quantity'),
            'low' => Item::whereColumn('quantity', '<=', 'min_stock')->count(),
            'damaged' => Item::where('condition', '!=', 'baik')->count(),
            'byCategory' => Item::query()
                ->leftJoin('categories', 'categories.id', '=', 'items.category_id')
                ->selectRaw("coalesce(categories.name, 'Tanpa kategori') as label, count(*) as total")
                ->groupBy('label')->orderByDesc('total')->limit(6)->get()->toArray(),
        ]);

        return view('dashboard', [
            'stats' => $stats,
            'lowItems' => Item::with('location')->whereColumn('quantity', '<=', 'min_stock')
                ->orderBy('quantity')->limit(5)->get(),
            'movements' => StockMovement::with(['item:id,name', 'user:id,name'])->latest()->limit(6)->get(),
        ]);
    }
}
