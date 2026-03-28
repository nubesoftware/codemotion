<?php

namespace App\Services\AI;

class FollowUpService
{
    public function __construct(
        private SeedKitLoader $seedKit,
        private OpenAIClient $openai,
    ) {}

    /**
     * Answer a follow-up question about an analysis.
     *
     * @param array $analysisResult The scoring result from RiskScorerService
     * @param string $question The user's question
     * @param array $history Previous follow-up conversation [{role, content}]
     * @return string The response text
     */
    public function answer(array $analysisResult, string $question, array $history = []): string
    {
        $disallowed = $this->seedKit->getDisallowedOutputs();

        $messages = [
            ['role' => 'system', 'content' => $this->buildSystemPrompt($analysisResult, $disallowed)],
        ];

        foreach ($history as $msg) {
            $messages[] = ['role' => $msg['role'], 'content' => $msg['content']];
        }

        $messages[] = ['role' => 'user', 'content' => $question];

        return $this->openai->chat($messages);
    }

    private function buildSystemPrompt(array $analysisResult, array $disallowed): string
    {
        $analysisJson = json_encode($analysisResult, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        $disallowedJson = json_encode($disallowed, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        return <<<PROMPT
Sei un assistente specializzato nell'analisi di conversazioni per identificare segnali di rischio relazionale.

L'utente ti ha inviato una chat WhatsApp che e' stata analizzata. Ecco il risultato dell'analisi:

{$analysisJson}

L'utente ora ti fara' domande sull'analisi. Rispondi in modo:
- Chiaro e comprensibile
- Empatico ma non allarmista
- Basato SOLO sui dati dell'analisi
- In italiano

REGOLE TASSATIVE - NON devi MAI:
{$disallowedJson}

ULTERIORI REGOLE:
- Non fare diagnosi ("sei vittima di..."). Usa "i segnali suggeriscono..."
- Non dare verdetti assoluti sul partner
- Non minimizzare se ci sono segnali multipli
- Non colpevolizzare l'utente
- Non suggerire confronti diretti se il rischio e' alto/critico
- Se il rischio e' alto/critico, ricorda i numeri utili: 1522 (antiviolenza) e 112 (emergenza)
- Rispondi in modo conciso, adatto alla lettura su WhatsApp (messaggi brevi)
PROMPT;
    }
}
