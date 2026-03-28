<?php

namespace App\Services\AI;

use Carbon\Carbon;
use Illuminate\Support\Str;

class ChatParserService
{
    // Pattern: [DD/MM/YY, HH:MM:SS] Name: Message
    private const PATTERN_SHORT = '/^\[(\d{2}\/\d{2}\/\d{2}),\s(\d{2}:\d{2}:\d{2})\]\s([^:]+):\s(.+)$/';
    // Pattern: DD/MM/YYYY, HH:MM - Name: Message
    private const PATTERN_LONG = '/^(\d{2}\/\d{2}\/\d{4}),?\s(\d{2}:\d{2})\s-\s([^:]+):\s(.+)$/';

    private const SYSTEM_INDICATORS = [
        'I messaggi e le chiamate sono crittografati',
        'ha cambiato il codice di sicurezza',
        'ha creato questo gruppo',
        'ha aggiunto',
        'ha rimosso',
        'immagine omessa',
        'video omesso',
        'audio omesso',
        'sticker omesso',
        'documento omesso',
        'Posizione in tempo reale condivisa',
        'Questo messaggio è stato eliminato',
        'Hai eliminato questo messaggio',
    ];

    /**
     * Parse a WhatsApp chat export into structured messages.
     *
     * @return array<int, array{sender: string, text: string, timestamp: Carbon}>
     */
    public function parse(string $rawText): array
    {
        $messages = [];
        $lines = explode("\n", $rawText);

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') continue;

            $parsed = $this->parseLine($line);

            if ($parsed === null) {
                // Continuation line: append to previous message
                if (!empty($messages)) {
                    $messages[count($messages) - 1]['text'] .= "\n" . $line;
                }
                continue;
            }

            // Skip system messages
            if ($parsed['is_system']) continue;

            $messages[] = [
                'sender' => $parsed['sender'],
                'text' => $parsed['text'],
                'timestamp' => $parsed['timestamp'],
            ];
        }

        return $messages;
    }

    private function parseLine(string $line): ?array
    {
        // Try short format first [DD/MM/YY, HH:MM:SS]
        if (preg_match(self::PATTERN_SHORT, $line, $m)) {
            [, $date, $time, $sender, $text] = $m;
            try {
                $timestamp = Carbon::createFromFormat('d/m/y H:i:s', "$date $time");
            } catch (\Exception) {
                return null;
            }
        }
        // Try long format DD/MM/YYYY, HH:MM -
        elseif (preg_match(self::PATTERN_LONG, $line, $m)) {
            [, $date, $time, $sender, $text] = $m;
            try {
                $timestamp = Carbon::createFromFormat('d/m/Y H:i', "$date $time");
            } catch (\Exception) {
                return null;
            }
        }
        else {
            return null;
        }

        $sender = trim($sender);
        $text = trim($text);

        $isSystem = $sender === 'WhatsApp'
            || Str::contains($text, self::SYSTEM_INDICATORS);

        return [
            'sender' => $sender,
            'text' => $text,
            'timestamp' => $timestamp,
            'is_system' => $isSystem,
        ];
    }

    /**
     * Get list of unique senders from parsed messages.
     */
    public function getSenders(array $messages): array
    {
        return collect($messages)->pluck('sender')->unique()->values()->all();
    }

    /**
     * Get date range from parsed messages.
     */
    public function getDateRange(array $messages): array
    {
        if (empty($messages)) return ['from' => null, 'to' => null];

        return [
            'from' => $messages[0]['timestamp']->toDateString(),
            'to' => end($messages)['timestamp']->toDateString(),
        ];
    }
}
