<?php

declare(strict_types=1);

use Contributte\Console\Application as ConsoleApplication;

require __DIR__ . '/../vendor/autoload.php';

if (PHP_SAPI === 'cli') {
    $bootstrap = new App\Bootstrap;
    $container = $bootstrap->bootWebApplication();

    $application = $container->getByType(ConsoleApplication::class);
    $application->run();
    exit;
}

use App\Core\TranslatorFactory;
use Nette\Application\Application;
use Tracy\Debugger;

if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api')) {
    Debugger::$showBar = false;
    Debugger::$productionMode = true;
    if (ob_get_length()) ob_clean();
}

$bootstrap = new App\Bootstrap;
$container = $bootstrap->bootWebApplication();

$locale = $_COOKIE['lang'] ?? 'cs';
$translator = TranslatorFactory::create($locale);
$container->addService('translator', $translator);

$application = $container->getByType(Application::class);
$application->run();