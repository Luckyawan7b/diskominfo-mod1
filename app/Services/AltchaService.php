<?php

namespace App\Services;

/**
 * Layanan CAPTCHA lokal berbasis Proof-of-Work (protokol ALTCHA SHA-256).
 *
 * Berjalan 100% self-hosted tanpa API pihak ketiga maupun koneksi internet.
 * Menggunakan tanda tangan HMAC-SHA256 berbasis APP_KEY dan perlindungan
 * one-time nonce di session untuk mencegah replay attack.
 */
class AltchaService
{
    public const SESSION_NONCE_KEY = 'altcha_login_nonce';

    public const DEFAULT_MAX_NUMBER = 5000;

    public const DEFAULT_TTL_SECONDS = 300;

    /**
     * Membuat challenge Proof-of-Work baru dan menyimpan nonce aktif di session.
     *
     * @return array{algorithm: string, challenge: string, maxnumber: int, salt: string, signature: string}
     */
    public function createChallenge(
        int $maxNumber = self::DEFAULT_MAX_NUMBER,
        int $ttlSeconds = self::DEFAULT_TTL_SECONDS,
    ): array {
        $nonce = bin2hex(random_bytes(12));
        $expires = now()->addSeconds($ttlSeconds)->getTimestamp();
        $number = random_int(50, max(50, $maxNumber));

        $salt = "{$nonce}?expires={$expires}";
        $challenge = hash('sha256', $salt.$number);
        $signature = hash_hmac('sha256', $challenge, $this->hmacKey());

        session()->put(self::SESSION_NONCE_KEY, $nonce);

        return [
            'algorithm' => 'SHA-256',
            'challenge' => $challenge,
            'maxnumber' => $maxNumber,
            'salt' => $salt,
            'signature' => $signature,
        ];
    }

    /**
     * Memverifikasi payload base64 JSON dari widget checkbox ALTCHA.
     * Nonce langsung dihapus dari session (one-time use) saat diverifikasi.
     */
    public function verifyPayload(?string $payload): bool
    {
        if (! is_string($payload) || trim($payload) === '') {
            return false;
        }

        $decoded = base64_decode($payload, true);
        if ($decoded === false) {
            return false;
        }

        $data = json_decode($decoded, true);
        if (! is_array($data)) {
            return false;
        }

        if (
            ($data['algorithm'] ?? null) !== 'SHA-256'
            || ! isset($data['challenge'], $data['number'], $data['salt'], $data['signature'])
            || ! is_string($data['challenge'])
            || ! is_int($data['number']) && ! ctype_digit((string) $data['number'])
            || ! is_string($data['salt'])
            || ! is_string($data['signature'])
        ) {
            return false;
        }

        // Ambil & hanguskan nonce aktif dari session (mencegah replay attack)
        $activeNonce = session()->pull(self::SESSION_NONCE_KEY);
        if (! is_string($activeNonce) || $activeNonce === '') {
            return false;
        }

        // Parse salt: "{nonce}?expires={timestamp}"
        $saltParts = explode('?', $data['salt'], 2);
        $saltNonce = $saltParts[0] ?? '';
        parse_str($saltParts[1] ?? '', $queryParams);
        $expires = isset($queryParams['expires']) && ctype_digit((string) $queryParams['expires'])
            ? (int) $queryParams['expires']
            : 0;

        if (! hash_equals($activeNonce, $saltNonce)) {
            return false;
        }

        if ($expires < now()->getTimestamp()) {
            return false;
        }

        // Verifikasi tanda tangan HMAC dari challenge
        $expectedSignature = hash_hmac('sha256', $data['challenge'], $this->hmacKey());
        if (! hash_equals($expectedSignature, $data['signature'])) {
            return false;
        }

        // Verifikasi solusi Proof-of-Work: SHA-256(salt + number) === challenge
        $expectedChallenge = hash('sha256', $data['salt'].((int) $data['number']));
        if (! hash_equals($expectedChallenge, $data['challenge'])) {
            return false;
        }

        return true;
    }

    private function hmacKey(): string
    {
        return (string) config('app.key', 'altcha-fallback-key');
    }
}
