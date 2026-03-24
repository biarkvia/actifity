<?php

namespace App\Core;

use Nette\Localization\Translator;
use Stringable;
use Symfony\Component\Translation\Loader\CsvFileLoader;
use Symfony\Component\Translation\Translator as SymfonyTranslator;

final class TranslatorFactory
{
    public static function create(string $locale): Translator
    {
        $translator = new SymfonyTranslator($locale);
        $translator->addLoader('csv', new CsvFileLoader());
        $path = __DIR__ . '/../../translations';

        foreach (['cs', 'en', 'be', 'de'] as $lang) {
            $file = "$path/$lang.csv";
            if (file_exists($file)) {
                $translator->addResource('csv', $file, $lang);
            }
        }

        return new class ($translator) implements Translator {
            public function __construct(
                private readonly SymfonyTranslator $translator
            ) {}

            /**
             * @param Stringable|string $message
             * @param array|mixed ...$parameters
             * @return string
             */
            public function translate(Stringable|string $message, ...$parameters): string
            {
                if (count($parameters) === 1 && is_array($parameters[0])) {
                    $parameters = $parameters[0];
                }

                return $this->translator->trans((string) $message, $parameters, 'messages');
            }

            public function setLocale(string $locale): void
            {
                $this->translator->setLocale($locale);
            }
        };
    }
}
