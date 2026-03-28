<?php

namespace App\Services;

use App\Models\User;
use App\Models\Analysis;
use App\Models\BotMessage;
use App\Models\Conversation;
use App\Models\TrustedContact;
use App\Models\Report;
use App\Jobs\ProcessChatAnalysis;
use App\Jobs\SendReport;
use App\Services\AI\FollowUpService;
use App\Services\AI\ResponseService;
use App\Services\WhatsApp\MessageSender;
use App\Services\WhatsApp\MediaDownloader;
use Illuminate\Support\Facades\Log;

class ConversationManager
{
    public function __construct(
        private AnonymizationService $anonymization,
        private EncryptionService $encryption,
        private MessageSender $sender,
        private MediaDownloader $downloader,
        private FollowUpService $followUp,
        private ResponseService $responseService,
    ) {}

    /**
     * Handle an incoming WhatsApp message.
     * The phone number is used ONLY in memory, never persisted.
     */
    public function handleMessage(string $phone, array $message): void
    {
        // 0. Check if this phone has a pending opt-in (trusted contact responding)
        $optInResponse = $this->checkPendingOptIn($phone, $message);
        if ($optInResponse !== null) {
            $this->sender->sendText($phone, $optInResponse);
            return;
        }

        // 1. Find or create anonymous user
        $userKey = $this->anonymization->generateUserKey($phone);
        $user = User::firstOrCreate(
            ['user_key' => $userKey],
            [
                'phone_encrypted' => $this->encryption->encrypt($phone),
                'first_seen_at' => now(),
                'last_active_at' => now(),
            ]
        );
        // Update phone_encrypted in case it was missing (existing user)
        if (!$user->phone_encrypted) {
            $user->update(['phone_encrypted' => $this->encryption->encrypt($phone), 'last_active_at' => now()]);
        } else {
            $user->update(['last_active_at' => now()]);
        }

        // 2. Save inbound message (encrypted), skip duplicates
        $wamid = $message['id'] ?? null;
        if ($wamid && BotMessage::where('whatsapp_msg_id', $wamid)->exists()) {
            return; // Duplicate webhook, already processed
        }

        BotMessage::create([
            'user_id' => $user->id,
            'direction' => 'inbound',
            'message_type' => $message['type'],
            'content_encrypted' => $this->encryption->encrypt(json_encode($message, JSON_UNESCAPED_UNICODE)),
            'whatsapp_msg_id' => $wamid,
        ]);

        // 3. Get or create active conversation
        $conversation = Conversation::where('user_id', $user->id)
            ->where('state', '!=', 'idle')
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();

        if (!$conversation) {
            $conversation = Conversation::create([
                'user_id' => $user->id,
                'state' => 'idle',
            ]);
        }

        // 4. Route based on message type and conversation state
        $responseText = $this->route($user, $conversation, $message, $phone);

        // 5. Send response and save outbound message
        if ($responseText) {
            $this->sendAndLog($user, $conversation, $phone, $responseText);
        }
    }

    private function route(User $user, Conversation $conversation, array $message, string $phone): ?string
    {
        // Document received -> start analysis
        if ($message['type'] === 'document') {
            return $this->handleDocument($user, $conversation, $message, $phone);
        }

        // Contact shared -> add as trusted contact
        if ($message['type'] === 'contacts' && !empty($message['shared_contacts'])) {
            return $this->handleSharedContact($user, $conversation, $message['shared_contacts'][0], $phone);
        }

        $rawText = $message['text'] ?? '';
        $text = trim(is_array($rawText) ? ($rawText['body'] ?? '') : $rawText);
        $textLower = mb_strtolower($text);

        // Multi-step flows take priority (user is mid-flow)
        if ($conversation->state === 'adding_contact') {
            return $this->handleAddContactFlow($user, $conversation, $text, $phone);
        }
        if ($conversation->state === 'sending_report') {
            return $this->handleSendReportFlow($user, $conversation, $text, $phone);
        }

        // Command routing
        return match (true) {
            $textLower === 'help', $textLower === 'aiuto' => $this->handleHelp(),
            $textLower === 'contatti' => $this->handleContacts($user),
            $textLower === 'storico' => $this->handleHistory($user),
            str_starts_with($textLower, 'cancella dati') => $this->handleDeleteData($user),
            str_starts_with($textLower, 'aggiungi contatto') => $this->startAddContact($user, $conversation),
            str_starts_with($textLower, 'invia report') => $this->startSendReport($user, $conversation),
            $conversation->state === 'follow_up' => $this->handleFollowUp($user, $conversation, $text),
            default => $this->handleGeneric($user, $conversation),
        };
    }

