<?php

namespace Tests\Unit;

use App\Support\SafeMail;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class SafeMailTest extends TestCase
{
    public function test_transient_failure_is_retried_until_success(): void
    {
        Log::spy();
        $calls = 0;
        $result = SafeMail::run(function () use (&$calls) {
            if (++$calls < 2) {
                throw new \RuntimeException('Connection has been closed unexpectedly.');
            }

            return 'enviado';
        }, 'test');

        $this->assertSame('enviado', $result);
        $this->assertSame(2, $calls);
        Log::shouldNotHaveReceived('error');
    }

    public function test_persistent_failure_is_logged_without_throwing(): void
    {
        Log::spy();
        $calls = 0;
        $result = SafeMail::run(function () use (&$calls) {
            $calls++;
            throw new \RuntimeException('down');
        }, 'test');

        $this->assertNull($result);
        $this->assertSame(SafeMail::ATTEMPTS, $calls);
        Log::shouldHaveReceived('error')->withArgs(fn ($m) => $m === 'mail.failed')->once();
    }
}
