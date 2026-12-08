<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien Cloudinary ringan (signed upload) tanpa paket tambahan.
 * Rahasia API hanya dipakai di server; browser tidak pernah melihatnya.
 */
class CloudinaryService
{
    public function enabled(): bool
    {
        return filled(config('services.cloudinary.cloud_name'))
            && filled(config('services.cloudinary.api_key'))
            && filled(config('services.cloudinary.api_secret'));
    }

    /** @return array{url: string, public_id: string} */
    public function upload(UploadedFile $file): array
    {
        $params = [
            'folder' => config('services.cloudinary.folder'),
            'timestamp' => time(),
        ];

        $res = Http::timeout(30)->retry(2, 300)
            ->attach('file', $file->get(), $file->getClientOriginalName())
            ->post($this->endpoint('image/upload'), $params + [
                'api_key' => config('services.cloudinary.api_key'),
                'signature' => $this->sign($params),
            ]);

        if ($res->failed() || ! $res->json('secure_url')) {
            throw new RuntimeException('Upload ke Cloudinary gagal: '.($res->json('error.message') ?? $res->status()));
        }

        return ['url' => $res->json('secure_url'), 'public_id' => $res->json('public_id')];
    }

    public function delete(?string $publicId): void
    {
        if (! $publicId || ! $this->enabled()) {
            return;
        }

        $params = ['public_id' => $publicId, 'timestamp' => time()];

        Http::timeout(15)->asForm()->post($this->endpoint('image/destroy'), $params + [
            'api_key' => config('services.cloudinary.api_key'),
            'signature' => $this->sign($params),
        ]);
    }

    private function sign(array $params): string
    {
        ksort($params);
        $str = collect($params)->map(fn ($v, $k) => "{$k}={$v}")->implode('&');

        return sha1($str.config('services.cloudinary.api_secret'));
    }

    private function endpoint(string $path): string
    {
        return 'https://api.cloudinary.com/v1_1/'.config('services.cloudinary.cloud_name').'/'.$path;
    }
}
