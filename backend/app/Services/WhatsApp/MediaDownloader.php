<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MediaDownloader
{
    /**
     * Download a media file from WhatsApp and return its contents.
     *
     * @return string|null The file contents, or null on failure
     */
    public function download(string $mediaId): ?string
    {
        // Step 1: Get media URL
        $metaUrl = config('whatsapp.base_url') . '/' . config('whatsapp.api_version') . '/' . $mediaId;

        $urlResponse = Http::withToken(config('whatsapp.access_token'))
            ->timeout(10)
            ->get($metaUrl);

        if ($urlResponse->failed()) {
            Log::error('WhatsApp media URL fetch failed', [
                'media_id' => $mediaId,
                'status' => $urlResponse->status(),
            ]);
            return null;
        }

        $mediaUrl = $urlResponse->json('url');
        if (!$mediaUrl) {
            Log::error('WhatsApp media URL not found in response', ['media_id' => $mediaId]);
            return null;
        }

        // Step 2: Download the actual file
        $fileResponse = Http::withToken(config('whatsapp.access_token'))
            ->timeout(30)
            ->get($mediaUrl);

        if ($fileResponse->failed()) {
            Log::error('WhatsApp media download failed', [
                'media_id' => $mediaId,
                'status' => $fileResponse->status(),
            ]);
            return null;
        }

        return $fileResponse->body();
    }
}
