<?php

namespace App\Services\AI;

class SignalExtractorService
{
    public function __construct(
        private SeedKitLoader $seedKit,
        private OpenAIClient $openai,
    ) {}

    /**
     * Extract risk signals from parsed messages using LLM.
     *
     * @param array $messages Parsed messages from ChatParserService
     * @return array List of signals [{pattern_id, evidence, sender, confidence, message_index}]
     */
    private const MAX_MESSAGES = 200; // Limite messaggi da analizzare
    private const CHUNK_SIZE = 50;

    public function extract(array $messages): array
    {
        $patterns = $this->seedKit->getPatternReference();

        // Per chat molto lunghe, campiona inizio + mezzo + fine
        if (count($messages) > self::MAX_MESSAGES) {
            $messages = $this->sampleMessages($messages, self::MAX_MESSAGES);
        }

        $chunks = array_chunk($messages, self::CHUNK_SIZE);
        $allSignals = [];
        $offset = 0;

        foreach ($chunks as $index => $chunk) {
            // Rate limit: pausa tra le chiamate
            if ($index > 0) {
                sleep(3);
            }

            $chunkText = collect($chunk)
                ->map(fn($m, $i) => "[" . ($offset + $i) . "] [{$m['timestamp']}] {$m['sender']}: {$m['text']}")
                ->implode("\n");

            $response = $this->openai->chat([
                ['role' => 'system', 'content' => $this->getSystemPrompt()],
                ['role' => 'user', 'content' => json_encode([
                    'patterns' => $patterns,
                    'messages' => $chunkText,
                ], JSON_UNESCAPED_UNICODE)],
            ], responseFormat: 'json_object');

            $result = json_decode($response, true);
            if (isset($result['signals']) && is_array($result['signals'])) {
                array_push($allSignals, ...$result['signals']);
            }

            $offset += count($chunk);
        }

        return $allSignals;
    }

    private function getSystemPrompt(): string
    {
        return <<<'PROMPT'
Sei un analista specializzato nel riconoscimento di pattern di violenza domestica e abuso nelle conversazioni.

Ti verranno forniti:
1. Una lista di PATTERN con id, label, category, linguistic_markers, behavioral_markers, examples_positive, examples_negative, severity_base
2. Un blocco di MESSAGGI da una chat WhatsApp, ciascuno con un indice numerico

Il tuo compito:
- Analizza OGNI messaggio cercando corrispondenze con i pattern forniti
- Considera il CONTESTO: un singolo messaggio puo' non essere significativo, ma in combinazione con altri si'
- Valuta linguistic_markers e behavioral_markers
- Confronta con examples_positive (devono matchare) e examples_negative (NON devono matchare)
- Assegna una confidence tra 0.0 e 1.0

Rispondi SOLO con un JSON valido nel formato:
{
  "signals": [
    {
      "pattern_id": "CC_001",
      "evidence": "il testo esatto del messaggio rilevante",
      "sender": "nome del mittente",
      "confidence": 0.85,
      "message_index": 5
    }
  ]
}

Se non trovi nessun segnale, rispondi con: {"signals": []}

REGOLE:
- NON inventare pattern che non sono nella lista fornita
- NON segnalare messaggi normali come rischiosi
- Considera il contesto conversazionale
- Un messaggio puo' matchare piu' pattern
- Confidence >= 0.6 per includere un segnale
PROMPT;
    }

    /**
     * Sample messages from a long chat: first chunk + evenly distributed + last chunk.
     */
    private function sampleMessages(array $messages, int $limit): array
    {
        $total = count($messages);
        $firstBlock = (int) ($limit * 0.3);  // 30% dall'inizio
        $lastBlock = (int) ($limit * 0.3);   // 30% dalla fine
        $middleBlock = $limit - $firstBlock - $lastBlock; // 40% dal mezzo

        $sampled = [];

        // Inizio
        $sampled = array_merge($sampled, array_slice($messages, 0, $firstBlock));

        // Mezzo: distribuito uniformemente
        $middleStart = $firstBlock;
        $middleEnd = $total - $lastBlock;
        $middleRange = $middleEnd - $middleStart;
        if ($middleRange > 0 && $middleBlock > 0) {
            $step = max(1, (int) ($middleRange / $middleBlock));
            for ($i = $middleStart; $i < $middleEnd && count($sampled) < $firstBlock + $middleBlock; $i += $step) {
                $sampled[] = $messages[$i];
            }
        }

        // Fine
        $sampled = array_merge($sampled, array_slice($messages, -$lastBlock));

        return $sampled;
    }
}