    private function handleDocument(User $user, Conversation $conversation, array $message, string $phone): ?string
    {
        $doc = $message['document'] ?? null;
        if (!$doc || !($doc['id'] ?? null)) {
            return "Non sono riuscito a leggere il file. Riprova.";
        }

        // Download media
        $rawContent = $this->downloader->download($doc['id']);
        if (!$rawContent) {
            return "Errore nel download del file. Riprova.";
        }

        // Extract text from file (supports .txt and .zip)
        $content = $this->extractChatText($rawContent, $doc['mime_type'] ?? '', $doc['filename'] ?? '');
        if (!$content) {
            return "Formato file non supportato. Invia l'export della chat WhatsApp come file .txt o .zip.";
        }

        // Create analysis
        $analysis = Analysis::create([
            'user_id' => $user->id,
            'status' => 'pending',
            'source_file_encrypted' => $this->encryption->encrypt($content),
            'language' => 'it',
        ]);

        // Update conversation state
        $conversation->update([
            'state' => 'analyzing',
            'analysis_id' => $analysis->id,
            'last_message_at' => now(),
            'expires_at' => now()->addHours(config('safechat.analysis.conversation_ttl_hours')),
        ]);

        // Dispatch analysis job
        ProcessChatAnalysis::dispatch($analysis->id, $content, $phone);

        return "Sto analizzando la chat... Potrebbe richiedere qualche secondo. ⏳";
    }

    private function handleFollowUp(User $user, Conversation $conversation, string $question): ?string
    {
        $analysis = $conversation->analysis;
        if (!$analysis || $analysis->status !== 'completed') {
            return "Non ho un'analisi attiva. Inviami una chat da analizzare.";
        }

        // Check follow-up limit
        $followUpCount = BotMessage::where('user_id', $user->id)
            ->where('conversation_id', $conversation->id)
            ->where('direction', 'inbound')
            ->count();

        if ($followUpCount > config('safechat.analysis.max_followup_questions')) {
            return "Hai raggiunto il limite di domande per questa analisi. Invia una nuova chat per una nuova analisi.";
        }

        $history = $this->getFollowUpHistory($conversation);
        return $this->followUp->answer($analysis->risk_details, $question, $history);
    }

    private function handleHelp(): string
    {
        return "*SafeChat AI - Come funziona* 🛡️\n\n" .
            "📎 *Invia una chat* - Esporta una chat WhatsApp e inviamela come file. Ti restituiro' un'analisi dei segnali di rischio.\n\n" .
            "❓ *Fai domande* - Dopo l'analisi puoi chiedermi qualsiasi cosa.\n\n" .
            "👥 *contatti* - Gestisci i tuoi contatti fidati.\n\n" .
            "📤 *invia report* - Invia l'analisi a un contatto fidato.\n\n" .
            "📋 *storico* - Vedi le tue analisi passate.\n\n" .
            "🗑️ *cancella dati* - Elimina tutti i tuoi dati.\n\n" .
            "ℹ️ SafeChat AI e' uno strumento di supporto, NON un servizio diagnostico.\n" .
            "Se sei in pericolo, chiama il *1522* (antiviolenza) o il *112*.";
    }

