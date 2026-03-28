<?php

namespace App\Jobs;

use App\Models\Report;
use App\Services\WhatsApp\MessageSender;
use App\Services\EncryptionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 30;

    public function __construct(
        private int $reportId,
        private string $contactPhone,  // passed in memory only
    ) {}

    public function handle(MessageSender $sender): void
    {
        $report = Report::find($this->reportId);
        if (!$report) return;

        $text = $report->content['text'] ?? 'Report non disponibile.';
        $result = $sender->sendText($this->contactPhone, $text);

        $messageId = $result['messages'][0]['id'] ?? null;

        $report->update([
            'status' => 'sent',
            'sent_at' => now(),
            'whatsapp_message_id' => $messageId,
        ]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendReport job failed', [
            'report_id' => $this->reportId,
            'error' => $e->getMessage(),
        ]);

        $report = Report::find($this->reportId);
        if ($report) {
            $report->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
