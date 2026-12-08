<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Mengisi nama/kategori barang otomatis dari foto (opsional).
 * Penyedia dipilih lewat AI_PROVIDER: azure_openai (default) | anthropic | none.
 * Gagal apa pun = kembalikan null, form tetap bisa diisi manual.
 */
class VisionService
{
    public function enabled(): bool
    {
        return match (config('services.ai.provider')) {
            'azure_openai' => filled(config('services.azure_openai.endpoint'))
                && filled(config('services.azure_openai.key'))
                && filled(config('services.azure_openai.deployment')),
            'anthropic' => filled(config('services.anthropic.key')),
            default => false,
        };
    }

    /** @param  list<string>  $categories */
    public function describe(UploadedFile $photo, array $categories): ?array
    {
        if (! $this->enabled()) {
            return null;
        }

        $prompt = 'Ini foto barang inventaris kantor/rumah tangga. Balas HANYA JSON valid tanpa markdown: '
            .'{"name":"nama barang singkat dalam Bahasa Indonesia","category":"pilih satu dari daftar ini: '
            .implode(', ', $categories).'","unit":"satuan, mis. pcs/unit/box/botol"}';

        try {
            $text = match (config('services.ai.provider')) {
                'azure_openai' => $this->viaAzureOpenAi($photo, $prompt),
                'anthropic' => $this->viaAnthropic($photo, $prompt),
            };

            $text = trim(preg_replace('/```(?:json)?|```/', '', (string) $text));
            $data = json_decode($text, true);

            return is_array($data) && isset($data['name']) ? $data : null;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    private function viaAzureOpenAi(UploadedFile $photo, string $prompt): ?string
    {
        $c = config('services.azure_openai');
        $url = rtrim($c['endpoint'], '/')."/openai/deployments/{$c['deployment']}/chat/completions?api-version={$c['api_version']}";

        $res = Http::timeout(25)->withHeaders(['api-key' => $c['key']])->post($url, [
            'messages' => [[
                'role' => 'user',
                'content' => [
                    ['type' => 'text', 'text' => $prompt],
                    // detail=low: gambar dihitung ±85 token saja, hemat kredit Azure
                    ['type' => 'image_url', 'image_url' => [
                        'url' => 'data:'.($photo->getMimeType() ?: 'image/jpeg').';base64,'.base64_encode($photo->get()),
                        'detail' => 'low',
                    ]],
                ],
            ]],
            'response_format' => ['type' => 'json_object'],
            'max_completion_tokens' => 200,
        ]);

        $this->logIfFailed($res);

        return $res->json('choices.0.message.content');
    }

    private function viaAnthropic(UploadedFile $photo, string $prompt): ?string
    {
        $res = Http::timeout(25)->withHeaders([
            'x-api-key' => config('services.anthropic.key'),
            'anthropic-version' => '2023-06-01',
        ])->post('https://api.anthropic.com/v1/messages', [
            'model' => config('services.anthropic.model'),
            'max_tokens' => 200,
            'messages' => [[
                'role' => 'user',
                'content' => [
                    ['type' => 'image', 'source' => [
                        'type' => 'base64',
                        'media_type' => $photo->getMimeType() ?: 'image/jpeg',
                        'data' => base64_encode($photo->get()),
                    ]],
                    ['type' => 'text', 'text' => $prompt],
                ],
            ]],
        ]);

        $this->logIfFailed($res);

        return collect($res->json('content', []))->firstWhere('type', 'text')['text'] ?? null;
    }

    private function logIfFailed(Response $res): void
    {
        if ($res->failed()) {
            logger()->warning('Layanan AI gagal', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 300)]);
        }
    }
}