    private function handleContacts(User $user): string
    {
        $contacts = $user->trustedContacts;

        if ($contacts->isEmpty()) {
            return "*I tuoi contatti fidati:*\n\n" .
                "Non hai ancora contatti fidati.\n\n" .
                "Un contatto fidato e' una persona a cui puoi inviare i report delle analisi.\n\n" .
                "Scrivi *aggiungi contatto* per aggiungerne uno.";
        }

        $list = $contacts->map(function ($c, $i) {
            $status = $c->whatsapp_opt_in ? '✅' : '⏳';
            $rel = $c->relationship ? " ({$c->relationship})" : '';
            // Name is encrypted, decrypt it
            $name = app(EncryptionService::class)->decrypt($c->name_encrypted);
            return ($i + 1) . ". {$name}{$rel} {$status}";
        })->implode("\n");

        return "*I tuoi contatti fidati:*\n\n{$list}\n\n" .
            "✅ = opt-in confermato | ⏳ = in attesa\n\n" .
            "Scrivi *aggiungi contatto* per aggiungerne uno.";
    }

    private function handleHistory(User $user): string
    {
        $analyses = $user->analyses()
            ->where('status', 'completed')
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        if ($analyses->isEmpty()) {
            return "Non hai ancora analisi. Inviami una chat WhatsApp per iniziare.";
        }

        $emoji = ['none' => '⚪', 'low' => '🟢', 'medium' => '🟡', 'high' => '🟠', 'critical' => '🔴'];
        $labels = ['none' => 'Nessuno', 'low' => 'Basso', 'medium' => 'Medio', 'high' => 'Alto', 'critical' => 'Critico'];

        $list = $analyses->map(function ($a, $i) use ($emoji, $labels) {
            $e = $emoji[$a->risk_level] ?? '⚪';
            $l = $labels[$a->risk_level] ?? 'N/D';
            $date = $a->created_at->format('d/m/Y');
            return ($i + 1) . ". 📄 {$date} - {$e} Rischio {$l} ({$a->risk_score} pt)";
        })->implode("\n");

        return "*Le tue analisi:*\n\n{$list}";
    }

    private function handleDeleteData(User $user): string
    {
        // Delete everything for this user
        $user->analyses()->delete();
        $user->botMessages()->delete();
        $user->trustedContacts()->delete();
        $user->conversations()->delete();
        $user->reports()->delete();
        $user->delete();

        return "Tutti i tuoi dati sono stati eliminati. ✅\n\n" .
            "Se vorrai usare di nuovo il servizio, basta inviarmi un messaggio.";
    }

    // ==========================================
    // SHARED CONTACT (automatic import)
    // ==========================================

    private function handleSharedContact(User $user, Conversation $conversation, array $contact, string $userPhone): string
    {
        $name = $contact['name'];
        $contactPhone = $contact['phone'];

        // Check duplicate
        $phoneHash = $this->anonymization->generatePhoneHash($contactPhone);
        $existing = TrustedContact::where('user_id', $user->id)
            ->where('phone_hash', $phoneHash)
            ->first();

        if ($existing) {
            return "*{$name}* e' gia' nella tua lista contatti fidati.";
        }

        // Save contact data in conversation context and ask for relationship
        $conversation->update([
            'state' => 'adding_contact',
            'context' => [
                'step' => 'ask_relationship',
                'name' => $name,
                'phone' => $contactPhone,
            ],
            'last_message_at' => now(),
            'expires_at' => now()->addHours(1),
        ]);

        return "Vuoi aggiungere *{$name}* come contatto fidato?\n\n" .
            "Che tipo di relazione hai con questa persona?\n" .
            "(es: amica, sorella, psicologa, collega...)\n\n" .
            "Scrivi *annulla* per cancellare.";
    }

    // ==========================================
    // ADD CONTACT FLOW (multi-step, manual)
    // ==========================================

    private function startAddContact(User $user, Conversation $conversation): string
    {
        $conversation->update([
            'state' => 'adding_contact',
            'context' => ['step' => 'ask_name'],
            'last_message_at' => now(),
            'expires_at' => now()->addHours(1),
        ]);

        return "Come si chiama la persona che vuoi aggiungere?";
    }

    private function handleAddContactFlow(User $user, Conversation $conversation, string $text, string $phone): string
    {
        $context = $conversation->context ?? [];
        $step = $context['step'] ?? 'ask_name';
        $textLower = mb_strtolower(trim($text));

        // Allow cancel at any point
        if (in_array($textLower, ['annulla', 'cancel', 'esci'])) {
            $conversation->update(['state' => 'idle', 'context' => null]);
            return "Aggiunta contatto annullata.";
        }

        return match ($step) {
            'ask_name' => $this->addContactStepName($conversation, $text),
            'ask_phone' => $this->addContactStepPhone($conversation, $text),
            'ask_relationship' => $this->addContactStepRelationship($user, $conversation, $text, $phone),
            default => $this->addContactStepName($conversation, $text),
        };
    }

