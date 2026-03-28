<?php

namespace Database\Seeders;

use App\Models\RiskPattern;
use Illuminate\Database\Seeder;

class RiskPatternSeeder extends Seeder
{
    public function run(): void
    {
        $path = base_path('data/02_patterns.json');

        if (! file_exists($path)) {
            $this->command->error("Seed file not found: {$path}");
            return;
        }

        $raw = json_decode(file_get_contents($path), true);
        $patterns = $raw['patterns'] ?? $raw;

        $this->command->info('Importing ' . count($patterns) . ' risk patterns...');

        foreach ($patterns as $p) {
            RiskPattern::updateOrCreate(
                ['pattern_id' => $p['id']],
                [
                    'category'                 => $p['category'],
                    'subcategory'              => $p['subcategory'] ?? null,
                    'label'                    => $p['label'],
                    'description'              => $p['description'] ?? null,
                    'intent_of_abuser'         => $p['intent_of_abuser'] ?? null,
                    'victim_impact'            => $p['victim_impact'] ?? null,
                    'examples_positive'        => $p['examples_positive'] ?? [],
                    'examples_borderline'      => $p['examples_borderline'] ?? [],
                    'examples_negative'        => $p['examples_negative'] ?? [],
                    'linguistic_markers'        => $p['linguistic_markers'] ?? [],
                    'behavioral_markers'        => $p['behavioral_markers'] ?? [],
                    'conversation_markers'      => $p['conversation_markers'] ?? [],
                    'severity_base'            => $p['severity_base'] ?? 1,
                    'requires_context'         => $p['requires_context'] ?? false,
                    'requires_repetition'      => $p['requires_repetition'] ?? false,
                    'requires_human_review'    => $p['requires_human_review'] ?? false,
                    'handoff_recommended'      => $p['handoff_recommended'] ?? false,
                    'emergency_trigger'        => $p['emergency_trigger'] ?? false,
                    'boost_if_combined_with'   => $p['boost_if_combined_with'] ?? [],
                    'suggested_response_modes' => $p['suggested_response_modes'] ?? [],
                    'is_active'                => true,
                ]
            );
        }

        $this->command->info('Done. ' . RiskPattern::count() . ' patterns in database.');
    }
}
