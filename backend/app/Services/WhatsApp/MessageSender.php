<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MessageSender
{
    /**
     * Send a text message.
     */
    public function sendText(string $to, string $text): array
    {
        return $this->send([
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'text',
            'text' => ['body' => $text],
        ]);
    }

    /**
     * Send a template message.
     */
    public function sendTemplate(string $to, string $templateName, array $params = []): array
    {
        $components = [];
        if (!empty($params)) {
            $components[] = [
                'type' => 'body',
                'parameters' => array_map(
                    fn($p) => ['type' => 'text', 'text' => $p],
                    $params
                ),
            ];
        }

        return $this->send([
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => $templateName,
                'language' => ['code' => 'it'],
                'components' => $components,
            ],
        ]);
    }

    /**
     * Send a video message using a media ID (already uploaded).
     */
    public function sendVideo(string $to, string $mediaId, ?string $caption = null): array
    {
        $video = ['id' => $mediaId];
        if ($caption) {
            $video['caption'] = $caption;
        }

        return $this->send([
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'video',
            'video' => $video,
        ]);
    }

    /**
     * Upload a media file to Meta and return the media_id.
     * The media_id can then be used to send messages.
     */
    public function uploadMedia(string $filePath, string $mimeType): ?string
    {
        $url = $this->buildUrl('media');

        $response = Http::withToken(config('whatsapp.access_token'))
            ->timeout(30)
            ->attach('file', file_get_contents($filePath), basename($filePath), ['Content-Type' => $mimeType])
            ->post($url, [
                'messaging_product' => 'whatsapp',
                'type' => $mimeType,
            ]);

        if ($response->failed()) {
            Log::error('WhatsApp media upload failed', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);
            return null;
        }

        return $response->json('id');
    }

    /**
     * Send interactive message with reply buttons (max 3 buttons).
     *
     * @param array $buttons [['id' => 'btn_1', 'title' => 'Option 1'], ...]
     */
    public function sendButtons(string $to, string $body, array $buttons, ?string $header = null, ?string $footer = null): array
    {
        $buttonRows = array_map(fn($b) => [
            'type' => 'reply',
            'reply' => ['id' => $b['id'], 'title' => mb_substr($b['title'], 0, 20)],
        ], array_slice($buttons, 0, 3));

        $interactive = [
            'type' => 'button',
            'body' => ['text' => $body],
            'action' => ['buttons' => $buttonRows],
        ];

        if ($header) {
            $interactive['header'] = ['type' => 'text', 'text' => $header];
        }
        if ($footer) {
            $interactive['footer'] = ['text' => $footer];
        }

        return $this->send([
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'interactive',
            'interactive' => $interactive,
        ]);
    }

    /**
     * Send interactive list message (max 10 items per section).
     *
     * @param array $rows [['id' => 'row_1', 'title' => 'Item', 'description' => '...'], ...]
     */
    public function sendList(string $to, string $body, string $buttonText, array $rows, ?string $header = null, ?string $footer = null, ?string $sectionTitle = null): array
    {
        $listRows = array_map(fn($r) => [
            'id' => $r['id'],
            'title' => mb_substr($r['title'], 0, 24),
            'description' => mb_substr($r['description'] ?? '', 0, 72),
        ], array_slice($rows, 0, 10));

        $interactive = [
            'type' => 'list',
            'body' => ['text' => $body],
            'action' => [
                'button' => mb_substr($buttonText, 0, 20),
                'sections' => [[
                    'title' => $sectionTitle ?? 'Opzioni',
                    'rows' => $listRows,
                ]],
            ],
        ];

        if ($header) {
            $interactive['header'] = ['type' => 'text', 'text' => $header];
        }
        if ($footer) {
            $interactive['footer'] = ['text' => $footer];
        }

        return $this->send([
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'interactive',
            'interactive' => $interactive,
        ]);
    }

    /**
     * Mark a message as read.
     */
    public function markAsRead(string $messageId): void
    {
        $this->send([
            'messaging_product' => 'whatsapp',
            'status' => 'read',
            'message_id' => $messageId,
        ]);
    }

    private function send(array $data): array
    {
        $url = $this->buildUrl('messages');

        $response = Http::withToken(config('whatsapp.access_token'))
            ->timeout(15)
            ->post($url, $data);

        if ($response->failed()) {
            Log::error('WhatsApp API error', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);
        }

        return $response->json() ?? [];
    }

    private function buildUrl(string $endpoint): string
    {
        $version = config('whatsapp.api_version');
        $phoneId = config('whatsapp.phone_number_id');
        return config('whatsapp.base_url') . "/{$version}/{$phoneId}/{$endpoint}";
    }
}
