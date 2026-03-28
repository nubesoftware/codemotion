<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalysisMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'analysis_id',
        'sender',
        'message',
        'sent_at',
        'risk_flags',
        'sentiment_score',
    ];

    protected function casts(): array
    {
        return [
            'risk_flags' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    public function analysis(): BelongsTo
    {
        return $this->belongsTo(Analysis::class);
    }
}
