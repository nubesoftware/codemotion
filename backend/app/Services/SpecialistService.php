<?php

namespace App\Services;

use App\Models\Analysis;
use App\Models\Consultation;
use App\Models\ConsultationMessage;
use App\Models\Specialist;
use App\Models\User;
use App\Services\WhatsApp\MessageSender;

class SpecialistService
{
    public function __construct(
        private EncryptionService $encryption,
        private AnonymizationService $anonymization,
        private MessageSender $sender,
    ) {}

    /**
     * Find best available specialist using ranking algorithm.
     * Excludes specialists in the $exclude array (already tried).
     *
     * Ranking:
     * 1. is_available, is_verified, has capacity
     * 2. ORDER BY: acceptance_rate DESC, avg_rating DESC, avg_response_time ASC, active_cases_count ASC
     */
    public function findBestAvailable(array $excludeIds = []): ?Specialist
    {
        $query = Specialist::where('is_available', true)
            ->where('is_verified', true)
            ->whereColumn('active_cases_count', '<', 'max_active_cases');

        if (!empty($excludeIds)) {
            $query->whereNotIn('id', $excludeIds);
        }

        // Calculate acceptance rate: total_accepted / total_requests (handle 0)
        return $query->orderByRaw('
            CASE WHEN total_requests > 0
                THEN total_accepted / total_requests
                ELSE 0.5 END DESC
        ')
        ->orderByDesc('avg_rating')
        ->orderBy('avg_response_time_minutes')
        ->orderBy('active_cases_count')
        ->first();
    }

    /**
     * Start a new consultation request. Contact the specialist.
     */
    public function requestConsultation(User $user, Specialist $specialist, ?Analysis $analysis = null, array $rejectedIds = []): Consultation
    {
        $summary = $this->generateAnonymousSummary($analysis);

        $consultation = Consultation::create([
            'user_id' => $user->id,
            'specialist_id' => $specialist->id,
            'analysis_id' => $analysis?->id,
            'status' => 'pending',
            'anonymous_summary' => $summary,
            'timeout_at' => now()->addMinutes(5),
            'specialist_notified_at' => now(),
            'rejected_specialists' => $rejectedIds,
            'started_at' => now(),
        ]);

        // Notify specialist
        $specialistPhone = $this->encryption->decrypt($specialist->phone_encrypted);
        $specialistName = $this->encryption->decrypt($specialist->name_encrypted);

        $this->sender->sendText($specialistPhone,
            "📋 *Nuova richiesta di supporto - Olga*\n\n" .
            "*Riassunto (anonimo):*\n{$summary}\n\n" .
            "Rispondi *accetto* per prendere in carico o *rifiuto* per declinare.\n" .
            "⏱️ Hai 5 minuti per rispondere."
        );

        // Update specialist stats
        $specialist->increment('total_requests');
        $specialist->update(['last_active_at' => now()]);

        return $consultation;
    }

    /**
     * Specialist accepts the consultation.
     */
    public function acceptConsultation(Consultation $consultation): void
    {
        $responseTime = now()->diffInMinutes($consultation->specialist_notified_at);

        $consultation->update([
            'status' => 'active',
            'specialist_responded_at' => now(),
        ]);

        $specialist = $consultation->specialist;
        $specialist->increment('active_cases_count');
        $specialist->increment('total_accepted');

        // Update average response time
        $avgTime = Consultation::where('specialist_id', $specialist->id)
            ->whereNotNull('specialist_responded_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(MINUTE, specialist_notified_at, specialist_responded_at)) as avg')
            ->value('avg');

        $specialist->update([
            'avg_response_time_minutes' => round($avgTime, 1),
            'last_active_at' => now(),
        ]);
    }

    /**
     * Specialist rejects the consultation.
     */
    public function rejectConsultation(Consultation $consultation): void
    {
        $consultation->update([
            'status' => 'expired',
            'specialist_responded_at' => now(),
        ]);

        $specialist = $consultation->specialist;
        $specialist->increment('total_rejected');
        $specialist->update(['last_active_at' => now()]);

        // Update response rate
        $this->updateResponseRate($specialist);
    }

    /**
     * Handle timeout (specialist didn't respond in 5 minutes).
     */
    public function handleTimeout(Consultation $consultation): void
    {
        $consultation->update(['status' => 'expired']);

        $specialist = $consultation->specialist;
        $specialist->increment('total_expired');

        // Update response rate
        $this->updateResponseRate($specialist);
    }

    /**
     * Check if a consultation has timed out.
     */
    public function isTimedOut(Consultation $consultation): bool
    {
        return $consultation->status === 'pending'
            && $consultation->timeout_at
            && now()->greaterThan($consultation->timeout_at);
    }

    /**
     * Forward message from user to specialist.
     */
    public function forwardToSpecialist(Consultation $consultation, string $text): void
    {
        ConsultationMessage::create([
            'consultation_id' => $consultation->id,
            'sender_type' => 'user',
            'content_encrypted' => $this->encryption->encrypt($text),
        ]);

        $specialistPhone = $this->encryption->decrypt($consultation->specialist->phone_encrypted);
        $this->sender->sendText($specialistPhone, "*Messaggio dalla persona:*\n\n{$text}");
    }

    /**
     * Forward message from specialist to user.
     */
    public function forwardToUser(Consultation $consultation, string $text, string $userPhone): void
    {
        ConsultationMessage::create([
            'consultation_id' => $consultation->id,
            'sender_type' => 'specialist',
            'content_encrypted' => $this->encryption->encrypt($text),
        ]);

        $name = $this->encryption->decrypt($consultation->specialist->name_encrypted);
        $title = $this->encryption->decrypt($consultation->specialist->title_encrypted);
        $this->sender->sendText($userPhone, "*Risposta da {$name} ({$title}):*\n\n{$text}");
    }

    /**
     * Close consultation and decrement specialist active cases.
     */
    public function closeConsultation(Consultation $consultation): void
    {
        if ($consultation->status === 'active') {
            $consultation->specialist->decrement('active_cases_count');
        }
        $consultation->update(['status' => 'closed', 'closed_at' => now()]);
    }

    /**
     * Save rating and update specialist stats.
     */
    public function saveRating(Consultation $consultation, int $rating): void
    {
        $consultation->update(['rating' => $rating]);

        $specialist = $consultation->specialist;
        $avgRating = Consultation::where('specialist_id', $specialist->id)
            ->whereNotNull('rating')
            ->avg('rating');
        $specialist->update(['avg_rating' => round($avgRating, 1)]);
    }

    private function updateResponseRate(Specialist $specialist): void
    {
        $total = $specialist->total_requests ?: 1;
        $accepted = $specialist->total_accepted;
        $specialist->update(['response_rate' => round(($accepted / $total) * 100, 1)]);
    }

    private function generateAnonymousSummary(?Analysis $analysis): string
    {
        if (!$analysis || !$analysis->risk_details) {
            return "Una persona ha richiesto supporto professionale.";
        }

        $details = $analysis->risk_details;
        $level = $details['risk_level'] ?? 'sconosciuto';
        $score = $details['score'] ?? 0;
        $patterns = collect($details['matched_patterns'] ?? [])->pluck('label')->implode(', ');

        $summary = "Livello di rischio: {$level} ({$score} punti)\n";
        if ($patterns) $summary .= "Segnali rilevati: {$patterns}\n";
        if ($details['immediate_danger'] ?? false) $summary .= "⚠️ POSSIBILE PERICOLO IMMEDIATO\n";

        return $summary;
    }
}
