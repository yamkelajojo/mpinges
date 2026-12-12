<?php

namespace App\Services;

/**
 * At-rest encryption for chat messages (D7 / D19).
 * Uses AES-256-GCM with a random IV per message; the DB stores only
 * ciphertext + iv. Swap the key source here if you later adopt a KMS.
 */
final class MessageEncryption
{
    private const CIPHER = 'aes-256-gcm';
    private const KEY_BYTES = 32;

    private function key(): string
    {
        $key = config('app.key');
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }

        return substr(hash('sha256', $key, true), 0, self::KEY_BYTES);
    }

    /**
     * @return array{ciphertext: string, iv: string}
     */
    public function encrypt(string $plaintext): array
    {
        $iv = random_bytes(openssl_cipher_iv_length(self::CIPHER));
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, $this->key(), OPENSSL_RAW_DATA, $iv, $tag);

        return [
            'ciphertext' => base64_encode($ciphertext.$tag),
            'iv' => base64_encode($iv),
        ];
    }

    public function decrypt(string $ciphertext, string $iv): string
    {
        $iv = base64_decode($iv);
        $raw = base64_decode($ciphertext);
        $tagLength = 16;
        $ciphertext = substr($raw, 0, -$tagLength);
        $tag = substr($raw, -$tagLength);

        $decrypted = openssl_decrypt($ciphertext, self::CIPHER, $this->key(), OPENSSL_RAW_DATA, $iv, $tag);

        return $decrypted === false ? throw new \RuntimeException('Decryption failed') : $decrypted;
    }
}
