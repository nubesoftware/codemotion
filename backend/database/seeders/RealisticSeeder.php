<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use App\Models\Analysis;
use App\Models\AuditLog;
use App\Models\BotMessage;
use App\Models\Consultation;
use App\Models\ConsultationMessage;
use App\Models\Conversation;
use App\Models\RiskPattern;
use App\Models\Specialist;
use App\Models\TrustedContact;
use App\Models\User;
use App\Services\AnonymizationService;
use App\Services\EncryptionService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RealisticSeeder extends Seeder
{
    private EncryptionService $enc;
    private AnonymizationService $anon;
    private Carbon $now;

    /**
     * Pattern IDs from the real risk pattern seed, grouped by severity tendency.
     */
    private array $patternsByTier = [
        'low' => [
            'CC_001', 'CC_002', 'CC_003', 'DST_001', 'PSY_001', 'PSY_002',
            'ECO_001', 'ECO_002', 'PSY_011',
        ],
        'medium' => [
            'CC_004', 'CC_005', 'DST_002', 'DST_003', 'PSY_003', 'PSY_004',
            'PSY_005', 'PSY_006', 'PSY_007', 'ECO_003', 'ECO_004', 'PSY_012',
            'CC_006', 'CC_007', 'DST_004',
        ],
        'high' => [
            'PSY_008', 'PSY_009', 'PSY_010', 'THR_001', 'PHY_001', 'PHY_002',
            'SEX_001', 'SEX_002', 'ECO_005', 'ECO_006', 'PSY_013',
        ],
        'critical' => [
            'PHY_003', 'PHY_004', 'PHY_005', 'PHY_006', 'SEX_003', 'SEX_004',
            'SEX_005', 'SEX_006', 'THR_002',
        ],
    ];

    /**
     * Realistic anonymous summaries for consultations (Italian).
     */
    private array $consultationSummaries = [
        'Utente segnala comportamenti di controllo da parte del partner: monitoraggio costante degli spostamenti, accesso forzato al telefono, limitazione dei contatti con amici e familiari. Situazione in corso da circa 6 mesi.',
        'Analisi evidenzia pattern di svalutazione sistematica e gaslighting. Il partner nega episodi documentati nelle chat e accusa l\'utente di inventare. Punteggio di rischio medio-alto.',
        'Utente riferisce escalation di aggressivita\' verbale nell\'ultimo mese. Insulti frequenti, minacce velate di allontanamento dei figli. Presente anche isolamento sociale progressivo.',
        'Chat analizzate mostrano dinamica di love-bombing alternata a periodi di silenzio punitivo. Utente riconosce il pattern ma fatica a interrompere la relazione per dipendenza affettiva.',
        'Situazione di violenza economica: il partner controlla tutte le finanze, impedisce l\'accesso al conto corrente, fornisce somme minime per le spese quotidiane. Utente non ha autonomia economica.',
        'Utente vittima di stalking post-separazione. Ex partner si presenta sotto casa, invia messaggi insistenti, contatta amici comuni per ottenere informazioni. Denuncia gia\' presentata.',
        'Analisi rivela pattern di manipolazione attraverso i figli. Il partner usa i bambini come strumento di ricatto emotivo e minaccia l\'affido esclusivo.',
        'Utente segnala violenza psicologica sul posto di lavoro combinata a violenza domestica. Doppia situazione di controllo che genera grave stato d\'ansia e insonnia.',
        'Chat mostrano escalation: dai commenti svalutanti si e\' passati a minacce esplicite nell\'ultima settimana. Utente teme per la propria incolumita\'. Necessario intervento urgente.',
        'Utente in fase di separazione subisce pressioni costanti per tornare insieme. Il partner alterna suppliche e minacce. Presente controllo dei social media e tentativi di isolamento.',
        'Situazione di violenza assistita: i figli minori sono esposti ai litigi e alle aggressioni verbali. Utente preoccupata per l\'impatto sui bambini.',
        'Analisi evidenzia ciclo tipico della violenza: tensione crescente, esplosione, luna di miele. Utente riconosce il pattern dopo la terza analisi inviata alla piattaforma.',
        'Utente riferisce controllo coercitivo progressivo durato anni. Solo recentemente ha riconosciuto la natura abusiva della relazione grazie al confronto con il chatbot.',
        'Partner limita l\'uso del telefono e dei social media. Utente riesce a comunicare solo in orari specifici quando il partner e\' assente. Richiesta di consulenza legale urgente.',
        'Utente vittima di revenge porn: l\'ex partner minaccia di diffondere foto intime. Stato di forte angoscia e vergogna. Necessario supporto legale e psicologico.',
        'Situazione di isolamento sociale avanzato. Utente non ha piu\' contatti con la famiglia d\'origine e con le amiche. Unica fonte di interazione e\' il partner controllante.',
        'Chat analizzate mostrano uso sistematico del gaslighting: il partner riscrive la realta\' degli eventi, nega cose dette in precedenza, accusa l\'utente di essere pazza.',
        'Utente segnala peggioramento dopo tentativo di lasciare il partner. Riceve messaggi intimidatori continui. Teme ripercussioni sul lavoro dove il partner conosce i colleghi.',
        'Analisi con rischio critico: presenti minacce di morte e precedenti episodi di violenza fisica. Utente necessita piano di sicurezza immediato.',
        'Utente in situazione di co-dipendenza riconosce il pattern grazie all\'analisi. Chiede supporto per intraprendere un percorso di uscita graduale dalla relazione.',
        'Partner utilizza tecniche di svalutazione costante: critiche all\'aspetto fisico, alle capacita\' genitoriali, all\'intelligenza. Autostima dell\'utente gravemente compromessa.',
        'Utente segnala che il partner controlla le sue amicizie e le vieta di uscire da sola. Quando esce, deve fornire prove fotografiche di dove si trova.',
        'Situazione di violenza economica e psicologica combinate. Il partner ha fatto debiti a nome dell\'utente e la ricatta con la minaccia di rovinarle il credito.',
        'Utente ha gia\' lasciato il partner abusante da 2 settimane ma subisce pressioni continue dalla famiglia del partner. Necessita supporto per mantenere la decisione.',
        'Analisi evidenzia pattern di triangolazione: il partner coinvolge terze persone per manipolare l\'utente. Dinamica narcisistica con devaluation e discard ricorrenti.',
        'Utente riferisce episodio di violenza fisica avvenuto 3 giorni fa. Ha documentato i lividi con foto. Chiede orientamento su come procedere con la denuncia.',
        'Chat mostrano progressivo isolamento dall\'ambiente lavorativo: il partner la chiama decine di volte al giorno durante l\'orario di lavoro, si presenta in ufficio senza preavviso.',
        'Utente giovane (riferisce di avere circa 20 anni) in prima relazione sentimentale. Non riconosce i segnali di controllo come abuso. Analisi utile per presa di coscienza.',
        'Situazione complessa: utente e partner sono entrambi genitori di figli da relazioni precedenti. Il partner usa i figli come leva in modo incrociato. Necessaria consulenza familiare.',
        'Utente riferisce che il partner ha installato app di tracciamento sul suo telefono senza consenso. Monitoraggio continuo di posizione, messaggi e chiamate.',
    ];

    /**
     * Specialist notes for closed consultations (Italian).
     */
    private array $specialistNotes = [
        'Situazione monitorata. Utente consapevole dei rischi. Forniti strumenti di safety planning.',
        'Suggerito percorso di psicoterapia individuale. Utente motivata al cambiamento.',
        'Orientamento legale fornito. Utente informata sui diritti e sulle procedure.',
        'Piano di sicurezza condiviso. Contatti utili forniti (CAV, 1522, forze dell\'ordine).',
        'Utente in fase di elaborazione. Supporto continuativo consigliato.',
        'Situazione critica. Segnalato al CAV di zona per presa in carico.',
        'Consulenza completata. Utente ha deciso di procedere con la denuncia.',
        'Fornito supporto di primo livello. Rinvio a collega specializzato in EMDR.',
        'Utente ha bisogno di supporto legale per separazione. Collegata con avvocato della rete.',
        'Follow-up programmato tra 7 giorni. Utente stabile ma necessita monitoraggio.',
    ];

    /**
     * Feedback texts from users (Italian).
     */
    private array $feedbackTexts = [
        'Molto professionale e disponibile. Mi sono sentita ascoltata per la prima volta.',
        'Grazie per l\'aiuto. Finalmente ho capito che non e\' colpa mia.',
        'Consulenza utilissima. Ora ho un piano per uscire da questa situazione.',
        'Ottimo supporto. Mi ha dato la forza di andare avanti.',
        'Competente e empatica. Consiglio vivamente.',
        'Mi ha aiutata a vedere le cose con chiarezza. Grazie.',
        'Disponibile e paziente. Ha risposto a tutte le mie domande.',
        'Un punto di riferimento importante. Mi sento meno sola.',
        'Professionalita\' e umanita\'. Esattamente quello di cui avevo bisogno.',
        'Grazie per avermi indicato la strada. Non sapevo da dove cominciare.',
        null, // some users don't leave feedback text
        null,
        null,
        null,
    ];

    public function run(): void
    {
        $this->enc = app(EncryptionService::class);
        $this->anon = app(AnonymizationService::class);
        $this->now = Carbon::now();

        // Ensure prerequisites are seeded
        if (AdminUser::count() === 0) {
            $this->call(AdminUserSeeder::class);
        }
        if (Specialist::count() === 0) {
            $this->call(SpecialistSeeder::class);
        }
        if (RiskPattern::count() === 0) {
            $this->call(RiskPatternSeeder::class);
        }

        $this->command->info('Seeding realistic data for Olga platform...');

        $users = $this->seedUsers(80);
        $this->command->info('  Created ' . count($users) . ' users.');

        $analyses = $this->seedAnalyses($users, 150);
        $this->command->info('  Created ' . count($analyses) . ' analyses.');

        $conversations = $this->seedConversations($users, $analyses);
        $this->command->info('  Created ' . count($conversations) . ' conversations.');

        $consultations = $this->seedConsultations($users, $analyses, 40);
        $this->command->info('  Created ' . count($consultations) . ' consultations.');

        $this->seedAuditLogs(30);
        $this->command->info('  Created 30 audit log entries.');

        $this->updateSpecialistStats();
        $this->command->info('  Updated specialist stats.');

        $this->command->info('Realistic seeder completed.');
    }

    // -------------------------------------------------------------------------
    // Users
    // -------------------------------------------------------------------------

    private function seedUsers(int $count): array
    {
        $users = [];
        $blockedIndices = [rand(0, $count - 1)];
        while (count($blockedIndices) < 3) {
            $idx = rand(0, $count - 1);
            if (!in_array($idx, $blockedIndices)) {
                $blockedIndices[] = $idx;
            }
        }

        for ($i = 0; $i < $count; $i++) {
            $phone = '39' . rand(320, 399) . str_pad(rand(0, 9999999), 7, '0', STR_PAD_LEFT);
            $firstSeen = $this->randomDateInLastDays(30);
            $lastActive = $this->randomDateBetween($firstSeen, $this->now);

            $user = User::create([
                'user_key'       => $this->anon->generateUserKey($phone),
                'phone_encrypted' => $this->enc->encrypt($phone),
                'display_name'   => null,
                'language'       => 'it',
                'settings'       => null,
                'first_seen_at'  => $firstSeen,
                'last_active_at' => $lastActive,
                'is_blocked'     => in_array($i, $blockedIndices),
            ]);

            $users[] = $user;
        }

        return $users;
    }

    // -------------------------------------------------------------------------
    // Analyses
    // -------------------------------------------------------------------------

    private function seedAnalyses(array $users, int $count): array
    {
        // Build risk distribution: none(40), low(35), medium(35), high(25), critical(15)
        $riskDistribution = array_merge(
            array_fill(0, 40, 'none'),
            array_fill(0, 35, 'low'),
            array_fill(0, 35, 'medium'),
            array_fill(0, 25, 'high'),
            array_fill(0, 15, 'critical')
        );
        shuffle($riskDistribution);

        // Status distribution: completed(130), processing(10), failed(5), pending(5)
        $statusDistribution = array_merge(
            array_fill(0, 130, 'completed'),
            array_fill(0, 10, 'processing'),
            array_fill(0, 5, 'failed'),
            array_fill(0, 5, 'pending')
        );
        shuffle($statusDistribution);

        $analyses = [];

        for ($i = 0; $i < $count; $i++) {
            // Assign to a user — heavier users get more analyses
            $user = $this->weightedRandomUser($users);

            $status = $statusDistribution[$i];
            $riskLevel = $riskDistribution[$i];

            $createdAt = $this->randomDateInLastDays(30, true); // weight towards recent
            $startedAt = ($status !== 'pending')
                ? (clone $createdAt)->addSeconds(rand(1, 30))
                : null;
            $completedAt = ($status === 'completed')
                ? (clone $startedAt)->addSeconds(rand(5, 120))
                : null;

            // Score ranges per level
            $riskScore = null;
            $riskDetails = null;
            if ($status === 'completed') {
                $riskScore = $this->scoreForLevel($riskLevel);
                $riskDetails = $this->buildRiskDetails($riskLevel, $riskScore);
            }

            $messageCount = rand(5, 200);
            $dateRangeStart = (clone $createdAt)->subDays(rand(7, 180));
            $dateRangeEnd = (clone $dateRangeStart)->addDays(rand(3, 60));

            $sourceText = $this->enc->encrypt('[Chat anonimizzata - ' . $messageCount . ' messaggi analizzati]');
            $summaryEncrypted = ($status === 'completed')
                ? $this->enc->encrypt($this->generateAnalysisSummary($riskLevel, $riskScore))
                : null;

            $errorMessage = ($status === 'failed')
                ? $this->pickRandom([
                    'Timeout durante l\'analisi AI: il servizio non ha risposto entro 60 secondi.',
                    'Errore nel parsing dei messaggi: formato non riconosciuto.',
                    'Servizio AI temporaneamente non disponibile. Riprovare.',
                    'Numero insufficiente di messaggi per un\'analisi affidabile.',
                    'Errore interno del servizio di analisi.',
                ])
                : null;

            $analysis = Analysis::create([
                'user_id'                => $user->id,
                'status'                 => $status,
                'source_text_encrypted'  => $sourceText,
                'risk_score'             => $riskScore,
                'risk_level'             => ($status === 'completed') ? $riskLevel : null,
                'risk_details'           => $riskDetails,
                'summary_encrypted'      => $summaryEncrypted,
                'language'               => 'it',
                'message_count'          => $messageCount,
                'date_range'             => [
                    'from' => $dateRangeStart->toDateString(),
                    'to'   => $dateRangeEnd->toDateString(),
                ],
                'metadata'               => [
                    'platform'    => 'whatsapp',
                    'bot_version' => '1.2.' . rand(0, 5),
                ],
                'started_at'             => $startedAt,
                'completed_at'           => $completedAt,
                'error_message'          => $errorMessage,
                'created_at'             => $createdAt,
                'updated_at'             => $completedAt ?? $startedAt ?? $createdAt,
            ]);

            $analyses[] = $analysis;
        }

        return $analyses;
    }

    // -------------------------------------------------------------------------
    // Conversations
    // -------------------------------------------------------------------------

    private function seedConversations(array $users, array $analyses): array
    {
        $conversations = [];

        // Map user_id => analyses for linking
        $analysesByUser = [];
        foreach ($analyses as $a) {
            $analysesByUser[$a->user_id][] = $a;
        }

        // State distribution — mostly idle
        $states = array_merge(
            array_fill(0, 65, 'idle'),
            array_fill(0, 8, 'awaiting_upload'),
            array_fill(0, 4, 'chat_ai'),
            array_fill(0, 3, 'follow_up')
        );

        foreach ($users as $i => $user) {
            $state = $states[$i % count($states)];
            $latestAnalysis = $analysesByUser[$user->id][0] ?? null;

            $lastMessageAt = $this->randomDateBetween(
                $user->first_seen_at,
                $user->last_active_at
            );

            $conversation = Conversation::create([
                'user_id'        => $user->id,
                'analysis_id'    => $latestAnalysis?->id,
                'state'          => $state,
                'context'        => [
                    'step'          => ($state === 'idle') ? null : 'active',
                    'analysis_count' => count($analysesByUser[$user->id] ?? []),
                ],
                'last_message_at' => $lastMessageAt,
                'expires_at'      => ($state !== 'idle')
                    ? (clone $lastMessageAt)->addHours(24)
                    : null,
                'created_at'      => $user->first_seen_at,
                'updated_at'      => $lastMessageAt,
            ]);

            $conversations[] = $conversation;

            // Seed a few bot messages per conversation
            $this->seedBotMessages($user, $conversation);
        }

        return $conversations;
    }

    // -------------------------------------------------------------------------
    // Bot Messages (a few per conversation for realism)
    // -------------------------------------------------------------------------

    private function seedBotMessages(User $user, Conversation $conversation): void
    {
        $greetings = [
            'Ciao, sono Olga. Sono qui per aiutarti a capire se la tua relazione presenta segnali di pericolo. Tutto quello che condividi resta anonimo e protetto.',
            'Benvenuta. Puoi inviarmi uno screenshot o un testo della conversazione che ti preoccupa, e lo analizzeremo insieme.',
            'Ciao! Ricorda: non sei sola. Puoi inviarmi i messaggi che ti preoccupano quando vuoi.',
        ];

        $userMessages = [
            'Ciao, ho bisogno di aiuto.',
            'Vorrei far analizzare delle chat.',
            'Il mio partner si comporta in modo strano.',
            'Non so se quello che vivo e\' normale.',
            'Ho paura.',
        ];

        $msgCount = rand(2, 6);
        $baseTime = $conversation->created_at;

        for ($m = 0; $m < $msgCount; $m++) {
            $isInbound = ($m % 2 === 0);
            $msgTime = (clone $baseTime)->addMinutes($m * rand(1, 30));

            BotMessage::create([
                'user_id'           => $user->id,
                'conversation_id'   => $conversation->id,
                'direction'         => $isInbound ? 'inbound' : 'outbound',
                'message_type'      => 'text',
                'content_encrypted' => $this->enc->encrypt(
                    $isInbound
                        ? $this->pickRandom($userMessages)
                        : $this->pickRandom($greetings)
                ),
                'whatsapp_msg_id'   => 'wamid.' . Str::random(32),
                'metadata'          => null,
                'created_at'        => $msgTime,
            ]);
        }
    }

    // -------------------------------------------------------------------------
    // Consultations
    // -------------------------------------------------------------------------

    private function seedConsultations(array $users, array $analyses, int $count): array
    {
        $specialists = Specialist::where('is_verified', true)->get();
        if ($specialists->isEmpty()) {
            $this->command->warn('No verified specialists found. Skipping consultations.');
            return [];
        }

        // Filter to completed analyses with medium+ risk for consultation candidates
        $eligibleAnalyses = collect($analyses)->filter(function ($a) {
            return $a->status === 'completed'
                && in_array($a->risk_level, ['medium', 'high', 'critical']);
        })->values();

        // Status distribution: 25 closed, 5 active, 5 pending, 5 expired
        $statusDistribution = array_merge(
            array_fill(0, 25, 'closed'),
            array_fill(0, 5, 'active'),
            array_fill(0, 5, 'pending'),
            array_fill(0, 5, 'expired')
        );
        shuffle($statusDistribution);

        $consultations = [];

        for ($i = 0; $i < $count; $i++) {
            $status = $statusDistribution[$i];
            $specialist = $specialists->random();

            // Pick a user that has an eligible analysis, or any user
            $analysis = $eligibleAnalyses->isNotEmpty()
                ? $eligibleAnalyses->random()
                : null;
            $user = $analysis
                ? collect($users)->firstWhere('id', $analysis->user_id)
                : $this->pickRandom($users);

            $createdAt = $this->randomDateInLastDays(25, true);
            $startedAt = in_array($status, ['active', 'closed'])
                ? (clone $createdAt)->addMinutes(rand(5, 120))
                : null;
            $closedAt = ($status === 'closed')
                ? (clone $startedAt)->addHours(rand(1, 72))
                : null;
            $timeoutAt = ($status === 'expired')
                ? (clone $createdAt)->addHours(48)
                : null;
            $notifiedAt = ($status !== 'pending')
                ? (clone $createdAt)->addSeconds(rand(5, 60))
                : null;
            $respondedAt = in_array($status, ['active', 'closed'])
                ? (clone $notifiedAt)->addMinutes(rand(3, 180))
                : null;

            // Rating and feedback for closed consultations
            $rating = null;
            $feedbackText = null;
            if ($status === 'closed') {
                // Mostly 4-5, some 3, rare 1-2
                $ratingWeights = [1, 2, 3, 3, 4, 4, 4, 4, 5, 5, 5, 5, 5, 5];
                $rating = $this->pickRandom($ratingWeights);
                $feedbackText = $this->pickRandom($this->feedbackTexts);
            }

            $consultation = Consultation::create([
                'user_id'                => $user->id,
                'specialist_id'          => $specialist->id,
                'analysis_id'            => $analysis?->id,
                'status'                 => $status,
                'anonymous_summary'      => $this->pickRandom($this->consultationSummaries),
                'specialist_notes'       => ($status === 'closed')
                    ? $this->pickRandom($this->specialistNotes)
                    : null,
                'rating'                 => $rating,
                'feedback_text'          => $feedbackText,
                'started_at'             => $startedAt,
                'closed_at'              => $closedAt,
                'timeout_at'             => $timeoutAt,
                'specialist_notified_at' => $notifiedAt,
                'specialist_responded_at' => $respondedAt,
                'rejected_specialists'   => null,
                'created_at'             => $createdAt,
            ]);

            // Add a few messages to active and closed consultations
            if (in_array($status, ['active', 'closed'])) {
                $this->seedConsultationMessages($consultation, $startedAt);
            }

            $consultations[] = $consultation;
        }

        return $consultations;
    }

    // -------------------------------------------------------------------------
    // Consultation Messages
    // -------------------------------------------------------------------------

    private function seedConsultationMessages(Consultation $consultation, Carbon $startedAt): void
    {
        $userMsgs = [
            'Grazie per la disponibilita\'. Ho bisogno di capire come procedere.',
            'Il mio partner controlla ogni mio movimento. Non so cosa fare.',
            'Ho paura di denunciare. Cosa succede se lui lo scopre?',
            'Posso chiederle un consiglio sulla separazione?',
            'Non riesco a dormire, sono sempre in ansia.',
            'I miei figli vedono tutto. Sono preoccupata per loro.',
            'Ha senso raccogliere prove? Come faccio?',
        ];

        $specialistMsgs = [
            'Capisco la sua preoccupazione. Innanzitutto, e\' importante sapere che non e\' sola in questo percorso.',
            'La denuncia e\' un suo diritto. Posso spiegarle i passaggi e le tutele previste dalla legge.',
            'Per i bambini, esistono percorsi di supporto specifici. Posso indirizzarla verso servizi competenti.',
            'Raccogliere documentazione e\' importante. Le suggerisco di conservare screenshot e messaggi in un luogo sicuro.',
            'Un primo passo potrebbe essere contattare il Centro Anti Violenza piu\' vicino. Posso darle i riferimenti.',
            'E\' fondamentale costruire un piano di sicurezza. Ne parliamo insieme?',
        ];

        $msgCount = rand(3, 8);
        $msgTime = clone $startedAt;

        for ($m = 0; $m < $msgCount; $m++) {
            $isUser = ($m % 2 === 0);
            $msgTime = (clone $msgTime)->addMinutes(rand(2, 60));

            ConsultationMessage::create([
                'consultation_id'  => $consultation->id,
                'sender_type'      => $isUser ? 'user' : 'specialist',
                'content_encrypted' => $this->enc->encrypt(
                    $isUser
                        ? $this->pickRandom($userMsgs)
                        : $this->pickRandom($specialistMsgs)
                ),
                'created_at'       => $msgTime,
            ]);
        }
    }

    // -------------------------------------------------------------------------
    // Audit Logs
    // -------------------------------------------------------------------------

    private function seedAuditLogs(int $count): void
    {
        $adminUser = AdminUser::first();
        if (!$adminUser) {
            return;
        }

        $actions = [
            [
                'action'      => 'user.blocked',
                'entity_type' => 'App\\Models\\User',
                'details_fn'  => fn () => ['reason' => $this->pickRandom([
                    'Uso improprio della piattaforma',
                    'Contenuti inappropriati ripetuti',
                    'Sospetto utilizzo automatizzato',
                ])],
            ],
            [
                'action'      => 'user.blocked',
                'entity_type' => 'App\\Models\\User',
                'details_fn'  => fn () => ['reason' => 'Violazione termini di servizio'],
            ],
            [
                'action'      => 'pattern.created',
                'entity_type' => 'App\\Models\\RiskPattern',
                'details_fn'  => fn () => [
                    'pattern_id' => $this->pickRandom(['PSY_013', 'ECO_006', 'SEX_006']),
                    'label'      => 'Nuovo pattern aggiunto',
                ],
            ],
            [
                'action'      => 'pattern.updated',
                'entity_type' => 'App\\Models\\RiskPattern',
                'details_fn'  => fn () => [
                    'pattern_id' => $this->pickRandom(['CC_001', 'PSY_002', 'THR_001', 'DST_002']),
                    'changes'    => ['severity_base' => 'aggiornato', 'examples_positive' => 'ampliati'],
                ],
            ],
            [
                'action'      => 'pattern.updated',
                'entity_type' => 'App\\Models\\RiskPattern',
                'details_fn'  => fn () => [
                    'pattern_id' => $this->pickRandom(['PSY_005', 'CC_003', 'ECO_002']),
                    'changes'    => ['linguistic_markers' => 'aggiornati'],
                ],
            ],
            [
                'action'      => 'specialist.verified',
                'entity_type' => 'App\\Models\\Specialist',
                'details_fn'  => fn () => [
                    'verification' => 'Documenti verificati',
                    'notes'        => 'Albo professionale controllato',
                ],
            ],
            [
                'action'      => 'specialist.verified',
                'entity_type' => 'App\\Models\\Specialist',
                'details_fn'  => fn () => [
                    'verification' => 'Credenziali confermate',
                ],
            ],
        ];

        $ipAddresses = [
            '192.168.1.100', '10.0.0.15', '172.16.0.42',
            '93.42.158.201', '151.67.23.89', '2.234.105.77',
        ];

        $userAgents = [
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36',
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/121.0.0.0 Safari/537.36',
            'Mozilla/5.0 (X11; Linux x86_64; rv:122.0) Gecko/20100101 Firefox/122.0',
        ];

        // Entity IDs: grab real IDs where possible
        $userIds = User::pluck('id')->toArray();
        $patternIds = RiskPattern::pluck('id')->toArray();
        $specialistIds = Specialist::pluck('id')->toArray();

        for ($i = 0; $i < $count; $i++) {
            $template = $this->pickRandom($actions);
            $entityType = $template['entity_type'];

            $entityId = match ($entityType) {
                'App\\Models\\User'        => $this->pickRandom($userIds),
                'App\\Models\\RiskPattern'  => $this->pickRandom($patternIds),
                'App\\Models\\Specialist'   => $this->pickRandom($specialistIds),
                default                     => null,
            };

            AuditLog::create([
                'admin_user_id' => $adminUser->id,
                'action'        => $template['action'],
                'entity_type'   => $entityType,
                'entity_id'     => $entityId,
                'details'       => ($template['details_fn'])(),
                'ip_address'    => $this->pickRandom($ipAddresses),
                'user_agent'    => $this->pickRandom($userAgents),
                'created_at'    => $this->randomDateInLastDays(30),
            ]);
        }
    }

    // -------------------------------------------------------------------------
    // Update Specialist Stats
    // -------------------------------------------------------------------------

    private function updateSpecialistStats(): void
    {
        $specialists = Specialist::all();

        foreach ($specialists as $specialist) {
            $consultations = Consultation::where('specialist_id', $specialist->id);

            $totalConsultations = $consultations->count();
            $closedWithRating = Consultation::where('specialist_id', $specialist->id)
                ->where('status', 'closed')
                ->whereNotNull('rating');
            $avgRating = $closedWithRating->avg('rating');

            $activeCases = Consultation::where('specialist_id', $specialist->id)
                ->where('status', 'active')
                ->count();

            $totalRequests = $totalConsultations;
            $totalAccepted = Consultation::where('specialist_id', $specialist->id)
                ->whereIn('status', ['active', 'closed'])
                ->count();
            $totalExpired = Consultation::where('specialist_id', $specialist->id)
                ->where('status', 'expired')
                ->count();

            $responseRate = ($totalRequests > 0)
                ? round(($totalAccepted / $totalRequests) * 100, 1)
                : $specialist->response_rate; // keep seeded value if no new consultations

            $specialist->update([
                'total_consultations'    => ($specialist->total_consultations ?? 0) + $totalConsultations,
                'avg_rating'             => $avgRating ? round($avgRating, 1) : $specialist->avg_rating,
                'response_rate'          => $responseRate,
                'active_cases_count'     => $activeCases,
                'total_requests'         => ($specialist->total_requests ?? 0) + $totalRequests,
                'total_accepted'         => ($specialist->total_accepted ?? 0) + $totalAccepted,
                'total_expired'          => ($specialist->total_expired ?? 0) + $totalExpired,
            ]);
        }
    }

    // =========================================================================
    // Helper Methods
    // =========================================================================

    /**
     * Generate a random date within the last N days, optionally weighted towards recent.
     */
    private function randomDateInLastDays(int $days, bool $weightRecent = false): Carbon
    {
        if ($weightRecent) {
            // Quadratic weight towards recent dates
            $r = mt_rand(0, 10000) / 10000;
            $daysAgo = (int) round($days * (1 - ($r * $r)));
        } else {
            $daysAgo = rand(0, $days);
        }

        $date = (clone $this->now)->subDays($daysAgo);

        // Slightly more activity on weekdays
        if ($weightRecent && $date->isWeekend() && rand(1, 100) <= 30) {
            $date = $date->subDay(); // shift to Friday
            if ($date->isSunday()) {
                $date = $date->subDays(2);
            }
        }

        // Add random hour/minute/second
        $date->setTime(rand(7, 23), rand(0, 59), rand(0, 59));

        return $date;
    }

    /**
     * Random date between two dates.
     */
    private function randomDateBetween(Carbon $start, Carbon $end): Carbon
    {
        $diffSeconds = max(1, $end->diffInSeconds($start));
        return (clone $start)->addSeconds(rand(0, $diffSeconds));
    }

    /**
     * Pick a random element from an array.
     */
    private function pickRandom(array $items): mixed
    {
        return $items[array_rand($items)];
    }

    /**
     * Weighted random user selection — some users are "power users" with more analyses.
     */
    private function weightedRandomUser(array $users): User
    {
        // 30% chance of picking from the first 15 users ("power users")
        if (rand(1, 100) <= 30 && count($users) >= 15) {
            return $users[rand(0, 14)];
        }
        return $this->pickRandom($users);
    }

    /**
     * Generate a risk score for a given level.
     */
    private function scoreForLevel(string $level): int
    {
        return match ($level) {
            'none'     => rand(0, 2),
            'low'      => rand(3, 6),
            'medium'   => rand(7, 11),
            'high'     => rand(12, 17),
            'critical' => rand(18, 25),
        };
    }

    /**
     * Build a realistic risk_details JSON structure.
     */
    private function buildRiskDetails(string $level, int $score): array
    {
        $matchedPatterns = [];
        $patternCount = match ($level) {
            'none'     => rand(0, 1),
            'low'      => rand(1, 3),
            'medium'   => rand(2, 5),
            'high'     => rand(3, 7),
            'critical' => rand(5, 10),
        };

        // Pick patterns from appropriate tiers
        $tierPools = match ($level) {
            'none'     => ['low'],
            'low'      => ['low', 'medium'],
            'medium'   => ['low', 'medium', 'high'],
            'high'     => ['medium', 'high', 'critical'],
            'critical' => ['high', 'critical'],
        };

        $usedPatterns = [];
        for ($p = 0; $p < $patternCount; $p++) {
            $tier = $this->pickRandom($tierPools);
            $pool = $this->patternsByTier[$tier];
            $patternId = $this->pickRandom($pool);

            if (in_array($patternId, $usedPatterns)) {
                continue;
            }
            $usedPatterns[] = $patternId;

            $matchedPatterns[] = [
                'pattern_id'  => $patternId,
                'occurrences' => rand(1, 15),
                'confidence'  => round(rand(55, 98) / 100, 2),
                'severity'    => match ($tier) {
                    'low'      => rand(1, 3),
                    'medium'   => rand(3, 5),
                    'high'     => rand(5, 8),
                    'critical' => rand(7, 10),
                },
            ];
        }

        return [
            'matched_patterns'   => $matchedPatterns,
            'total_score'        => $score,
            'risk_level'         => $level,
            'analysis_version'   => '2.1.0',
            'model'              => 'gpt-4o',
            'processing_time_ms' => rand(800, 8000),
        ];
    }

    /**
     * Generate a realistic analysis summary text.
     */
    private function generateAnalysisSummary(string $level, int $score): string
    {
        $summaries = [
            'none' => [
                'L\'analisi dei messaggi non evidenzia segnali significativi di rischio. La comunicazione appare equilibrata e rispettosa tra i partecipanti.',
                'Non sono stati rilevati pattern di violenza psicologica o comportamenti di controllo nella conversazione analizzata.',
                'La chat analizzata non presenta indicatori di pericolo. I toni sono generalmente pacifici e collaborativi.',
            ],
            'low' => [
                'Sono stati rilevati alcuni segnali di possibile disagio nella comunicazione. Si osservano toni occasionalmente svalutanti ma non sistematici. Si consiglia attenzione.',
                'L\'analisi rileva lievi indicatori di dinamica asimmetrica nella relazione. Presenti commenti sporadici a carattere controllante. Monitoraggio consigliato.',
                'Rilevati alcuni pattern di comunicazione passivo-aggressiva. Non emergono segnali di rischio immediato ma si suggerisce di continuare a osservare la dinamica.',
            ],
            'medium' => [
                'L\'analisi evidenzia pattern ricorrenti di svalutazione e controllo. Presenti tentativi di isolamento sociale e monitoraggio degli spostamenti. Si raccomanda un approfondimento con un professionista.',
                'Rilevati segnali significativi di manipolazione emotiva, inclusi episodi di gaslighting e silenzi punitivi. Il livello di rischio richiede attenzione professionale.',
                'La conversazione mostra dinamiche di potere sbilanciate con limitazione dell\'autonomia decisionale. Pattern di controllo economico e sociale presenti. Consulenza specialistica raccomandata.',
            ],
            'high' => [
                'Rischio elevato: rilevati pattern multipli di violenza psicologica sistematica. Presenti minacce velate, isolamento forzato e manipolazione attraverso i figli. Intervento professionale urgentemente raccomandato.',
                'L\'analisi mostra un quadro preoccupante con escalation della violenza verbale e tentativi di controllo totale. Segnali di potenziale pericolo fisico. Contattare un Centro Anti Violenza.',
                'Rilevati comportamenti coercitivi gravi: stalking digitale, minacce economiche e isolamento sociale avanzato. Piano di sicurezza necessario. Si raccomanda contatto con il 1522.',
            ],
            'critical' => [
                'RISCHIO CRITICO: rilevate minacce esplicite alla sicurezza fisica. Presente escalation rapida della violenza. Piano di sicurezza immediato necessario. Contattare le forze dell\'ordine se in pericolo immediato. Numero Anti Violenza: 1522.',
                'Situazione di estremo pericolo: le comunicazioni contengono minacce di morte e riferimenti a violenza fisica pregressa. Attivare immediatamente il piano di emergenza. 1522 - Numero Anti Violenza e Stalking.',
                'EMERGENZA: pattern multipli di violenza fisica e psicologica con escalation critica. Rischio concreto per l\'incolumita\'. Necessario intervento immediato: 112 o 1522.',
            ],
        ];

        $levelSummaries = $summaries[$level] ?? $summaries['none'];
        return $this->pickRandom($levelSummaries) . " [Punteggio di rischio: {$score}]";
    }
}
