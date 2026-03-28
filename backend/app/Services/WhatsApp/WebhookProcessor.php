<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Log;

class WebhookProcessor
{
    /**
     * Extract messages from a webhook payload.
     *
     * @return array List of extracted messages [{from, id, timestamp, type, text?, document?}]
     */
    public function extractMessages(array $payload): array
    {
        $messages = [];

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];

                foreach ($value['messages'] ?? [] as $msg) {
                    $extracted = [
                        'from' => $msg['from'] ?? '',
                        'id' => $msg['id'] ?? '',
                        'timestamp' => isset($msg['timestamp'])
                            ? \Carbon\Carbon::createFromTimestamp($msg['timestamp'])
                            : now(),
                        'type' => $msg['type'] ?? 'text',
                    ];

                    // Extract based on message type
                    switch ($extracted['type']) {
                        case 'text':
                            $extracted['text'] = $msg['text']['body'] ?? '';
                            break;
                        case 'document':
                            $extracted['document'] = [
                                'id' => $msg['document']['id'] ?? '',
                                'mime_type' => $msg['document']['mime_type'] ?? '',
                                'filename' => $msg['document']['filename'] ?? '',
                            ];
                            break;
                        case 'image':
                            $extracted['image'] = ['id' => $msg['image']['id'] ?? ''];
                            break;
                        case 'interactive':
                            // Button reply or list reply
                            $interactive = $msg['interactive'] ?? [];
                            $interactiveType = $interactive['type'] ?? '';
                            if ($interactiveType === 'button_reply') {
                                $extracted['text'] = $interactive['button_reply']['id'] ?? '';
                                $extracted['type'] = 'text'; // Normalize to text for routing
                                $extracted['interactive_title'] = $interactive['button_reply']['title'] ?? '';
                            } elseif ($interactiveType === 'list_reply') {
                                $extracted['text'] = $interactive['list_reply']['id'] ?? '';
                                $extracted['type'] = 'text'; // Normalize to text for routing
                                $extracted['interactive_title'] = $interactive['list_reply']['title'] ?? '';
                            }
                            break;
                        case 'contacts':
                            $sharedContacts = [];
                            foreach ($msg['contacts'] ?? [] as $contact) {
                                $name = $contact['name']['formatted_name']
                                    ?? trim(($contact['name']['first_name'] ?? '') . ' ' . ($contact['name']['last_name'] ?? ''));
                                $phone = $contact['phones'][0]['wa_id']
                                    ?? $contact['phones'][0]['phone']
                                    ?? null;
                                if ($name && $phone) {
                                    $sharedContacts[] = [
                                        'name' => $name,
                                        'phone' => preg_replace('/[^0-9]/', '', $phone),
                                    ];
                                }
                            }
                            $extracted['shared_contacts'] = $sharedContacts;
                            break;
                    }

                    // Extract contact name if available
                    $contacts = $value['contacts'] ?? [];
                    if (!empty($contacts)) {
                        $extracted['contact_name'] = $contacts[0]['profile']['name'] ?? null;
                    }

                    $messages[] = $extracted;
                }
            }
        }

        return $messages;
    }

    /**
     * Extract status updates from a webhook payload.
     *
     * @return array List of statuses [{id, status, recipient_id, timestamp}]
     */
    public function extractStatuses(array $payload): array
    {
        $statuses = [];

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];

                foreach ($value['statuses'] ?? [] as $status) {
                    $statuses[] = [
                        'id' => $status['id'] ?? '',
                        'status' => $status['status'] ?? '',
                        'recipient_id' => $status['recipient_id'] ?? '',
                        'timestamp' => isset($status['timestamp'])
                            ? \Carbon\Carbon::createFromTimestamp($status['timestamp'])
                            : now(),
                    ];
                }
            }
        }

        return $statuses;
    }
}
