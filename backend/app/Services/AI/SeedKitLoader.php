<?php

namespace App\Services\AI;

use App\Models\RiskPattern;

class SeedKitLoader
{
    private array $cache = [];

    public function getTaxonomy(): array
    {
        return $this->load('01_taxonomy.json');
    }

    /**
     * Load patterns from the database (risk_patterns table).
     * Falls back to the JSON file if the table is empty or unavailable.
     */
    public function getPatterns(): array
    {
        if (isset($this->cache['patterns_indexed'])) {
            return $this->cache['patterns_indexed'];
        }

        try {
            $dbPatterns = RiskPattern::where('is_active', true)->get();

            if ($dbPatterns->isNotEmpty()) {
                $this->cache['patterns_indexed'] = $dbPatterns
                    ->mapWithKeys(fn (RiskPattern $p) => [
                        $p->pattern_id => [
                            'id'                       => $p->pattern_id,
                            'category'                 => $p->category,
                            'subcategory'              => $p->subcategory,
                            'label'                    => $p->label,
                            'description'              => $p->description ?? '',
                            'intent_of_abuser'         => $p->intent_of_abuser ?? '',
                            'victim_impact'            => $p->victim_impact ?? '',
                            'examples_positive'        => $p->examples_positive ?? [],
                            'examples_borderline'      => $p->examples_borderline ?? [],
                            'examples_negative'        => $p->examples_negative ?? [],
                            'linguistic_markers'       => $p->linguistic_markers ?? [],
                            'behavioral_markers'       => $p->behavioral_markers ?? [],
                            'conversation_markers'     => $p->conversation_markers ?? [],
                            'severity_base'            => $p->severity_base,
                            'requires_context'         => $p->requires_context,
                            'requires_repetition'      => $p->requires_repetition,
                            'requires_human_review'    => $p->requires_human_review,
                            'handoff_recommended'      => $p->handoff_recommended,
                            'emergency_trigger'        => $p->emergency_trigger,
                            'boost_if_combined_with'   => $p->boost_if_combined_with ?? [],
                            'suggested_response_modes' => $p->suggested_response_modes ?? [],
                        ],
                    ])
                    ->all();

                return $this->cache['patterns_indexed'];
            }
        } catch (\Throwable $e) {
            // Table might not exist yet (pre-migration) — fall through to JSON
        }

        // Fallback: load from JSON file
        $raw = $this->load('02_patterns.json');
        $patterns = $raw['patterns'] ?? $raw;

        $this->cache['patterns_indexed'] = collect($patterns)->keyBy('id')->all();
        return $this->cache['patterns_indexed'];
    }

    public function getPatternReference(): array
    {
        return collect($this->getPatterns())->map(fn ($p) => [
            'id'                  => $p['id'],
            'label'               => $p['label'],
            'category'            => $p['category'],
            'linguistic_markers'  => $p['linguistic_markers'] ?? [],
            'behavioral_markers'  => $p['behavioral_markers'] ?? [],
            'examples_positive'   => array_slice($p['examples_positive'] ?? [], 0, 3),
            'examples_negative'   => array_slice($p['examples_negative'] ?? [], 0, 2),
            'severity_base'       => $p['severity_base'],
        ])->values()->all();
    }

    public function getCombinations(): array
    {
        $raw = $this->load('03_pattern_combinations.json');
        return $raw['combinations'] ?? $raw;
    }

    public function getResponseTemplates(): array
    {
        return $this->load('04_response_templates.json');
    }

    public function getDisallowedOutputs(): array
    {
        return $this->load('05_disallowed_outputs.json');
    }

    public function getEmergencyResources(): array
    {
        return $this->load('06_emergency_resources.example.json');
    }

    private function load(string $filename): array
    {
        return $this->cache[$filename] ??= json_decode(
            file_get_contents(base_path("data/{$filename}")),
            true
        );
    }
}
