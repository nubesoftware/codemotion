<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiskPattern extends Model
{
    use HasFactory;

    protected $fillable = [
        'pattern_id',
        'category',
        'subcategory',
        'label',
        'description',
        'intent_of_abuser',
        'victim_impact',
        'examples_positive',
        'examples_borderline',
        'examples_negative',
        'linguistic_markers',
        'behavioral_markers',
        'conversation_markers',
        'severity_base',
        'requires_context',
        'requires_repetition',
        'requires_human_review',
        'handoff_recommended',
        'emergency_trigger',
        'boost_if_combined_with',
        'suggested_response_modes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'examples_positive'        => 'array',
            'examples_borderline'      => 'array',
            'examples_negative'        => 'array',
            'linguistic_markers'       => 'array',
            'behavioral_markers'       => 'array',
            'conversation_markers'     => 'array',
            'boost_if_combined_with'   => 'array',
            'suggested_response_modes' => 'array',
            'requires_context'         => 'boolean',
            'requires_repetition'      => 'boolean',
            'requires_human_review'    => 'boolean',
            'handoff_recommended'      => 'boolean',
            'emergency_trigger'        => 'boolean',
            'is_active'                => 'boolean',
        ];
    }
}