    private function addContactStepName(Conversation $conversation, string $name): string
    {
        $conversation->update([
            'context' => ['step' => 'ask_phone', 'name' => trim($name)],
        ]);

        return "Qual e' il numero WhatsApp di {$name}?\n(formato: +39XXXXXXXXXX)";
    }

    private function addContactStepPhone(Conversation $conversation, string $phone): string
    {
        // Clean phone number
        $cleanPhone = preg_replace('/[^0-9+]/', '', trim($phone));
        if (strlen($cleanPhone) < 10) {
            return "Numero non valido. Inserisci il numero con prefisso internazionale (es. +393331234567):";
        }
        // Remove leading + for storage
        $cleanPhone = ltrim($cleanPhone, '+');

        $context = $conversation->context;
        $context['step'] = 'ask_relationship';
        $context['phone'] = $cleanPhone;
        $conversation->update(['context' => $context]);

        return "Che tipo di relazione hai con {$context['name']}?\n(es: amica, sorella, psicologa, collega...)";
    }

    private function addContactStepRelationship(User $user, Conversation $conversation, string $relationship, string $userPhone): string
    {
        $context = $conversation->context;
        $name = $context['name'];
        $contactPhone = $context['phone'];

        // Create the contact
        $phoneHash = $this->anonymization->generatePhoneHash($contactPhone);

        // Check if contact already exists
        $existing = TrustedContact::where('user_id', $user->id)
            ->where('phone_hash', $phoneHash)
            ->first();

        if ($existing) {
            $conversation->update(['state' => 'follow_up', 'context' => null]);
            return "Questo contatto e' gia' presente nella tua lista.";
        }

        $contact = TrustedContact::create([
            'user_id' => $user->id,
            'name_encrypted' => $this->encryption->encrypt($name),
            'phone_hash' => $phoneHash,
            'phone_encrypted' => $this->encryption->encrypt($contactPhone),
            'relationship' => trim($relationship),
            'whatsapp_opt_in' => false,
        ]);

        // Send opt-in message to the contact
        $optInMessage = "Ciao {$name}! 👋\n\n" .
            "Una persona a te cara ti ha indicato come contatto fidato su *SafeChat AI*.\n\n" .
            "SafeChat AI e' un servizio che analizza conversazioni per identificare segnali di rischio nelle relazioni.\n\n" .
            "Se accetti di ricevere report di analisi, rispondi *accetto*.\n\n" .
            "_Questo messaggio e' stato inviato con il consenso della persona che ti ha aggiunto._";

        $result = $this->sender->sendText($contactPhone, $optInMessage);

        // Restore previous conversation state
        $prevState = $conversation->analysis_id ? 'follow_up' : 'idle';
        $conversation->update(['state' => $prevState, 'context' => null]);

        $rel = trim($relationship);
        return "Perfetto! Ho aggiunto *{$name}* come contatto fidato:\n\n" .
            "👤 *{$name}*\n" .
            "🏷️ {$rel}\n\n" .
            "Le ho inviato un messaggio per richiedere il consenso (opt-in).\n" .
            "Ti avvisero' quando avra' confermato. ✓";
    }

    // ==========================================
    // SEND REPORT FLOW (multi-step)
    // ==========================================

