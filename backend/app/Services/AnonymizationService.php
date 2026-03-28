<?php

namespace App\Services;

class AnonymizationService
{
    /**
     * Generate a deterministic anonymous key from a phone number.
     */
    public function generateUserKey(string $phone): string
    {
        return hash_hmac('sha256', $phone, config('safechat.anonymization_secret'));
    }

    /**
     * Generate a deterministic hash for a phone number (contacts).
     */
    public function generatePhoneHash(string $phone): string
    {
        return hash_hmac('sha256', $phone, config('safechat.anonymization_secret'));
    }
}
