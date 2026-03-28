<?php

namespace App\Services;

use App\Models\Analysis;
use App\Models\AnalysisMessage;
use App\Services\AI\ChatParserService;
use App\Services\AI\SignalExtractorService;
use App\Services\AI\RiskScorerService;
use App\Services\AI\ResponseService;
use Illuminate\Support\Facades\Log;

class AnalysisService
{
    public function __construct(
        private ChatParserService $parser,
        private SignalExtractorService $extractor,
        private RiskScorerService $scorer,
        private ResponseService $response,
        private EncryptionService $encryption,
    ) {}

    /**
     * Run the full analysis pipeline on a chat text.
     *
     * @return array{analysis: Analysis, whatsapp_response: string}
     */
    public function analyze(Analysis $analysis, string $chatText): array
    {
        $analysis->update(['status' => 'processing', 'started_at' => now()]);

        try {
            // 1. Parse WhatsApp chat
            $messages = $this->parser->parse($chatText);

            if (empty($messages)) {
                $analysis->update([
                    'status' => 'failed',
                    'error_message' => 'Nessun messaggio trovato nel file. Verifica che sia un export WhatsApp valido.',
                    'completed_at' => now(),
                ]);
                return [
                    'analysis' => $analysis,
                    'whatsapp_response' => 'Non sono riuscito a leggere messaggi dal file inviato. Assicurati di esportare la chat da WhatsApp nel formato testo (.txt).',
                ];
            }

            // 2. Save parsed messages (encrypted source)
            $analysis->update([
                'source_text_encrypted' => $this->encryption->encrypt($chatText),
                'message_count' => count($messages),
                'date_range' => $this->parser->getDateRange($messages),
            ]);

            // 3. Save individual messages for reference
            foreach ($messages as $msg) {
                AnalysisMessage::create([
                    'analysis_id' => $analysis->id,
                    'sender' => $msg['sender'],
                    'message' => $msg['text'],
                    'sent_at' => $msg['timestamp'],
                ]);
            }

            // 4. Extract signals via LLM
            $signals = $this->extractor->extract($messages);

            // 5. Calculate risk score
            $scoringResult = $this->scorer->score($signals);

            // 6. Update analysis with results
            $analysis->update([
                'status' => 'completed',
                'risk_score' => $scoringResult['score'],
                'risk_level' => $scoringResult['risk_level'],
                'risk_details' => $scoringResult,
                'summary_encrypted' => $this->encryption->encrypt(
                    json_encode($scoringResult['matched_patterns'], JSON_UNESCAPED_UNICODE)
                ),
                'completed_at' => now(),
            ]);

            // 7. Update analysis messages with risk flags from signals
            foreach ($signals as $signal) {
                if (isset($signal['message_index'])) {
                    $analysisMsg = $analysis->analysisMessages()
                        ->skip($signal['message_index'])
                        ->first();

                    if ($analysisMsg) {
                        $flags = $analysisMsg->risk_flags ?? [];
                        $flags[] = [
                            'type' => $signal['pattern_id'],
                            'confidence' => $signal['confidence'],
                        ];
                        $analysisMsg->update(['risk_flags' => $flags]);
                    }
                }
            }

            // 8. Generate WhatsApp response
            $whatsappResponse = $this->response->generate($scoringResult);

            return [
                'analysis' => $analysis->fresh(),
                'whatsapp_response' => $whatsappResponse,
            ];

        } catch (\Throwable $e) {
            Log::error('Analysis failed', [
                'analysis_id' => $analysis->id,
                'error' => $e->getMessage(),
            ]);

            $analysis->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);

            return [
                'analysis' => $analysis,
                'whatsapp_response' => "Si e' verificato un errore durante l'analisi. Riprova piu' tardi.",
            ];
        }
    }
}
