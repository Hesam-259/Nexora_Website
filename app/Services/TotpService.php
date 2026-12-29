<?php

namespace App\Services;

/**
 * RFC 6238 TOTP (time-based one-time passwords) without external dependencies.
 * Used for administrator two-factor authentication.
 */
class TotpService
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(int $length = 32): string
    {
        $bytes = random_bytes((int) ceil($length * 5 / 8));

        return substr($this->base32Encode($bytes), 0, $length);
    }

    public function currentCode(string $secret, ?int $timestamp = null, int $period = 30, int $digits = 6): string
    {
        $counter = (int) floor(($timestamp ?? time()) / $period);
        $key = $this->base32Decode($secret);
        $binaryCounter = pack('N*', 0).pack('N*', $counter);
        $hash = hash_hmac('sha1', $binaryCounter, $key, true);
        $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
        $value = (
            ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF)
        );
        $modulo = 10 ** $digits;

        return str_pad((string) ($value % $modulo), $digits, '0', STR_PAD_LEFT);
    }

    /** Return the matched timestep counter, or null when the code is invalid. */
    public function verify(string $secret, string $code, int $window = 1, int $period = 30): ?int
    {
        $code = preg_replace('/\s+/', '', trim($code));
        if (! preg_match('/^\d{6}$/', $code)) {
            return null;
        }
        $now = time();
        for ($offset = -$window; $offset <= $window; $offset++) {
            $timestamp = $now + ($offset * $period);
            $expected = $this->currentCode($secret, $timestamp, $period);
            if (hash_equals($expected, $code)) {
                return (int) floor($timestamp / $period);
            }
        }

        return null;
    }

    public function otpauthUrl(string $secret, string $account, string $issuer = 'Nexora'): string
    {
        $label = rawurlencode($issuer).':'.rawurlencode($account);

        return 'otpauth://totp/'.$label.'?secret='.rawurlencode($secret).'&issuer='.rawurlencode($issuer).'&algorithm=SHA1&digits=6&period=30';
    }

    /** @return array<int, string> plaintext recovery codes (show once to the user) */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = substr($this->randomCodePart(), 0, 4).'-'.substr($this->randomCodePart(), 0, 4);
        }

        return $codes;
    }

    /** @param array<int, string> $codes @return array<int, string> */
    public function hashRecoveryCodes(array $codes): array
    {
        return array_map(fn (string $code) => $this->hashRecoveryCode($code), $codes);
    }

    public function hashRecoveryCode(string $code): string
    {
        $normalized = strtoupper(str_replace([' ', '-'], '', trim($code)));

        return hash('sha256', $normalized);
    }

    public function normalizeRecoveryCode(string $code): string
    {
        return $this->hashRecoveryCode($code);
    }

    private function randomCodePart(): string
    {
        $out = '';
        $max = strlen(self::ALPHABET) - 1;
        for ($i = 0; $i < 4; $i++) {
            $out .= self::ALPHABET[random_int(0, $max)];
        }

        return $out;
    }

    private function base32Encode(string $data): string
    {
        $bits = '';
        foreach (str_split($data) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            $out .= self::ALPHABET[bindec($chunk)];
        }

        return $out;
    }

    private function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $secret));
        $bits = '';
        foreach (str_split($secret) as $char) {
            $index = strpos(self::ALPHABET, $char);
            if ($index === false) {
                continue;
            }
            $bits .= str_pad(decbin($index), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }
}
