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
