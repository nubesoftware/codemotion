<?php

namespace App\Http\Controllers;

use App\Services\ConversationManager;
use App\Services\WhatsApp\WebhookProcessor;
use App\Services\WhatsApp\MessageSender;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function __construct(
        private WebhookProcessor $processor,
        private ConversationManager $conversationManager,
        private MessageSender $sender,
    ) {}

    /**
     * GET /webhook - Meta webhook verification handshake
     */
    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        if ($mode === 'subscribe' && $token === config('whatsapp.verify_token')) {
            Log::info('Webhook verified');
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    /**
     * POST /webhook - Receive incoming messages from Meta
     */
    public function receive(Request $request): Response
    {
        $payload = $request->all();

        // Process messages
        $messages = $this->processor->extractMessages($payload);
        foreach ($messages as $message) {
            try {
                // Mark as read
                if (!empty($message['id'])) {
                    $this->sender->markAsRead($message['id']);
                }

                // Handle message
                $this->conversationManager->handleMessage($message['from'], $message);
            } catch (\Throwable $e) {
                Log::error('Error processing webhook message', [
                    'from' => $message['from'] ?? 'unknown',
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
            }
        }

        // Process status updates (delivery/read receipts)
        $statuses = $this->processor->extractStatuses($payload);
        foreach ($statuses as $status) {
            $this->handleStatusUpdate($status);
        }

        // Always return 200 to Meta
        return response('OK', 200);
    }

    private function handleStatusUpdate(array $status): void
    {
        if (empty($status['id'])) return;

        $report = Report::where('whatsapp_message_id', $status['id'])->first();
        if (!$report) return;

        match ($status['status']) {
            'sent' => $report->update(['status' => 'sent', 'sent_at' => $status['timestamp']]),
            'delivered' => $report->update(['status' => 'delivered', 'delivered_at' => $status['timestamp']]),
            'read' => $report->update(['status' => 'read', 'read_at' => $status['timestamp']]),
            'failed' => $report->update(['status' => 'failed', 'error_message' => 'Delivery failed']),
            default => null,
        };
    }
}
