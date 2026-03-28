<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_key',
        'phone_encrypted',
        'display_name',
        'language',
        'settings',
        'first_seen_at',
        'last_active_at',
        'is_blocked',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'first_seen_at' => 'datetime',
            'last_active_at' => 'datetime',
            'is_blocked' => 'boolean',
        ];
    }

    public function analyses(): HasMany
    {
        return $this->hasMany(Analysis::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function botMessages(): HasMany
    {
        return $this->hasMany(BotMessage::class);
    }

    public function trustedContacts(): HasMany
    {
        return $this->hasMany(TrustedContact::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class);
    }
}