    private function startSendReport(User $user, Conversation $conversation): string
    {
        // Find latest completed analysis
        $analysis = $conversation->analysis;
        if (!$analysis || $analysis->status !== 'completed') {
            $analysis = $user->analyses()
                ->where('status', 'completed')
                ->orderByDesc('created_at')
                ->first();
        }

        if (!$analysis) {
            return "Non hai analisi completate da condividere. Inviami prima una chat da analizzare.";
        }

        $contacts = $user->trustedContacts;
        if ($contacts->isEmpty()) {
            return "Non hai ancora contatti fidati.\n\nScrivi *aggiungi contatto* per aggiungerne uno.";
        }

        // Build contact list
        $list = $contacts->map(function ($c, $i) {
            $name = $this->encryption->decrypt($c->name_encrypted);
            $status = $c->whatsapp_opt_in ? '✅' : '⏳ (in attesa opt-in)';
            $rel = $c->relationship ? " ({$c->relationship})" : '';
            return ($i + 1) . ". {$name}{$rel} {$status}";
        })->implode("\n");

        $conversation->update([
            'state' => 'sending_report',
            'analysis_id' => $analysis->id,
            'context' => ['step' => 'choose_contact'],
            'last_message_at' => now(),
            'expires_at' => now()->addHours(1),
        ]);

        return "A quale contatto vuoi inviare il report?\n\n{$list}\n\nRispondi con il *numero* del contatto:";
    }

    private function handleSendReportFlow(User $user, Conversation $conversation, string $text, string $phone): string
    {
        $context = $conversation->context ?? [];
        $step = $context['step'] ?? 'choose_contact';
        $textLower = mb_strtolower(trim($text));

        if (in_array($textLower, ['annulla', 'cancel', 'esci'])) {
            $prevState = $conversation->analysis_id ? 'follow_up' : 'idle';
            $conversation->update(['state' => $prevState, 'context' => null]);
            return "Invio report annullato.";
        }

        return match ($step) {
            'choose_contact' => $this->sendReportStepChooseContact($user, $conversation, $text),
            'choose_type' => $this->sendReportStepChooseType($user, $conversation, $text, $phone),
            default => $this->sendReportStepChooseContact($user, $conversation, $text),
        };
    }

    private function sendReportStepChooseContact(User $user, Conversation $conversation, string $text): string
    {
        $contacts = $user->trustedContacts;
        $index = intval(trim($text)) - 1;

        if ($index < 0 || $index >= $contacts->count()) {
            return "Numero non valido. Rispondi con il numero del contatto dalla lista:";
        }

        $contact = $contacts[$index];
        $contactName = $this->encryption->decrypt($contact->name_encrypted);

        $context = $conversation->context;
        $context['step'] = 'choose_type';
        $context['contact_id'] = $contact->id;
        $context['contact_name'] = $contactName;
        $conversation->update(['context' => $context]);

        return "Che tipo di report vuoi inviare a *{$contactName}*?\n\n" .
            "1. *Riassunto* - sintesi breve con livello di rischio\n" .
            "2. *Completo* - analisi dettagliata con segnali rilevati\n\n" .
            "Rispondi con *1* o *2*:";
    }

    private function sendReportStepChooseType(User $user, Conversation $conversation, string $text, string $userPhone): string
    {
        $choice = trim($text);
        $type = match ($choice) {
            '1', 'riassunto' => 'summary',
            '2', 'completo' => 'full',
            default => null,
        };

        if (!$type) {
            return "Rispondi con *1* (riassunto) o *2* (completo):";
        }

        $context = $conversation->context;
        $contactId = $context['contact_id'];
        $contactName = $context['contact_name'];

        $contact = TrustedContact::find($contactId);
        if (!$contact) {
            $conversation->update(['state' => 'follow_up', 'context' => null]);
            return "Contatto non trovato. Riprova.";
        }

        $analysis = $conversation->analysis;
        if (!$analysis) {
            $conversation->update(['state' => 'idle', 'context' => null]);
            return "Analisi non trovata. Inviami una chat da analizzare.";
        }

        // Generate report content
        $reportText = $this->responseService->generateReportSummary($analysis->risk_details, $type);

        $fullReportText = "Ciao {$contactName}! Una persona a te cara ha scelto di condividere con te un report di SafeChat AI.\n\n" .
            $reportText;

        // Save report in DB
        $report = Report::create([
            'analysis_id' => $analysis->id,
            'user_id' => $user->id,
            'trusted_contact_id' => $contact->id,
            'type' => $type,
            'content' => ['text' => $fullReportText, 'scoring' => $analysis->risk_details],
            'status' => 'pending',
        ]);

        // Get contact phone from encrypted field and send
        $contactPhone = $this->encryption->decrypt($contact->phone_encrypted);
        $result = $this->sender->sendText($contactPhone, $fullReportText);
        $messageId = $result['messages'][0]['id'] ?? null;

        $report->update([
            'status' => $messageId ? 'sent' : 'failed',
            'sent_at' => now(),
            'whatsapp_message_id' => $messageId,
            'error_message' => $messageId ? null : 'Invio fallito',
        ]);

        // Restore conversation state
        $prevState = $conversation->analysis_id ? 'follow_up' : 'idle';
        $conversation->update(['state' => $prevState, 'context' => null]);

        if ($messageId) {
            return "Report inviato a *{$contactName}* ✅";
        }

        return "Non sono riuscito a inviare il report a {$contactName}. Riprova piu' tardi.";
    }

