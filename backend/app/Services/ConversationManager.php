<?php

namespace App\Services;

use App\Models\User;
use App\Models\Analysis;
use App\Models\BotMessage;
use App\Models\Consultation;
use App\Models\Conversation;
use App\Models\Specialist;
use App\Models\TrustedContact;
use App\Models\Report;
use App\Jobs\ProcessChatAnalysis;
use App\Services\AI\FollowUpService;
use App\Services\AI\ResponseService;
use App\Services\WhatsApp\MessageSender;
use App\Services\WhatsApp\MediaDownloader;
use Illuminate\Support\Facades\Log;

class ConversationManager
{
    // ==========================================
    // CONVERSATION STATES
    // ==========================================
    private const STATE_MENU = 'menu';
    private const STATE_CHAT_AI = 'chat_ai';
    private const STATE_AWAITING_WHATSAPP_UPLOAD = 'awaiting_whatsapp_upload';
    private const STATE_PROCESSING_WHATSAPP = 'processing_whatsapp';
    private const STATE_FOLLOW_UP = 'follow_up';
    private const STATE_AWAITING_SPECIALIST = 'awaiting_specialist';
    private const STATE_PENDING_SPECIALIST = 'pending_specialist';
    private const STATE_ACTIVE_SPECIALIST_SESSION = 'active_specialist_session';
    private const STATE_SESSION_CLOSED = 'session_closed';
    private const STATE_PENDING_RATING = 'pending_rating';
    private const STATE_ADDING_CONTACT = 'adding_contact';
    private const STATE_SENDING_REPORT = 'sending_report';
    private const STATE_IDLE = 'idle';

    // Menu navigation commands (available in most states)
    private const MENU_TRIGGERS = ['menu', 'olga'];
    private const MODE_1_TRIGGERS = ['1', 'parla con me', 'menu_1'];
    private const MODE_2_TRIGGERS = ['2', 'specialista', 'menu_2'];
    private const MODE_3_TRIGGERS = ['3', 'carica chat', 'menu_3'];

    private const SPECIALIST_TIMEOUT_MINUTES = 5;

    public function __construct(
        private AnonymizationService $anonymization,
        private EncryptionService $encryption,
        private MessageSender $sender,
        private MediaDownloader $downloader,
        private FollowUpService $followUp,
        private ResponseService $responseService,
        private SpecialistService $specialistService,
    ) {}

    // ==========================================
    // MAIN ENTRY POINT
    // ==========================================

