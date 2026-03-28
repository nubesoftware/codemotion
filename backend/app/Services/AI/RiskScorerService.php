<?php

namespace App\Services\AI;

class RiskScorerService
{
    public function __construct(private SeedKitLoader $seedKit) {}

    /**
     * Calculate risk score from extracted signals.
     *
     * Algorithm (from PROMPT_MASTER_CODEX):
     * score = SUM(severity_base per pattern unico)
     *       + bonus ripetizione (+1 per occorrenza extra, max +3)
     *       + bonus combinazioni (da 03_pattern_combinations.json)
     */
    public function score(array $signals): array
    {
        $patterns = $this->seedKit->getPatterns();
        $combinations = $this->seedKit->getCombinations();

        // 1. Group signals by pattern_id
        $patternHits = [];
        foreach ($signals as $signal) {
            $pid = $signal['pattern_id'];
            if (!isset($patterns[$pid])) continue; // skip unknown patterns

            if (!isset($patternHits[$pid])) {
                $patternHits[$pid] = [
                    'count' => 0,
                    'signals' => [],
                    'severity' => $patterns[$pid]['severity_base'],
                ];
            }
            $patternHits[$pid]['count']++;
            $patternHits[$pid]['signals'][] = $signal;
        }

        if (empty($patternHits)) {
            return $this->buildResult(0, 'none', [], [], false, false);
        }

        // 2. Base score: sum of severity_base for each unique pattern
        $score = array_sum(array_column($patternHits, 'severity'));

        // 3. Repetition bonus: +1 per extra occurrence (max +3 per pattern)
        foreach ($patternHits as $hit) {
            if ($hit['count'] > 1) {
                $score += min($hit['count'] - 1, 3);
            }
        }

        // 4. Combination bonuses (from 03_pattern_combinations.json)
        $matchedCombos = [];
        $activeIds = array_keys($patternHits);
        foreach ($combinations as $combo) {
            $comboPatterns = $combo['patterns'];
            if (empty(array_diff($comboPatterns, $activeIds))) {
                $score += $combo['risk_increase'];
                $matchedCombos[] = $combo['combo_id'];
            }
        }

        // 5. Map score to risk_level (from 01_taxonomy.json)
        $riskLevel = $this->mapScoreToLevel($score);

        // 6. Check emergency triggers and handoff
        $immediateDanger = false;
        $handoffRecommended = false;
        foreach (array_keys($patternHits) as $pid) {
            if ($patterns[$pid]['emergency_trigger'] ?? false) $immediateDanger = true;
            if ($patterns[$pid]['handoff_recommended'] ?? false) $handoffRecommended = true;
        }

        // 7. Format matched patterns
        $matchedPatterns = [];
        foreach ($patternHits as $pid => $hit) {
            $matchedPatterns[] = [
                'id' => $pid,
                'label' => $patterns[$pid]['label'],
                'category' => $patterns[$pid]['category'],
                'count' => $hit['count'],
                'severity_base' => $hit['severity'],
                'evidence' => collect($hit['signals'])->pluck('evidence')->take(3)->all(),
                'confidence' => collect($hit['signals'])->max('confidence'),
            ];
        }

        // Sort by severity descending
        usort($matchedPatterns, fn($a, $b) => $b['severity_base'] <=> $a['severity_base']);

        return $this->buildResult($score, $riskLevel, $matchedPatterns, $matchedCombos, $immediateDanger, $handoffRecommended);
    }

    private function mapScoreToLevel(int $score): string
    {
        return match (true) {
            $score >= 18 => 'critical',
            $score >= 12 => 'high',
            $score >= 7 => 'medium',
            $score >= 3 => 'low',
            default => 'none',
        };
    }

    private function buildResult(int $score, string $riskLevel, array $matchedPatterns, array $combinationHits, bool $immediateDanger, bool $handoffRecommended): array
    {
        return [
            'score' => $score,
            'risk_level' => $riskLevel,
            'matched_patterns' => $matchedPatterns,
            'combination_hits' => $combinationHits,
            'immediate_danger' => $immediateDanger,
            'handoff_recommended' => $handoffRecommended,
        ];
    }
}
