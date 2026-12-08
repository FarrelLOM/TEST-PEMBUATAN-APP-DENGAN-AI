<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Location;
use App\Models\StockMovement;
use App\Services\CloudinaryService;
use App\Services\VisionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class ItemController extends Controller
{
    public function __construct(private CloudinaryService $cloud, private VisionService $vision) {}

    public function index(Request $request)
    {
        $items = Item::with(['category:id,name', 'location:id,name'])
            ->filter($request->only('q', 'category', 'location', 'low'))
            ->latest()->paginate(12)->withQueryString();

        return view('items.index', [
            'items' => $items,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'locations' => Location::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create()
    {
        return view('items.form', $this->formData(new Item(['quantity' => 1, 'min_stock' => 1, 'unit' => 'pcs', 'condition' => 'baik'])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $notice = null;
        if ($request->hasFile('photo')) {
            [$data, $notice] = $this->withPhoto($data, $request);
        }
        unset($data['photo']);

        $item = DB::transaction(function () use ($data, $request) {
            $item = Item::createWithGeneratedCode($data + ['created_by' => $request->user()->id]);

            if ($item->quantity > 0) {
                StockMovement::create([
                    'item_id' => $item->id, 'type' => 'in', 'qty' => $item->quantity,
                    'balance_after' => $item->quantity, 'note' => 'Stok awal', 'user_id' => $request->user()->id,
                ]);
            }

            return $item;
        });

        return redirect()->route('items.show', $item)->with('ok', "“{$item->name}” berhasil disimpan.")
            ->with('warn', $notice);
    }

    public function show(Item $item)
    {
        $item->load(['category', 'location']);

        return view('items.show', [
            'item' => $item,
            'movements' => $item->movements()->with('user:id,name')->limit(15)->get(),
        ]);
    }

    public function edit(Item $item)
    {
        return view('items.form', $this->formData($item));
    }

    public function update(Request $request, Item $item)
    {
        $data = $this->validated($request);
        $oldPublicId = null;
        $notice = null;

        if ($request->hasFile('photo')) {
            $oldPublicId = $item->photo_public_id;
            [$data, $notice] = $this->withPhoto($data, $request);
        }
        unset($data['photo']);

        // Stok hanya diubah lewat "Barang masuk/keluar" agar riwayatnya selalu tercatat
        unset($data['quantity']);
        $item->update($data);

        if ($oldPublicId && $item->photo_public_id !== $oldPublicId) {
            $this->cloud->delete($oldPublicId);
        }

        return redirect()->route('items.show', $item)->with('ok', 'Perubahan tersimpan.')->with('warn', $notice);
    }

    public function destroy(Item $item)
    {
        abort_unless(auth()->user()->isAdmin(), 403, 'Hanya admin yang boleh menghapus barang.');

        $this->cloud->delete($item->photo_public_id);
        $item->delete();

        return redirect()->route('items.index')->with('ok', 'Barang dihapus.');
    }

    /** Ekspor CSV streaming (hemat memori walau datanya ribuan baris), terbuka langsung di Excel. */
    public function export(Request $request)
    {
        $query = Item::with(['category:id,name', 'location:id,name'])
            ->filter($request->only('q', 'category', 'location', 'low'));

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode', 'Nama', 'Kategori', 'Lokasi', 'Stok', 'Satuan', 'Stok minimum', 'Kondisi', 'Catatan', 'Foto']);
            $query->lazyById(500)->each(fn (Item $i) => fputcsv($out, [
                $this->csvText($i->code), $this->csvText($i->name), $this->csvText($i->category?->name),
                $this->csvText($i->location?->name), $i->quantity, $this->csvText($i->unit),
                $i->min_stock, $this->csvText($i->condition), $this->csvText($i->notes),
                $this->csvText($i->photo_url),
            ]));
            fclose($out);
        }, 'inventaris-rt-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Dipanggil form saat foto dipilih: usulkan nama & kategori. Selalu aman gagal. */
    public function analyze(Request $request)
    {
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);

        $names = Category::orderBy('name')->pluck('name')->all();
        $result = $this->vision->describe($request->file('photo'), $names);

        if (! $result) {
            return response()->json(['ok' => false]);
        }

        $category = Category::where('name', $result['category'] ?? '')->value('id');

        return response()->json([
            'ok' => true,
            'name' => mb_substr((string) $result['name'], 0, 150),
            'unit' => mb_substr((string) ($result['unit'] ?? 'pcs'), 0, 20),
            'category_id' => $category,
        ]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['nullable', Rule::exists('categories', 'id')],
            'location_id' => ['nullable', Rule::exists('locations', 'id')],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'min_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'unit' => ['required', 'string', 'max:20'],
            'condition' => ['required', Rule::in(['baik', 'rusak', 'hilang'])],
            'notes' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'name.required' => 'Nama barang wajib diisi.',
            'photo.image' => 'File harus berupa gambar (JPG, PNG, atau WEBP).',
            'photo.max' => 'Ukuran foto maksimal 4 MB.',
        ]);
    }

    /** @return array{0: array, 1: ?string} */
    private function withPhoto(array $data, Request $request): array
    {
        if (! $this->cloud->enabled()) {
            return [$data, 'Foto tidak diunggah karena kunci Cloudinary belum diisi di .env.'];
        }

        try {
            $up = $this->cloud->upload($request->file('photo'));

            return [$data + ['photo_url' => $up['url'], 'photo_public_id' => $up['public_id']], null];
        } catch (Throwable $e) {
            report($e);

            return [$data, 'Data tersimpan, tetapi foto gagal diunggah. Coba unggah ulang lewat Ubah.'];
        }
    }

    private function formData(Item $item): array
    {
        return [
            'item' => $item,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'locations' => Location::orderBy('name')->get(['id', 'name']),
            'aiEnabled' => $this->vision->enabled(),
        ];
    }

    private function csvText(?string $value): ?string
    {
        return $value !== null && preg_match('/^[\t\r\n ]*[=+\-@]/', $value) === 1
            ? "'".$value
            : $value;
    }
}
