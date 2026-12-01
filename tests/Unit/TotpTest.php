<?php

namespace Tests\Unit;

use App\Support\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    /** Vetores de teste da RFC 6238 (SHA-1, segredo "12345678901234567890"). */
    public function test_rfc6238_vectors(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'; // base32 de "12345678901234567890"
        $this->assertSame('287082', Totp::code($secret, 59));
        $this->assertSame('081804', Totp::code($secret, 1111111109));
        $this->assertSame('050471', Totp::code($secret, 1111111111));
        $this->assertSame('005924', Totp::code($secret, 1234567890));
    }

    public function test_verify_accepts_small_clock_drift_only(): void
    {
        $secret = Totp::generateSecret();
        $t = 1_700_000_000;
        $this->assertTrue(Totp::verify($secret, Totp::code($secret, $t), $t));
        $this->assertTrue(Totp::verify($secret, Totp::code($secret, $t - 30), $t));
        $this->assertFalse(Totp::verify($secret, Totp::code($secret, $t - 120), $t));
        $this->assertFalse(Totp::verify($secret, '12345', $t));
    }
}
