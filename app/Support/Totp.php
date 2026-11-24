<?php

namespace App\Support;

use InvalidArgumentException;

class Totp
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generateSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    public static function provisioningUri(string $label, string $secret): string
    {
        $issuer = (string) config('app.name', 'NEXUS');
        $account = rawurlencode($issuer . ':' . $label);

        return 'otpauth://totp/' . $account
            . '?secret=' . $secret
            . '&issuer=' . rawurlencode($issuer)
            . '&algorithm=SHA1&digits=6&period=30';
    }

    public static function verify(
        string $secret,
        string $code,
        ?int $timestamp = null,
        int $window = 1
    ): bool {
        $code = preg_replace('/\s+/', '', $code) ?? '';

        if (!preg_match('/^[0-9]{6}$/', $code)) {
            return false;
        }

        try {
            $key = self::base32Decode($secret);
        } catch (\Throwable) {
            return false;
        }

        if ($key === '') {
            return false;
        }

        $counter = intdiv($timestamp ?? time(), 30);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $step = $counter + $offset;

            if ($step < 0) {
                continue;
            }

            $expected = self::codeForCounter($key, $step);

            if (hash_equals($expected, $code)) {
                return true;
            }
        }

        return false;
    }

    public static function codeAt(string $secret, int $timestamp): string
    {
        return self::codeForCounter(
            self::base32Decode($secret),
            intdiv($timestamp, 30)
        );
    }

    private static function codeForCounter(string $key, int $counter): string
    {
        $high = intdiv($counter, 4294967296);
        $low = $counter % 4294967296;

        $binaryCounter = pack('N2', $high, $low);
        $hash = hash_hmac('sha1', $binaryCounter, $key, true);

        $offset = ord($hash[strlen($hash) - 1]) & 0x0f;
        $number = unpack('N', substr($hash, $offset, 4))[1] & 0x7fffffff;

        return str_pad((string) ($number % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private static function base32Encode(string $data): string
    {
        $buffer = 0;
        $bits = 0;
        $result = '';

        foreach (unpack('C*', $data) as $byte) {
            $buffer = ($buffer << 8) | $byte;
            $bits += 8;

            while ($bits >= 5) {
                $bits -= 5;
                $result .= self::ALPHABET[($buffer >> $bits) & 31];
                $buffer &= (1 << $bits) - 1;
            }
        }

        if ($bits > 0) {
            $result .= self::ALPHABET[($buffer << (5 - $bits)) & 31];
        }

        return $result;
    }

    private static function base32Decode(string $data): string
    {
        $data = strtoupper(str_replace('=', '', preg_replace('/\s+/', '', $data) ?? ''));

        if ($data === '' || preg_match('/[^A-Z2-7]/', $data)) {
            throw new InvalidArgumentException('Invalid Base32 secret.');
        }

        $buffer = 0;
        $bits = 0;
        $result = '';

        foreach (str_split($data) as $character) {
            $value = strpos(self::ALPHABET, $character);

            if ($value === false) {
                throw new InvalidArgumentException('Invalid Base32 secret.');
            }

            $buffer = ($buffer << 5) | $value;
            $bits += 5;

            if ($bits >= 8) {
                $bits -= 8;
                $result .= chr(($buffer >> $bits) & 0xff);
                $buffer &= (1 << $bits) - 1;
            }
        }

        return $result;
    }
}
