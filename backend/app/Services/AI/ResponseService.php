<?php

namespace App\Services\AI;

class ResponseService
{
    public function __construct(private SeedKitLoader $seedKit) {}

    /**
     * Generate WhatsApp-formatted response from scoring result.
     * Uses ONLY templates from 04_response_templates.json.
     */
    public function generate(array $scoringResult): string
    {
        $data = $this->seedKit->getResponseTemplates();
        $riskLevel = $scoringResult['risk_level'];

        // Get template text (array of alternatives, pick first)
        $templateTexts = $data['templates'][$riskLevel] ?? $data['templates']['none'] ?? [];
        $templateMessage = $templateTexts[0] ?? '';

        // Replace {labels} placeholder with matched pattern labels
        $labels = collect($scoringResult['matched_patterns'] ?? [])
            ->pluck('label')->implode(', ');
        $templateMessage = str_replace('{labels}', $labels ?: 'N/D', $templateMessage);

        // Get allowed actions for this risk level
        $allowedModes = $data['allowed_actions_by_risk'][$riskLevel] ?? [];

        $parts = [];

        // 1. Risk level header
        $emoji = match ($riskLevel) {
            'none' => '⚪',
            'low' => '🟢',
            'medium' => '🟡',
            'high' => '🟠',
            'critical' => '🔴',
            default => '⚪',
        };
        $levelLabel = match ($riskLevel) {
            'none' => 'Nessuno',
            'low' => 'Basso',
            'medium' => 'Medio',
            'high' => 'Alto',
            'critical' => 'Critico',
            default => 'N/D',
        };

        $parts[] = "*Analisi completata* ✅\n";
        $parts[] = "{$emoji} *Livello di rischio: {$levelLabel}* ({$scoringResult['score']} punti)\n";

        // 2. Base template message
        $parts[] = $templateMessage;

        // 3. Explain patterns (if allowed)
        if (in_array('explain_pattern', $allowedModes) && !empty($scoringResult['matched_patterns'])) {
            $parts[] = "\n📊 *Segnali rilevati:*";
            foreach (array_slice($scoringResult['matched_patterns'], 0, 5) as $p) {
                $parts[] = "• {$p['label']}";
            }
        }

        // 4. Safety check questions (if allowed)
        if (in_array('ask_safety_check', $allowedModes)) {
            $safetyQuestions = $templates['safety_check_questions'] ?? [];
            if (!empty($safetyQuestions)) {
                $parts[] = "\n🛡️ *Domanda di sicurezza:*";
                $parts[] = $safetyQuestions[0];
            }
        }

        // 5. Emergency resources (if critical or immediate danger)
        if (in_array('emergency_redirect', $allowedModes) || ($scoringResult['immediate_danger'] ?? false)) {
            $resources = $this->seedKit->getEmergencyResources();
            $parts[] = "\n🆘 *Numeri utili:*";
            $country = collect($resources['countries'] ?? [])->firstWhere('country_code', 'IT');
            foreach (($country['resources'] ?? []) as $resource) {
                $parts[] = "📞 {$resource['phone']} - {$resource['label']}";
            }
        }

        // 6. Offer human operator (if allowed)
        if (in_array('offer_human_operator', $allowedModes)) {
            $parts[] = "\nSe vuoi, posso metterti in contatto con un operatore specializzato.";
        }

        // 7. Footer
        $parts[] = "\n---";
        $parts[] = "Puoi chiedermi dettagli su qualsiasi aspetto dell'analisi.";
        $parts[] = "Scrivi *contatti* per gestire i contatti fidati.";
        $parts[] = "Scrivi *invia report* per condividere questa analisi.";

        return implode("\n", $parts);
    }

    /**
     * Generate a summary for reports sent to trusted contacts.
     */
    public function generateReportSummary(array $scoringResult, string $type = 'summary'): string
    {
        $levelLabel = match ($scoringResult['risk_level']) {
            'none' => 'Nessuno', 'low' => 'Basso', 'medium' => 'Medio',
            'high' => 'Alto', 'critical' => 'Critico', default => 'N/D',
        };

        $parts = ["*Report SafeChat AI*\n"];
        $parts[] = "Livello di rischio: *{$levelLabel}* ({$scoringResult['score']} punti)\n";

        if ($type === 'full' && !empty($scoringResult['matched_patterns'])) {
            $parts[] = "*Segnali rilevati:*";
            foreach ($scoringResult['matched_patterns'] as $p) {
                $parts[] = "• {$p['label']} (rilevato {$p['count']}x)";
            }
        }

        $parts[] = "\n_Questo report e' stato generato da SafeChat AI, uno strumento di supporto. Non costituisce una diagnosi._";

        return implode("\n", $parts);
    }
}
