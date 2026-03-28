<?php

namespace App\Services\AI;

use OpenAI;
use Illuminate\Support\Facades\Log;

class OpenAIClient
{
    private $client;

    public function __construct()
    {
        $this->client = OpenAI::client(config('safechat.openai.api_key'));
    }

    /**
     * Send a chat completion request to OpenAI with retry on rate limit.
     */
    public function chat(array $messages, ?string $responseFormat = null): string
    {
        $params = [
            'model' => config('safechat.openai.model'),
            'messages' => $messages,
        ];

        if ($responseFormat === 'json_object') {
            $params['response_format'] = ['type' => 'json_object'];
        }

        $maxRetries = 3;

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                $response = $this->client->chat()->create($params);
                return $response->choices[0]->message->content;
            } catch (\Exception $e) {
                $isRateLimit = str_contains($e->getMessage(), 'rate limit')
                    || str_contains($e->getMessage(), '429');

                if ($isRateLimit && $attempt < $maxRetries) {
                    $wait = $attempt * 5; // 5s, 10s
                    Log::warning("OpenAI rate limit, retry {$attempt}/{$maxRetries} in {$wait}s");
                    sleep($wait);
                    continue;
                }

                throw $e;
            }
        }
    }
}
