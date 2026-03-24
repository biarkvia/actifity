<?php

namespace Unit;

use App\Core\VerificationHelper;
use PHPUnit\Framework\TestCase;
use Random\RandomException;

final class VerificationCodeTest extends TestCase
{
    /**
     * @throws RandomException
     */
    public function testGeneratedCodeIsSixDigits(): void
    {
        $code = VerificationHelper::generateCode();

        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $code);
    }

    public function testCodeExpires(): void
    {
        $expires = time() + 1;

        $fakeNow = $expires + 5;

        $this->assertTrue(VerificationHelper::isExpired($expires, $fakeNow));
    }

    public function testCodeNotExpired(): void
    {
        $expires = time() + 100;

        $this->assertFalse(VerificationHelper::isExpired($expires));
    }
}
