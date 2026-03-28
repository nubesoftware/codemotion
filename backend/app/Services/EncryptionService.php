<?php

namespace App\Services;

class EncryptionService
{
    /**
     * Encrypt plaintext using XSalsa20-Poly1305 (sodium secretbox).
     */
    public function encrypt(string $plaintext): string
    {
        $key = $this->getKey();
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = sodium_crypto_secretbox($plaintext, $nonce, $key);

        return base64_encode($nonce . $ciphertext);
    }

    /**
     * Decrypt a base64-encoded secretbox payload.
     */
    public function decrypt(string $encrypted): string
    {
        $key = $this->getKey();
        $decoded = base64_decode($encrypted, true);

        if ($decoded === false) {
            throw new \RuntimeException('Invalid base64 input for decryption.');
        }

        $nonce = substr($decoded, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = substr($decoded, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        $plaintext = sodium_crypto_secretbox_open($ciphertext, $nonce, $key);

        if ($plaintext === false) {
            throw new \RuntimeException('Decryption failed. Data may be tampered or key is incorrect.');
        }

        return $plaintext;
    }

    /**
     * Retrieve the raw 32-byte encryption key from config.
     */
    private function getKey(): string
    {
        return hex2bin(config('safechat.encryption_key'));
    }
}
