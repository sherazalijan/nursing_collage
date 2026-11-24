<?php

namespace Tests\Unit;

use App\Support\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    public function test_generated_secret_has_valid_base32_format(): void
    {
        $secret = Totp::generateSecret();

        $this->assertSame(32, strlen($secret));
        $this->assertMatchesRegularExpression('/^[A-Z2-7]+$/', $secret);
    }

    public function test_current_totp_code_is_accepted(): void
    {
        $secret = Totp::generateSecret();
        $timestamp = time();
        $code = Totp::codeAt($secret, $timestamp);

        $this->assertTrue(Totp::verify($secret, $code, $timestamp));
    }

    public function test_invalid_totp_code_is_rejected(): void
    {
        $secret = Totp::generateSecret();
        $timestamp = time();
        $validCode = Totp::codeAt($secret, $timestamp);
        $invalidCode = str_pad(
            (string) (((int) $validCode + 1) % 1000000),
            6,
            '0',
            STR_PAD_LEFT
        );

        $this->assertFalse(Totp::verify($secret, $invalidCode, $timestamp));
    }

    public function test_malformed_codes_and_secrets_are_rejected(): void
    {
        $secret = Totp::generateSecret();

        $this->assertFalse(Totp::verify($secret, '12345'));
        $this->assertFalse(Totp::verify($secret, 'abcdef'));
        $this->assertFalse(Totp::verify('not-a-valid-secret', '123456'));
    }
}
