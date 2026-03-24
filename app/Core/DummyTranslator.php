<?php

namespace App\Core;

use Nette\Localization\Translator;
use Stringable;

final class DummyTranslator implements Translator
{
    /**
     * @param Stringable|string $message
     * @param mixed ...$parameters
     * @return string
     */
    public function translate(Stringable|string $message, ...$parameters): string
    {
        return (string) $message;
    }
}