    /**
     * Handle the phone confirmation step for sending report.
     * This is called from handleSendReportFlow when step is 'confirm_phone'.
     */
    private function sendReportStepConfirmPhone(User $user, Conversation $conversation, string $text, string $userPhone): string
    {
        $cleanPhone = preg_replace('/[^0-9+]/', '', trim($text));
        $cleanPhone = ltrim($cleanPhone, '+');

        if (strlen($cleanPhone) < 10) {
            return "Numero non valido. Inserisci il numero con prefisso (es. +393331234567):";
        }

        $context = $conversation->context;
        $reportId = $context['report_id'];
        $contactName = $context['contact_name'];

        $report = Report::find($reportId);
        if (!$report) {
            $conversation->update(['state' => 'follow_up', 'context' => null]);
            return "Errore: report non trovato.";
        }

        // Send via WhatsApp
        $reportText = $report->content['text'] ?? 'Report non disponibile.';
        $result = $this->sender->sendText($cleanPhone, $reportText);
        $messageId = $result['messages'][0]['id'] ?? null;

        $report->update([
            'status' => $messageId ? 'sent' : 'failed',
            'sent_at' => now(),
            'whatsapp_message_id' => $messageId,
            'error_message' => $messageId ? null : 'Invio fallito',
        ]);

        // Restore conversation state
        $prevState = $conversation->analysis_id ? 'follow_up' : 'idle';
        $conversation->update(['state' => $prevState, 'context' => null]);

        if ($messageId) {
            return "Report inviato a *{$contactName}* ✅\n\nTi avvisero' quando lo leggera'.";
        }

        return "Non sono riuscito a inviare il report a {$contactName}. Verifica il numero e riprova.";
    }

    // ==========================================
    // FILE EXTRACTION
    // ==========================================

    private function extractChatText(string $rawContent, string $mimeType, string $filename): ?string
    {
        $isZip = $mimeType === 'application/zip'
            || $mimeType === 'application/x-zip-compressed'
            || str_ends_with(mb_strtolower($filename), '.zip');

        if ($isZip) {
            return $this->extractFromZip($rawContent);
        }

        // Assume text file
        $text = $rawContent;

        // Check if it looks like a WhatsApp chat (has timestamps)
        if (preg_match('/\[?\d{2}\/\d{2}\/\d{2,4}/', $text)) {
            return $text;
        }

        return null;
    }

