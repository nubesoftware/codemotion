<?php

namespace App\Jobs;

use App\Models\Analysis;
use App\Services\AnalysisService;
use App\Services\WhatsApp\MessageSender;
use App\Services\AnonymizationService;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessChatAnalysis implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 600; // 10 minuti per chat lunghe

    public function __construct(
        private int $analysisId,
        private string $chatText,
        private string $phone,  // passed in memory only, for sending response
    ) {}

    public function handle(AnalysisService $analysisService, MessageSender $sender): void
    {
        $analysis = Analysis::find($this->analysisId);
        if (!$analysis) {
            Log::error('Analysis not found', ['id' => $this->analysisId]);
            return;
        }

        // Run the full pipeline
        $result = $analysisService->analyze($analysis, $this->chatText);

        // Send the response back via WhatsApp
        $sender->sendText($this->phone, $result['whatsapp_response']);

        // Update conversation state to follow_up
        $conversation = $analysis->user->conversations()
            ->where('analysis_id', $analysis->id)
            ->first();

        if ($conversation) {
            $newState = $analysis->status === 'completed' ? 'follow_up' : 'idle';
            $conversation->update(['state' => $newState, 'last_message_at' => now()]);
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('ProcessChatAnalysis job failed', [
            'analysis_id' => $this->analysisId,
            'error' => $e->getMessage(),
        ]);

        $analysis = Analysis::find($this->analysisId);
        if ($analysis) {
            $analysis->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);
        }
    }
}
