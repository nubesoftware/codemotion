<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Consultation extends Model
{
    use HasFactory;

    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'specialist_id',
        'analysis_id',
        'status',
        'anonymous_summary',
        'specialist_notes',
        'rating',
        'feedback_text',
        'started_at',
        'closed_at',
        'timeout_at',
        'specialist_notified_at',
        'specialist_responded_at',
        'rejected_specialists',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'started_at' => 'datetime',
            'closed_at' => 'datetime',
            'timeout_at' => 'datetime',
            'specialist_notified_at' => 'datetime',
            'specialist_responded_at' => 'datetime',
            'rejected_specialists' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function specialist(): BelongsTo
    {
        return $this->belongsTo(Specialist::class);
    }

    public function analysis(): BelongsTo
    {
        return $this->belongsTo(Analysis::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConsultationMessage::class);
    }
}