    private function extractFromZip(string $zipContent): ?string
    {
        // Write to temp file
        $tmpFile = tempnam(sys_get_temp_dir(), 'safechat_');
        file_put_contents($tmpFile, $zipContent);

        $zip = new \ZipArchive();
        if ($zip->open($tmpFile) !== true) {
            unlink($tmpFile);
            return null;
        }

        $chatText = null;

        // Look for _chat.txt (standard WhatsApp export name)
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_ends_with(mb_strtolower($name), '_chat.txt') || str_ends_with(mb_strtolower($name), '.txt')) {
                $chatText = $zip->getFromIndex($i);
                if ($chatText && preg_match('/\[?\d{2}\/\d{2}\/\d{2,4}/', $chatText)) {
                    break; // Found the chat file
                }
            }
        }

        $zip->close();
        unlink($tmpFile);

        return $chatText ?: null;
    }

    // ==========================================
    // OPT-IN HANDLING
    // ==========================================

    /**
     * Check if this phone number has a pending opt-in as a trusted contact.
     * Returns response string if handled, null otherwise.
     */
    private function checkPendingOptIn(string $phone, array $message): ?string
    {
        $phoneHash = $this->anonymization->generatePhoneHash($phone);

        $pendingContact = TrustedContact::where('phone_hash', $phoneHash)
            ->where('whatsapp_opt_in', false)
            ->first();

        if (!$pendingContact) {
            return null;
        }

        $rawText = $message['text'] ?? '';
        $text = mb_strtolower(trim(is_array($rawText) ? ($rawText['body'] ?? '') : $rawText));

        if (in_array($text, ['accetto', 'si', 'sì', 'ok', 'confermo'])) {
            $pendingContact->update([
                'whatsapp_opt_in' => true,
                'opt_in_at' => now(),
            ]);

            $contactName = $this->encryption->decrypt($pendingContact->name_encrypted);

            // Notify the owner directly
            $owner = User::find($pendingContact->user_id);
            if ($owner && $owner->phone_encrypted) {
                $ownerPhone = $this->encryption->decrypt($owner->phone_encrypted);
                $this->sender->sendText($ownerPhone,
                    "✅ *{$contactName}* ha accettato l'invito come contatto fidato!\n\nOra puoi inviarle il report scrivendo *invia report*."
                );
            }

            return "Grazie {$contactName}! ✅\n\n" .
                "Hai confermato la tua disponibilita' a ricevere report da SafeChat AI.\n\n" .
                "Riceverai report solo quando la persona che ti ha aggiunto decidera' di condividerli con te.";
        }

        if (in_array($text, ['rifiuto', 'no', 'non accetto'])) {
            $contactName = $this->encryption->decrypt($pendingContact->name_encrypted);
            $pendingContact->delete();

            return "Hai rifiutato la richiesta. Non riceverai report da SafeChat AI.\n\n" .
                "Se cambi idea, la persona potra' aggiungerti di nuovo.";
        }

        // Message not related to opt-in, let normal flow handle it
        return null;
    }

    private function handleGeneric(User $user, Conversation $conversation): string
    {
        if ($user->analyses()->count() === 0) {
            // First time user - welcome message
            return "*Ciao!* 👋 Sono SafeChat AI.\n\n" .
                "Posso analizzare le tue conversazioni WhatsApp per aiutarti a identificare segnali di rischio in una relazione.\n\n" .
                "Per iniziare, *esporta una chat WhatsApp* e inviamela come file.\n\n" .
                "La tua privacy e' la mia priorita': non salvo il tuo numero di telefono e tutti i dati sono cifrati.\n\n" .
                "Scrivi *help* per vedere tutti i comandi.";
        }

        return "Non ho capito. Scrivi *help* per vedere i comandi disponibili, oppure inviami una chat WhatsApp da analizzare.";
    }

    private function sendAndLog(User $user, Conversation $conversation, string $phone, string $text): void
    {
        // Send via WhatsApp
        $result = $this->sender->sendText($phone, $text);

        // Log outbound message (encrypted)
        BotMessage::create([
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
            'direction' => 'outbound',
            'message_type' => 'text',
            'content_encrypted' => $this->encryption->encrypt($text),
            'whatsapp_msg_id' => $result['messages'][0]['id'] ?? null,
        ]);
    }

    private function getFollowUpHistory(Conversation $conversation): array
    {
        // Get recent bot messages for this conversation to build history
        $messages = BotMessage::where('conversation_id', $conversation->id)
            ->orderBy('created_at')
            ->take(20)
            ->get();

        $history = [];
        foreach ($messages as $msg) {
            $decrypted = $this->encryption->decrypt($msg->content_encrypted);
            $role = $msg->direction === 'inbound' ? 'user' : 'assistant';

            if ($msg->direction === 'inbound') {
                // Inbound: stored as JSON of the full WhatsApp message
                $content = json_decode($decrypted, true);
                $text = $content['text']['body'] ?? $content['text'] ?? $decrypted;
                if (is_array($text)) {
                    $text = $text['body'] ?? json_encode($text);
                }
            } else {
                // Outbound: stored as plain text
                $text = $decrypted;
            }

            if (!empty($text)) {
                $history[] = ['role' => $role, 'content' => (string) $text];
            }
        }

        return $history;
    }
}
