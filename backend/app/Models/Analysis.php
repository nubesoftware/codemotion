<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Analysis extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'status',
        'source_file_encrypted',
        'source_text_encrypted',
        'risk_score',
        'risk_level',
        'risk_details',
        'summary_encrypted',
        'language',
        'message_count',
        'date_range',
        'metadata',
        'started_at',
        'completed_at',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'risk_details' => 'array',
            'date_range' => 'array',
            'metadata' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function analysisMessages(): HasMany
    {
        return $this->hasMany(AnalysisMessage::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }
}