    /**
     * Handle an incoming WhatsApp message.
     * The phone number is used ONLY in memory, never persisted in plaintext.
     */
    public function handleMessage(string $phone, array $message): void
    {
        // 0a. Check if this phone has a pending opt-in (trusted contact responding)
        $optInResponse = $this->checkPendingOptIn($phone, $message);
        if ($optInResponse !== null) {
            $this->sender->sendText($phone, $optInResponse);
            return;
        }

        // 0b. Check if this is a specialist responding
        $specialistResponse = $this->checkSpecialistMessage($phone, $message);
        if ($specialistResponse !== null) {
            $this->sender->sendText($phone, $specialistResponse);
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

        if (!$user->phone_encrypted) {
            $user->update(['phone_encrypted' => $this->encryption->encrypt($phone), 'last_active_at' => now()]);
        } else {
            $user->update(['last_active_at' => now()]);
        }

        // 2. Dedup by wamid
        $wamid = $message['id'] ?? null;
        if ($wamid && BotMessage::where('whatsapp_msg_id', $wamid)->exists()) {
            return;
        }

        // 3. Save inbound message (encrypted)
        BotMessage::create([
            'user_id' => $user->id,
            'direction' => 'inbound',
            'message_type' => $message['type'],
            'content_encrypted' => $this->encryption->encrypt(json_encode($message, JSON_UNESCAPED_UNICODE)),
            'whatsapp_msg_id' => $wamid,
        ]);

        // 4. Get or create active conversation
        $conversation = Conversation::where('user_id', $user->id)
            ->where('state', '!=', self::STATE_IDLE)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();

        if (!$conversation) {
            $conversation = Conversation::create([
                'user_id' => $user->id,
                'state' => self::STATE_IDLE,
            ]);
        }

        // 5. Route based on message type and conversation state
        $responseText = $this->route($user, $conversation, $message, $phone);

        // 6. Send response and save outbound message (skip if already sent directly)
        if ($responseText && $responseText !== self::SENT_DIRECTLY) {
            $this->sendAndLog($user, $conversation, $phone, $responseText);
        }
    }

    // ==========================================
    // ROUTING
    // ==========================================

    private function route(User $user, Conversation $conversation, array $message, string $phone): ?string
    {
        $state = $conversation->state;

        // --- Special message types handled first ---

        // Contact shared -> add as trusted contact (unless in locked states)
        if ($message['type'] === 'contacts' && !empty($message['shared_contacts'])) {
            if (!in_array($state, [self::STATE_ACTIVE_SPECIALIST_SESSION, self::STATE_PENDING_RATING])) {
                return $this->handleSharedContact($user, $conversation, $message['shared_contacts'][0], $phone);
            }
        }

        // Document received
        if ($message['type'] === 'document') {
            // If in awaiting_whatsapp_upload, process as expected
            if ($state === self::STATE_AWAITING_WHATSAPP_UPLOAD) {
                return $this->handleDocument($user, $conversation, $message, $phone);
            }
            // In other non-locked states, also start analysis
            if (!in_array($state, [self::STATE_ACTIVE_SPECIALIST_SESSION, self::STATE_PENDING_RATING])) {
                return $this->handleDocument($user, $conversation, $message, $phone);
            }
        }

        // --- Extract text ---
        $rawText = $message['text'] ?? '';
        $text = trim(is_array($rawText) ? ($rawText['body'] ?? '') : $rawText);
        $textLower = mb_strtolower($text);

        // --- LOCKED STATES: active_specialist_session ---
        if ($state === self::STATE_ACTIVE_SPECIALIST_SESSION) {
            return $this->handleActiveSpecialistSession($user, $conversation, $text, $textLower, $phone);
        }

        // --- LOCKED STATES: these take absolute priority ---
        if ($state === self::STATE_PENDING_RATING) {
            return $this->handlePendingRating($user, $conversation, $text, $textLower);
        }
        if ($state === self::STATE_ACTIVE_SPECIALIST_SESSION) {
            return $this->handleActiveSpecialistSession($user, $conversation, $text, $textLower, $phone);
        }

        // --- Multi-step flows: take priority over free navigation ---
        if ($state === self::STATE_ADDING_CONTACT) {
            // Only "annulla"/"menu" breaks out
            if (in_array($textLower, ['annulla', 'menu'])) {
                $conversation->update(['state' => self::STATE_MENU, 'context' => null]);
                return $this->showMenu($conversation, $phone, $user);
            }
            return $this->handleAddContactFlow($user, $conversation, $text, $phone);
        }
        if ($state === self::STATE_SENDING_REPORT) {
            if (in_array($textLower, ['annulla', 'menu'])) {
                $conversation->update(['state' => self::STATE_MENU, 'context' => null]);
                return $this->showMenu($conversation, $phone, $user);
            }
            return $this->handleSendReportFlow($user, $conversation, $text, $phone);
        }
        if ($state === self::STATE_PENDING_SPECIALIST) {
            return $this->handlePendingSpecialist($user, $conversation, $text, $textLower, $phone);
        }

        // --- FREE NAVIGATION: only for non-locked, non-multi-step states ---
        $navigationResult = $this->checkFreeNavigation($user, $conversation, $textLower, $phone);
        if ($navigationResult !== null) {
            return $navigationResult;
        }

        // --- Check commands that work in any non-locked state ---
        $commandResult = $this->checkCommand($user, $conversation, $textLower, $text, $phone);
        if ($commandResult !== null) {
            return $commandResult;
        }

        // --- State-specific routing ---
        return match ($state) {
            self::STATE_CHAT_AI => $this->handleChatAI($user, $conversation, $text),
            self::STATE_AWAITING_WHATSAPP_UPLOAD => $this->showUploadTutorial($conversation, $phone),
            self::STATE_PROCESSING_WHATSAPP => "L'analisi e' ancora in corso... Attendi qualche secondo. ⏳",
            self::STATE_FOLLOW_UP => $this->handleFollowUp($user, $conversation, $text),
            self::STATE_AWAITING_SPECIALIST => $this->startSpecialistSearch($user, $conversation, $phone),

            // Command routing (from idle, menu, or other states)
            default => $this->handleCommand($user, $conversation, $text, $textLower, $phone),
        };
    }

    /**
     * Check if user typed a free navigation command.
     * Returns response if handled, null if not a navigation command.
     */
    private function checkFreeNavigation(User $user, Conversation $conversation, string $textLower, string $phone): ?string
    {
        // Menu triggers
        if (in_array($textLower, self::MENU_TRIGGERS)) {
            return $this->showMenu($conversation, $phone, $user);
        }

        // Mode 1: Parla con me
        if (in_array($textLower, self::MODE_1_TRIGGERS)) {
            return $this->switchToChatAI($user, $conversation);
        }

        // Mode 2: Specialista
        if (in_array($textLower, self::MODE_2_TRIGGERS)) {
            return $this->startSpecialistSearch($user, $conversation, $phone);
        }

        // Mode 3: Carica chat
        if (in_array($textLower, self::MODE_3_TRIGGERS)) {
            return $this->showUploadTutorial($conversation, $phone);
        }

        return null;
    }

    // ==========================================
    // MENU
    // ==========================================

    private const SENT_DIRECTLY = '__SENT__';

    private function showMenu(Conversation $conversation, ?string $phone = null, ?User $user = null): ?string
    {
        $conversation->update([
            'state' => self::STATE_MENU,
            'last_message_at' => now(),
        ]);

        $body = "Ciao! Sono *Olga* 🛡️\n\nSono qui per aiutarti. Cosa vorresti fare?";

        // If we have phone, send interactive buttons directly
        if ($phone) {
            $this->sender->sendButtons($phone, $body, [
                ['id' => 'menu_1', 'title' => '💬 Parla con me'],
                ['id' => 'menu_2', 'title' => '👩‍⚕️ Specialista'],
                ['id' => 'menu_3', 'title' => '📎 Carica chat'],
            ]);
            if ($user) {
                $this->logOutbound($user, $conversation, $body, null);
            }
            return self::SENT_DIRECTLY;
        }

        // Fallback text
        return $body . "\n\n*1.* 💬 Parla con me\n*2.* 👩‍⚕️ Parla con uno specialista\n*3.* 📎 Carica chat WhatsApp";
    }

    // ==========================================
    // MODE 1: PARLA CON ME (chat_ai)
    // ==========================================

    private function switchToChatAI(User $user, Conversation $conversation): string
    {
        $conversation->update([
            'state' => self::STATE_CHAT_AI,
            'last_message_at' => now(),
        ]);

        return "Sono qui per ascoltarti. 💬\n\n" .
            "Puoi parlarmi di qualsiasi cosa ti preoccupi. " .
            "Non sono una psicologa, ma posso aiutarti a riflettere.\n\n" .
            "Scrivi *menu* per tornare al menu.";
    }

    private function handleChatAI(User $user, Conversation $conversation, string $text): string
    {
        $conversation->update(['last_message_at' => now()]);

        // Check if user has a recent completed analysis for context
        $analysis = $user->analyses()
            ->where('status', 'completed')
            ->orderByDesc('created_at')
            ->first();

        $analysisResult = $analysis?->risk_details ?? [];

        // Build conversation history
        $history = $this->getFollowUpHistory($conversation);

        return $this->followUp->answer($analysisResult, $text, $history);
    }

    // ==========================================
    // MODE 2: SPECIALIST FLOW
    // ==========================================

    /**
     * Step 1: Find an available specialist using the ranking algorithm.
     */
    private function startSpecialistSearch(User $user, Conversation $conversation, string $phone): string
    {
        $specialist = $this->specialistService->findBestAvailable();

        if (!$specialist) {
            $conversation->update([
                'state' => self::STATE_MENU,
                'context' => null,
                'last_message_at' => now(),
            ]);

            return "Nessuno specialista disponibile al momento. Riprova più tardi.\n\n" .
                "Se sei in pericolo, chiama il *1522* (antiviolenza) o il *112*.";
        }

        return $this->contactSpecialist($user, $conversation, $specialist, $phone);
    }

    /**
     * Step 2: Contact the specialist and move to pending_specialist.
     */
    private function contactSpecialist(User $user, Conversation $conversation, Specialist $specialist, string $phone): string
    {
        // Find latest analysis for context summary
        $analysis = $user->analyses()
            ->where('status', 'completed')
            ->orderByDesc('created_at')
            ->first();

        // Generate anonymous summary
        $summary = $this->generateAnonymousSummary($analysis);

        // Create consultation record
        $consultation = Consultation::create([
            'user_id' => $user->id,
            'specialist_id' => $specialist->id,
            'analysis_id' => $analysis?->id,
            'status' => 'pending',
            'anonymous_summary' => $summary,
            'started_at' => now(),
        ]);

        $specialist->increment('active_cases_count');
        $specialist->increment('total_consultations');

        // Send request to specialist
        $specialistPhone = $this->encryption->decrypt($specialist->phone_encrypted);

        $specialistMessage = "Nuova richiesta di supporto.\n\n" .
            "Riassunto (anonimo):\n{$summary}\n\n" .
            "Rispondi *accetto* per prendere in carico o *rifiuto* per declinare.\n" .
            "Hai 5 minuti.";

        $this->sender->sendText($specialistPhone, $specialistMessage);

        // Track tried specialists and timeout
        $triedSpecialists = $conversation->context['tried_specialists'] ?? [];
        $triedSpecialists[] = $specialist->id;

        $conversation->update([
            'state' => self::STATE_PENDING_SPECIALIST,
            'context' => [
                'consultation_id' => $consultation->id,
                'specialist_id' => $specialist->id,
                'timeout_at' => now()->addMinutes(self::SPECIALIST_TIMEOUT_MINUTES)->toIso8601String(),
                'tried_specialists' => $triedSpecialists,
            ],
            'last_message_at' => now(),
            'expires_at' => now()->addHours(1),
        ]);

        return "Sto cercando uno specialista disponibile... ⏳";
    }

    /**
     * Handle messages while waiting for specialist to accept/reject.
     */
    private function handlePendingSpecialist(User $user, Conversation $conversation, string $text, string $textLower, string $phone): string
    {
        $context = $conversation->context ?? [];
        $timeoutAt = isset($context['timeout_at']) ? \Carbon\Carbon::parse($context['timeout_at']) : null;

        // Check timeout
        if ($timeoutAt && now()->greaterThan($timeoutAt)) {
            return $this->handleSpecialistTimeout($user, $conversation, $phone);
        }

        // User can still navigate away
        $nav = $this->checkFreeNavigation($user, $conversation, $textLower, $phone);
        if ($nav !== null) {
            // Cancel the pending consultation
            $this->cancelPendingConsultation($conversation);
            return $nav;
        }

        return "Sto ancora aspettando una risposta dallo specialista... ⏳\n\n" .
            "Scrivi *menu* per tornare al menu principale.";
    }

    /**
     * Handle specialist timeout: try next specialist or give up.
     */
    private function handleSpecialistTimeout(User $user, Conversation $conversation, string $phone): string
    {
        $context = $conversation->context ?? [];
        $consultationId = $context['consultation_id'] ?? null;
        $specialistId = $context['specialist_id'] ?? null;
        $triedSpecialists = $context['tried_specialists'] ?? [];

        // Mark the consultation as expired
        if ($consultationId) {
            $consultation = Consultation::find($consultationId);
            if ($consultation && $consultation->status === 'pending') {
                $consultation->update(['status' => 'expired', 'closed_at' => now()]);
            }
        }

        // Decrement active_cases_count for the specialist who didn't respond
        if ($specialistId) {
            $specialist = Specialist::find($specialistId);
            if ($specialist) {
                $specialist->decrement('active_cases_count');

                // Update response_rate for not responding
                $total = Consultation::where('specialist_id', $specialist->id)->count();
                $responded = Consultation::where('specialist_id', $specialist->id)
                    ->whereIn('status', ['active', 'closed'])
                    ->count();
                $specialist->update([
                    'response_rate' => $total > 0 ? round(($responded / $total) * 100, 1) : null,
                ]);
            }
        }

        // Try next specialist (excluding already tried ones)
        $nextSpecialist = Specialist::where('is_available', true)
            ->where('is_verified', true)
            ->whereColumn('active_cases_count', '<', 'max_active_cases')
            ->whereNotIn('id', $triedSpecialists)
            ->orderByDesc('response_rate')
            ->orderByDesc('avg_rating')
            ->orderBy('active_cases_count')
            ->first();

        if (!$nextSpecialist) {
            $conversation->update([
                'state' => self::STATE_MENU,
                'context' => null,
                'last_message_at' => now(),
            ]);

            return "Nessuno specialista ha risposto. Riprova più tardi.\n\n" .
                "Se sei in pericolo, chiama il *1522* (antiviolenza) o il *112*.";
        }

        // Keep tried_specialists list in context
        $conversation->update([
            'context' => array_merge($context, ['tried_specialists' => $triedSpecialists]),
        ]);

        return $this->contactSpecialist($user, $conversation, $nextSpecialist, $phone);
    }

    /**
     * Cancel a pending consultation (when user navigates away).
     */
    private function cancelPendingConsultation(Conversation $conversation): void
    {
        $context = $conversation->context ?? [];
        $consultationId = $context['consultation_id'] ?? null;
        $specialistId = $context['specialist_id'] ?? null;

        if ($consultationId) {
            $consultation = Consultation::find($consultationId);
            if ($consultation && $consultation->status === 'pending') {
                $consultation->update(['status' => 'cancelled', 'closed_at' => now()]);
            }
        }

        if ($specialistId) {
            $specialist = Specialist::find($specialistId);
            if ($specialist) {
                $specialist->decrement('active_cases_count');
            }
        }
    }

    /**
     * Step 5: Active specialist session - relay messages.
     * ONLY "chiudi" closes the session. Everything else is relayed.
     */
    private function handleActiveSpecialistSession(User $user, Conversation $conversation, string $text, string $textLower, string $phone): ?string
    {
        $context = $conversation->context ?? [];
        $consultationId = $context['consultation_id'] ?? null;
        $consultation = $consultationId ? Consultation::with('specialist')->find($consultationId) : null;

        if (!$consultation || !in_array($consultation->status, ['active', 'pending'])) {
            $conversation->update(['state' => self::STATE_MENU, 'context' => null]);
            return "La sessione non e' più attiva.\n\n" . $this->getMenuText();
        }

        // ONLY "chiudi" closes (exact word, case insensitive)
        if ($textLower === 'chiudi') {
            return $this->closeSpecialistSession($user, $conversation, $consultation, $phone, 'user');
        }

        // Relay message to specialist
        $this->specialistService->forwardToSpecialist($consultation, $text);

        // Mark as active if still pending
        if ($consultation->status === 'pending') {
            $consultation->update(['status' => 'active']);
        }

        return "Messaggio inoltrato allo specialista. ✓";
    }

    /**
     * Step 6: Close session and ask for rating.
     */
    private function closeSpecialistSession(
        User $user,
        Conversation $conversation,
        Consultation $consultation,
        string $phone,
        string $closedBy
    ): string {
        $consultation->update(['status' => 'closed', 'closed_at' => now()]);
        $consultation->specialist->decrement('active_cases_count');

        // Notify the other party
        if ($closedBy === 'user') {
            $specialistPhone = $this->encryption->decrypt($consultation->specialist->phone_encrypted);
            $this->sender->sendText($specialistPhone, "La persona ha chiuso la sessione. Grazie per la tua disponibilità.");
        } else {
            // Specialist closed - user gets notified through the rating prompt below
        }

        $conversation->update([
            'state' => self::STATE_PENDING_RATING,
            'context' => ['consultation_id' => $consultation->id],
            'last_message_at' => now(),
        ]);

        // Send rating with interactive list
        $this->sender->sendList($phone,
            "La sessione è stata chiusa.\n\nCome valuteresti il supporto ricevuto?",
            'Scegli voto',
            [
                ['id' => 'rating_1', 'title' => '⭐ 1 - Scarso', 'description' => ''],
                ['id' => 'rating_2', 'title' => '⭐⭐ 2 - Sufficiente', 'description' => ''],
                ['id' => 'rating_3', 'title' => '⭐⭐⭐ 3 - Buono', 'description' => ''],
                ['id' => 'rating_4', 'title' => '⭐⭐⭐⭐ 4 - Molto buono', 'description' => ''],
                ['id' => 'rating_5', 'title' => '⭐⭐⭐⭐⭐ 5 - Eccellente', 'description' => ''],
            ],
            sectionTitle: 'Valutazione'
        );

        return self::SENT_DIRECTLY;

        // Legacy text fallback (kept for reference):
        // return "La sessione è stata chiusa.\n\n" .
        //     "Come valuteresti il supporto ricevuto?\n" .
        //     "Scrivi un numero da *1* a *5*.\n\n" .
        //     "⭐ 1 = Scarso\n" .
        //     "⭐⭐ 2 = Sufficiente\n" .
            "⭐⭐⭐ 3 = Buono\n" .
            "⭐⭐⭐⭐ 4 = Molto buono\n" .
            "⭐⭐⭐⭐⭐ 5 = Eccellente";
    }

    /**
     * Handle rating input. ONLY 1-5 accepted. No skip.
     */
    private function handlePendingRating(User $user, Conversation $conversation, string $text, string $textLower): string
    {
        // Accept both "rating_3" (from list) and "3" (typed)
        $rating = 0;
        if (preg_match('/^rating_(\d)$/', $textLower, $m)) {
            $rating = intval($m[1]);
        } else {
            $rating = intval(trim($text));
        }

        if ($rating < 1 || $rating > 5) {
            return "Per favore, inserisci un numero da 1 a 5.";
        }

        $consultationId = $conversation->context['consultation_id'] ?? null;
        $consultation = $consultationId ? Consultation::with('specialist')->find($consultationId) : null;

        if ($consultation) {
            $this->specialistService->saveRating($consultation, $rating);
        }

        $stars = str_repeat('⭐', $rating);

        // Show menu after rating
        $conversation->update([
            'state' => self::STATE_MENU,
            'context' => null,
            'last_message_at' => now(),
        ]);

        return "Grazie per il tuo feedback! {$stars}\n\n" . $this->getMenuText();
    }

    // ==========================================
    // MODE 3: UPLOAD WHATSAPP CHAT
    // ==========================================

    private function showUploadTutorial(Conversation $conversation, string $phone): string
    {
        $conversation->update([
            'state' => self::STATE_AWAITING_WHATSAPP_UPLOAD,
            'last_message_at' => now(),
        ]);

        // Send tutorial video first
        $this->sendTutorialVideo($phone);

        return "*Come esportare una chat WhatsApp:*\n\n" .
            "1️⃣ Apri la chat che vuoi analizzare\n" .
            "2️⃣ Tocca il nome del contatto in alto\n" .
            "3️⃣ Scorri fino a *Esporta chat*\n" .
            "4️⃣ Scegli *Senza media*\n" .
            "5️⃣ Condividi il file con me qui\n\n" .
            "Invio il file quando sei pronto! 📎";
    }

    private function sendTutorialVideo(string $phone): void
    {
        $videoPath = storage_path('app/media/tutorial_export_chat.mp4');
        if (!file_exists($videoPath)) {
            return;
        }

        // Upload video to Meta (cached after first upload)
        $mediaId = cache()->remember('olga_tutorial_video_media_id', 60 * 60 * 24 * 7, function () use ($videoPath) {
            return $this->sender->uploadMedia($videoPath, 'video/mp4');
        });

        if ($mediaId) {
            $this->sender->sendVideo($phone, $mediaId, 'Ecco come esportare una chat WhatsApp');
        }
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
            'state' => self::STATE_PROCESSING_WHATSAPP,
            'analysis_id' => $analysis->id,
            'last_message_at' => now(),
            'expires_at' => now()->addHours(config('safechat.analysis.conversation_ttl_hours', 24)),
        ]);

