<?php

namespace Helpers;

use Random\RandomException;

final class VerificationHelper
{
    /**
     * @throws RandomException
     */
    public static function generateCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    public static function isExpired(int $expires, ?int $now = null): bool
    {
        $now = $now ?? time();
        return $expires < $now;
    }
}
