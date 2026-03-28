<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Specialist extends Model
{
    use HasFactory;

    protected $fillable = [
        'name_encrypted',
        'title_encrypted',
        'phone_hash',
        'phone_encrypted',
        'email_encrypted',
        'specializations',
        'bio',
        'location',
        'availability',
        'is_available',
        'max_active_cases',
        'active_cases_count',
        'is_verified',
        'avg_rating',
        'total_consultations',
        'response_rate',
        'avg_response_time_minutes',
        'total_requests',
        'total_accepted',
        'total_rejected',
        'total_expired',
        'last_active_at',
    ];

    protected function casts(): array
    {
        return [
            'specializations' => 'array',
            'is_available' => 'boolean',
            'is_verified' => 'boolean',
            'avg_rating' => 'float',
            'response_rate' => 'float',
            'avg_response_time_minutes' => 'float',
            'total_requests' => 'integer',
            'total_accepted' => 'integer',
            'total_rejected' => 'integer',
            'total_expired' => 'integer',
            'last_active_at' => 'datetime',
        ];
    }

    public function consultations(): HasMany
    {
        return $this->hasMany(Consultation::class);
    }
}
