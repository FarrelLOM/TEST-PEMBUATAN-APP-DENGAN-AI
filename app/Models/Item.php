<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class Item extends Model
{
    protected $fillable = [
        'code', 'name', 'category_id', 'location_id', 'quantity', 'min_stock',
        'unit', 'condition', 'photo_url', 'photo_public_id', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'notes' => 'encrypted', // data sensitif dienkripsi AES-256 memakai APP_KEY
            'quantity' => 'integer',
            'min_stock' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Setiap perubahan data otomatis membuang cache ringkasan dashboard
        $flush = fn () => Cache::forget('dashboard.stats');
        static::saved($flush);
        static::deleted($flush);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class)->latest();
    }

    public function isLow(): bool
    {
        return $this->quantity <= $this->min_stock;
    }

    /** Thumbnail Cloudinary: f_auto,q_auto + crop kotak, jauh lebih ringan dari file asli. */
    public function thumb(int $size = 400): ?string
    {
        if (! $this->photo_url) {
            return null;
        }

        return str_replace('/upload/', "/upload/c_fill,w_{$size},h_{$size},f_auto,q_auto/", $this->photo_url);
    }

    public function scopeFilter(Builder $q, array $f): Builder
    {
        return $q
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$v}%")->orWhere('code', 'like', "%{$v}%")))
            ->when($f['category'] ?? null, fn ($q, $v) => $q->where('category_id', $v))
            ->when($f['location'] ?? null, fn ($q, $v) => $q->where('location_id', $v))
            ->when(($f['low'] ?? null) === '1', fn ($q) => $q->whereColumn('quantity', '<=', 'min_stock'));
    }

    public static function createWithGeneratedCode(array $attributes): static
    {
        $item = static::create($attributes + [
            'code' => 'RT-'.Str::upper(Str::random(17)),
        ]);

        $item->update([
            'code' => 'RT-'.str_pad((string) $item->id, 5, '0', STR_PAD_LEFT),
        ]);

        return $item;
    }
}