        // Dispatch analysis job
        ProcessChatAnalysis::dispatch($analysis->id, $content, $phone);

        return "Sto analizzando la chat... ⏳";
    }

    // ==========================================
    // FOLLOW-UP (after analysis)
    // ==========================================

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

        if ($followUpCount > config('safechat.analysis.max_followup_questions', 20)) {
            return "Hai raggiunto il limite di domande per questa analisi. Invia una nuova chat per una nuova analisi.";
        }

        $history = $this->getFollowUpHistory($conversation);
        return $this->followUp->answer($analysis->risk_details, $question, $history);
    }

    // ==========================================
    // COMMANDS (help, contatti, storico, etc.)
    // ==========================================

    /**
     * Check if text is a known command. Works from ANY state (except locked ones).
     * Returns response if matched, null if not a command.
     */
    private function checkCommand(User $user, Conversation $conversation, string $textLower, string $text, string $phone): ?string
    {
        return match (true) {
            in_array($textLower, ['help', 'aiuto']) => $this->handleHelp(),
            $textLower === 'contatti' => $this->handleContacts($user),
            $textLower === 'storico' => $this->handleHistory($user),
            str_starts_with($textLower, 'cancella dati') => $this->handleDeleteData($user),
            str_starts_with($textLower, 'aggiungi contatto') => $this->startAddContact($user, $conversation),
            str_starts_with($textLower, 'invia report') => $this->startSendReport($user, $conversation),
            default => null, // Not a command, let state-specific routing handle it
        };
    }

    private function handleCommand(User $user, Conversation $conversation, string $text, string $textLower, string $phone): string
    {
        // Try commands first
        $result = $this->checkCommand($user, $conversation, $textLower, $text, $phone);
        if ($result !== null) return $result;

        // Not a command — show generic response
        return $this->handleGeneric($user, $conversation, $phone);
    }

    private function handleHelp(): string
    {
        return "*Olga - Come funziona* 🛡️\n\n" .
            "💬 *1* o *parla con me* - Parla con Olga\n\n" .
            "👩‍⚕️ *2* o *specialista* - Parla con uno specialista in modo anonimo\n\n" .
            "📎 *3* o *carica chat* - Analizza una chat WhatsApp\n\n" .
            "👥 *contatti* - Gestisci i tuoi contatti fidati\n\n" .
            "📤 *invia report* - Invia l'analisi a un contatto fidato\n\n" .
            "📋 *storico* - Vedi le tue analisi passate\n\n" .
            "🗑️ *cancella dati* - Elimina tutti i tuoi dati\n\n" .
            "ℹ️ Olga e' uno strumento di supporto, NON un servizio diagnostico.\n" .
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
            $name = $this->encryption->decrypt($c->name_encrypted);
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
        $user->analyses()->delete();
        $user->botMessages()->delete();
        $user->trustedContacts()->delete();
        $user->conversations()->delete();
        $user->reports()->delete();
        $user->delete();

        return "Tutti i tuoi dati sono stati eliminati. ✅\n\n" .
            "Se vorrai usare di nuovo il servizio, basta inviarmi un messaggio.";
    }

    private function handleGeneric(User $user, Conversation $conversation, ?string $phone = null): string
    {
        return $this->showMenu($conversation, $phone, $user);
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
            'state' => self::STATE_ADDING_CONTACT,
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
    // ADD CONTACT FLOW (multi-step)
    // ==========================================

    private function startAddContact(User $user, Conversation $conversation): string
    {
        $conversation->update([
            'state' => self::STATE_ADDING_CONTACT,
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
            $prevState = $conversation->analysis_id ? self::STATE_FOLLOW_UP : self::STATE_IDLE;
            $conversation->update(['state' => $prevState, 'context' => null]);
            return "Aggiunta contatto annullata.";
        }

        // Allow navigation away
        $nav = $this->checkFreeNavigation($user, $conversation, $textLower, $phone);
        if ($nav !== null) {
            return $nav;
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
        $cleanPhone = preg_replace('/[^0-9+]/', '', trim($phone));
        if (strlen($cleanPhone) < 10) {
            return "Numero non valido. Inserisci il numero con prefisso internazionale (es. +393331234567):";
        }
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
            $prevState = $conversation->analysis_id ? self::STATE_FOLLOW_UP : self::STATE_IDLE;
            $conversation->update(['state' => $prevState, 'context' => null]);
            return "Questo contatto e' gia' presente nella tua lista.";
        }

        TrustedContact::create([
            'user_id' => $user->id,
            'name_encrypted' => $this->encryption->encrypt($name),
            'phone_hash' => $phoneHash,
            'phone_encrypted' => $this->encryption->encrypt($contactPhone),
            'relationship' => trim($relationship),
            'whatsapp_opt_in' => false,
        ]);

        // Send opt-in message to the contact
        $optInMessage = "Ciao {$name}! 👋\n\n" .
            "Una persona a te cara ti ha indicato come contatto fidato su *Olga*.\n\n" .
            "Olga e' un servizio che analizza conversazioni per identificare segnali di rischio nelle relazioni.\n\n" .
            "Se accetti di ricevere report di analisi, rispondi *accetto*.\n\n" .
            "_Questo messaggio e' stato inviato con il consenso della persona che ti ha aggiunto._";

        $this->sender->sendText($contactPhone, $optInMessage);

        // Restore previous conversation state
        $prevState = $conversation->analysis_id ? self::STATE_FOLLOW_UP : self::STATE_IDLE;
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

        $conversation->update([
            'state' => self::STATE_SENDING_REPORT,
            'analysis_id' => $analysis->id,
            'context' => ['step' => 'choose_contact'],
            'last_message_at' => now(),
            'expires_at' => now()->addHours(1),
        ]);

        // Build interactive list rows
        $rows = $contacts->map(function ($c, $i) {
            $name = $this->encryption->decrypt($c->name_encrypted);
            $status = $c->whatsapp_opt_in ? 'Opt-in confermato' : 'In attesa opt-in';
            $rel = $c->relationship ? " ({$c->relationship})" : '';
            return [
                'id' => 'contact_' . $c->id,
                'title' => $name,
                'description' => $rel . ' - ' . $status,
            ];
        })->all();

        // Send interactive list if we have phone context
        // (phone is not passed to this method, so we return text + let caller handle it)
        // Actually, we have the user's phone_encrypted
        $userPhone = $this->encryption->decrypt($user->phone_encrypted);
        if ($userPhone) {
            $this->sender->sendList(
                $userPhone,
                "A quale contatto vuoi inviare il report?",
                'Scegli contatto',
                $rows,
                sectionTitle: 'Contatti fidati',
                footer: 'Scrivi "annulla" per tornare al menu'
            );
            return self::SENT_DIRECTLY;
        }

        // Fallback text
        $list = $contacts->map(function ($c, $i) {
            $name = $this->encryption->decrypt($c->name_encrypted);
            $rel = $c->relationship ? " ({$c->relationship})" : '';
            return ($i + 1) . ". {$name}{$rel}";
        })->implode("\n");
        return "A quale contatto vuoi inviare il report?\n\n{$list}\n\nRispondi con il numero:";
    }

    private function handleSendReportFlow(User $user, Conversation $conversation, string $text, string $phone): string
    {
        $context = $conversation->context ?? [];
        $step = $context['step'] ?? 'choose_contact';
        $textLower = mb_strtolower(trim($text));

        if (in_array($textLower, ['annulla', 'cancel', 'esci'])) {
            $prevState = $conversation->analysis_id ? self::STATE_FOLLOW_UP : self::STATE_IDLE;
            $conversation->update(['state' => $prevState, 'context' => null]);
            return "Invio report annullato.";
        }

        // Allow navigation away
        $nav = $this->checkFreeNavigation($user, $conversation, $textLower, $phone);
        if ($nav !== null) {
            return $nav;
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
        $contact = null;

        // Accept "contact_{id}" from interactive list
        if (preg_match('/^contact_(\d+)$/', trim($text), $m)) {
            $contact = $contacts->firstWhere('id', intval($m[1]));
        } else {
            // Accept numeric index (1-based)
            $index = intval(trim($text)) - 1;
            if ($index >= 0 && $index < $contacts->count()) {
                $contact = $contacts[$index];
            }
        }

        if (!$contact) {
            return "Selezione non valida. Riprova.";
        }

        $contactName = $this->encryption->decrypt($contact->name_encrypted);

        $context = $conversation->context;
        $context['step'] = 'choose_type';
        $context['contact_id'] = $contact->id;
        $context['contact_name'] = $contactName;
        $conversation->update(['context' => $context]);

        // Send type choice as buttons
        $userPhone = $this->encryption->decrypt($user->phone_encrypted);
        if ($userPhone) {
            $this->sender->sendButtons($userPhone,
                "Che tipo di report vuoi inviare a *{$contactName}*?",
                [
                    ['id' => 'report_summary', 'title' => '📋 Riassunto'],
                    ['id' => 'report_full', 'title' => '📊 Completo'],
                ]
            );
            return self::SENT_DIRECTLY;
        }

        return "Che tipo di report vuoi inviare a *{$contactName}*?\n\n1. *Riassunto*\n2. *Completo*";
    }

    private function sendReportStepChooseType(User $user, Conversation $conversation, string $text, string $userPhone): string
    {
        $choice = mb_strtolower(trim($text));
        $type = match ($choice) {
            '1', 'riassunto', 'report_summary' => 'summary',
            '2', 'completo', 'report_full' => 'full',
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
            $conversation->update(['state' => self::STATE_FOLLOW_UP, 'context' => null]);
            return "Contatto non trovato. Riprova.";
        }

        $analysis = $conversation->analysis;
        if (!$analysis) {
            $conversation->update(['state' => self::STATE_IDLE, 'context' => null]);
            return "Analisi non trovata. Inviami una chat da analizzare.";
        }

        // Generate report content
        $reportText = $this->responseService->generateReportSummary($analysis->risk_details, $type);

        $fullReportText = "Ciao {$contactName}! Una persona a te cara ha scelto di condividere con te un report di Olga.\n\n" .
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
        $prevState = $conversation->analysis_id ? self::STATE_FOLLOW_UP : self::STATE_IDLE;
        $conversation->update(['state' => $prevState, 'context' => null]);

        if ($messageId) {
            return "Report inviato a *{$contactName}* ✅";
        }

        return "Non sono riuscito a inviare il report a {$contactName}. Riprova piu' tardi.";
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

            // Notify the owner
            $owner = User::find($pendingContact->user_id);
            if ($owner && $owner->phone_encrypted) {
                $ownerPhone = $this->encryption->decrypt($owner->phone_encrypted);
                $this->sender->sendText($ownerPhone,
                    "✅ *{$contactName}* ha accettato l'invito come contatto fidato!\n\nOra puoi inviarle il report scrivendo *invia report*."
                );
            }

            return "Grazie {$contactName}! ✅\n\n" .
                "Hai confermato la tua disponibilita' a ricevere report da Olga.\n\n" .
                "Riceverai report solo quando la persona che ti ha aggiunto decidera' di condividerli con te.";
        }

        if (in_array($text, ['rifiuto', 'no', 'non accetto'])) {
            $contactName = $this->encryption->decrypt($pendingContact->name_encrypted);
            $pendingContact->delete();

            return "Hai rifiutato la richiesta. Non riceverai report da Olga.\n\n" .
                "Se cambi idea, la persona potra' aggiungerti di nuovo.";
        }

        // Message not related to opt-in, let normal flow handle it
        return null;
    }

    // ==========================================
    // SPECIALIST-SIDE MESSAGE HANDLING
    // ==========================================

    /**
     * Check if this phone number belongs to a specialist.
     * Handles: accept/reject (pending), relay (active), close, no active consultation.
     * Returns response string if handled, null otherwise.
     */
    private function checkSpecialistMessage(string $phone, array $message): ?string
    {
        $phoneHash = $this->anonymization->generatePhoneHash($phone);
        $specialist = Specialist::where('phone_hash', $phoneHash)->first();

        if (!$specialist) {
            return null;
        }

        $rawText = $message['text'] ?? '';
        $text = trim(is_array($rawText) ? ($rawText['body'] ?? '') : $rawText);
        $textLower = mb_strtolower($text);

        // Find the most recent consultation for this specialist
        $consultation = Consultation::with('user')
            ->where('specialist_id', $specialist->id)
            ->whereIn('status', ['pending', 'active'])
            ->latest()
            ->first();

        if (!$consultation) {
            return "Non hai consultazioni attive al momento.";
        }

        // --- PENDING: accept or reject ---
        if ($consultation->status === 'pending') {
            return $this->handleSpecialistPendingResponse($specialist, $consultation, $text, $textLower, $phone);
        }

        // --- ACTIVE: relay or close ---
        if ($consultation->status === 'active') {
            return $this->handleSpecialistActiveResponse($specialist, $consultation, $text, $textLower, $phone);
        }

        return null;
    }

    /**
     * Specialist responds while consultation is pending (accept/reject).
     */
    private function handleSpecialistPendingResponse(
        Specialist $specialist,
        Consultation $consultation,
        string $text,
        string $textLower,
        string $specialistPhone,
    ): string {
        if ($textLower === 'accetto') {
            $consultation->update(['status' => 'active']);

            // Notify user
            $user = $consultation->user;
            if ($user && $user->phone_encrypted) {
                $userPhone = $this->encryption->decrypt($user->phone_encrypted);
                $specialistName = $this->encryption->decrypt($specialist->name_encrypted);
                $specialistTitle = $this->encryption->decrypt($specialist->title_encrypted);

                $userMessage = "Uno specialista e' disponibile! 🎉\n\n" .
                    "Sei in contatto con *{$specialistName}* ({$specialistTitle}).\n\n" .
                    "Tutte le comunicazioni passano attraverso di me in modo anonimo. " .
                    "Lo specialista non conosce il tuo numero ne' la tua identita'.\n\n" .
                    "Scrivi un messaggio e lo inoltrero' allo specialista.\n" .
                    "Scrivi *chiudi* per terminare la sessione.";

                $this->sender->sendText($userPhone, $userMessage);

                // Update user's conversation state to active session
                $conv = Conversation::where('user_id', $user->id)
                    ->where('state', self::STATE_PENDING_SPECIALIST)
                    ->first();

                if ($conv) {
                    $conv->update([
                        'state' => self::STATE_ACTIVE_SPECIALIST_SESSION,
                        'context' => [
                            'consultation_id' => $consultation->id,
                            'specialist_id' => $specialist->id,
                        ],
                        'last_message_at' => now(),
                        'expires_at' => now()->addHours(48),
                    ]);
                }
            }

            return "Hai accettato la richiesta. La persona puo' ora scriverti tramite Olga.\n\n" .
                "Scrivi *chiudi* per terminare la sessione.";
        }

        if ($textLower === 'rifiuto') {
            $consultation->update(['status' => 'rejected', 'closed_at' => now()]);
            $specialist->decrement('active_cases_count');

            // Try next specialist for the user
            $user = $consultation->user;
            if ($user && $user->phone_encrypted) {
                $userPhone = $this->encryption->decrypt($user->phone_encrypted);

                $conv = Conversation::where('user_id', $user->id)
                    ->where('state', self::STATE_PENDING_SPECIALIST)
                    ->first();

                if ($conv) {
                    $context = $conv->context ?? [];
                    $triedSpecialists = $context['tried_specialists'] ?? [];

                    // Find next specialist
                    $nextSpecialist = Specialist::where('is_available', true)
                        ->where('is_verified', true)
                        ->whereColumn('active_cases_count', '<', 'max_active_cases')
                        ->whereNotIn('id', $triedSpecialists)
                        ->orderByDesc('response_rate')
                        ->orderByDesc('avg_rating')
                        ->orderBy('active_cases_count')
                        ->first();

                    if ($nextSpecialist) {
                        // Contact next specialist
                        $summary = $consultation->anonymous_summary;
                        $nextConsultation = Consultation::create([
                            'user_id' => $user->id,
                            'specialist_id' => $nextSpecialist->id,
                            'analysis_id' => $consultation->analysis_id,
                            'status' => 'pending',
                            'anonymous_summary' => $summary,
                            'started_at' => now(),
                        ]);

                        $nextSpecialist->increment('active_cases_count');
                        $nextSpecialist->increment('total_consultations');

                        $nextSpecialistPhone = $this->encryption->decrypt($nextSpecialist->phone_encrypted);
                        $specialistMessage = "Nuova richiesta di supporto.\n\n" .
                            "Riassunto (anonimo):\n{$summary}\n\n" .
                            "Rispondi *accetto* per prendere in carico o *rifiuto* per declinare.\n" .
                            "Hai 5 minuti.";
                        $this->sender->sendText($nextSpecialistPhone, $specialistMessage);

                        $triedSpecialists[] = $nextSpecialist->id;

                        $conv->update([
                            'context' => [
                                'consultation_id' => $nextConsultation->id,
                                'specialist_id' => $nextSpecialist->id,
                                'timeout_at' => now()->addMinutes(self::SPECIALIST_TIMEOUT_MINUTES)->toIso8601String(),
                                'tried_specialists' => $triedSpecialists,
                            ],
                            'last_message_at' => now(),
                        ]);
                    } else {
                        // No more specialists
                        $this->sender->sendText($userPhone,
                            "Nessuno specialista ha risposto. Riprova più tardi.\n\n" .
                            "Se sei in pericolo, chiama il *1522* (antiviolenza) o il *112*."
                        );

                        $conv->update([
                            'state' => self::STATE_MENU,
                            'context' => null,
                            'last_message_at' => now(),
                        ]);
                    }
                }
            }

            return "Hai declinato la richiesta. Grazie per la risposta.";
        }

        // Any other text while pending
        return "Rispondi *accetto* o *rifiuto*.";
    }

    /**
     * Specialist sends a message during active session (relay or close).
     */
    private function handleSpecialistActiveResponse(
        Specialist $specialist,
        Consultation $consultation,
        string $text,
        string $textLower,
        string $specialistPhone,
    ): string {
        // Check if specialist wants to close
        if ($textLower === 'chiudi') {
            $consultation->update(['status' => 'closed', 'closed_at' => now()]);
            $specialist->decrement('active_cases_count');

            // Notify user and transition to rating
            $user = $consultation->user;
            if ($user && $user->phone_encrypted) {
                $userPhone = $this->encryption->decrypt($user->phone_encrypted);
                $specialistName = $this->encryption->decrypt($specialist->name_encrypted);

                $ratingMessage = "La sessione è stata chiusa.\n\n" .
                    "Come valuteresti il supporto ricevuto?\n" .
                    "Scrivi un numero da *1* a *5*.\n\n" .
                    "⭐ 1 = Scarso\n" .
                    "⭐⭐ 2 = Sufficiente\n" .
                    "⭐⭐⭐ 3 = Buono\n" .
                    "⭐⭐⭐⭐ 4 = Molto buono\n" .
                    "⭐⭐⭐⭐⭐ 5 = Eccellente";

                $this->sender->sendText($userPhone, $ratingMessage);

                // Update user's conversation state to pending_rating
                $conv = Conversation::where('user_id', $user->id)
                    ->where('state', self::STATE_ACTIVE_SPECIALIST_SESSION)
                    ->first();

                if ($conv) {
                    $conv->update([
                        'state' => self::STATE_PENDING_RATING,
                        'context' => ['consultation_id' => $consultation->id],
                        'last_message_at' => now(),
                    ]);
                }
            }

            return "Sessione chiusa. Grazie per la tua disponibilita'.";
        }

        // Relay message to user
        $user = $consultation->user;
        if ($user && $user->phone_encrypted) {
            $userPhone = $this->encryption->decrypt($user->phone_encrypted);
            $this->specialistService->forwardToUser($consultation, $text, $userPhone);
        }

        return "Messaggio inoltrato alla persona. ✓";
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
        $tmpFile = tempnam(sys_get_temp_dir(), 'safechat_');
        file_put_contents($tmpFile, $zipContent);

        $zip = new \ZipArchive();
        if ($zip->open($tmpFile) !== true) {
            unlink($tmpFile);
            return null;
        }

        $chatText = null;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_ends_with(mb_strtolower($name), '_chat.txt') || str_ends_with(mb_strtolower($name), '.txt')) {
                $chatText = $zip->getFromIndex($i);
                if ($chatText && preg_match('/\[?\d{2}\/\d{2}\/\d{2,4}/', $chatText)) {
                    break;
                }
            }
        }

        $zip->close();
        unlink($tmpFile);

        return $chatText ?: null;
    }

    // ==========================================
    // HELPERS
    // ==========================================

    private function getMenuText(): string
    {
        return "Ciao! Sono *Olga* 🛡️\n\n" .
            "Sono qui per aiutarti. Cosa vorresti fare?\n\n" .
            "*1.* 💬 Parla con me\n" .
            "*2.* 👩‍⚕️ Parla con uno specialista\n" .
            "*3.* 📎 Carica chat WhatsApp\n\n" .
            "Scrivi il numero o il comando.";
    }

    private function generateAnonymousSummary(?Analysis $analysis): string
    {
        if (!$analysis || !$analysis->risk_details) {
            return "La persona ha richiesto supporto. Non ci sono analisi recenti disponibili.";
        }

        $details = $analysis->risk_details;
        $level = $details['risk_level'] ?? 'unknown';
        $score = $details['score'] ?? 0;
        $patterns = collect($details['matched_patterns'] ?? [])
            ->pluck('label')
            ->implode(', ');

        return "Livello di rischio: {$level} ({$score} punti)\n" .
            "Segnali rilevati: " . ($patterns ?: 'nessuno') . "\n" .
            ($details['immediate_danger'] ?? false ? "ATTENZIONE: possibile pericolo immediato.\n" : '');
    }

    private function sendAndLog(User $user, Conversation $conversation, string $phone, string $text): void
    {
        $result = $this->sender->sendText($phone, $text);

        BotMessage::create([
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
            'direction' => 'outbound',
            'message_type' => 'text',
            'content_encrypted' => $this->encryption->encrypt($text),
            'whatsapp_msg_id' => $result['messages'][0]['id'] ?? null,
        ]);
    }

    private function logOutbound(User $user, Conversation $conversation, string $text, ?string $wamid): void
    {
        BotMessage::create([
            'user_id' => $user->id,
            'conversation_id' => $conversation->id,
            'direction' => 'outbound',
            'message_type' => 'text',
            'content_encrypted' => $this->encryption->encrypt($text),
            'whatsapp_msg_id' => $wamid,
        ]);
    }

    private function getFollowUpHistory(Conversation $conversation): array
    {
        $messages = BotMessage::where('conversation_id', $conversation->id)
            ->orderBy('created_at')
            ->take(20)
            ->get();

        $history = [];
        foreach ($messages as $msg) {
            $decrypted = $this->encryption->decrypt($msg->content_encrypted);
            $role = $msg->direction === 'inbound' ? 'user' : 'assistant';

            if ($msg->direction === 'inbound') {
                $content = json_decode($decrypted, true);
                $text = $content['text']['body'] ?? $content['text'] ?? $decrypted;
                if (is_array($text)) {
                    $text = $text['body'] ?? json_encode($text);
                }
            } else {
                $text = $decrypted;
            }

            if (!empty($text)) {
                $history[] = ['role' => $role, 'content' => (string) $text];
            }
        }

        return $history;
    }
}
