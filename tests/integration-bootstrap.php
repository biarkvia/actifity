<?php

use Nette\Bootstrap\Configurator;

require __DIR__ . '/../vendor/autoload.php';

if (!defined('TEMP_DIR')) {
    define('TEMP_DIR', __DIR__ . '/../temp/tests');
}

$configurator = new Configurator;

$configurator->setDebugMode(true);
$configurator->setTempDirectory(TEMP_DIR);

$proxyDir = TEMP_DIR . '/cache/doctrine/orm/proxies';
if (!is_dir($proxyDir)) {
    mkdir($proxyDir, 0777, true);
}

$configurator->createRobotLoader()
    ->addDirectory(__DIR__ . '/../app')
    ->register();

$configDir = __DIR__ . '/../config';

$configurator->addConfig($configDir . '/common.neon');
$configurator->addConfig(__DIR__ . '/Integration/extensions.integration.neon');
$configurator->addConfig($configDir . '/services.neon');
$configurator->addConfig(__DIR__ . '/Integration/services.integration.neon');
$configurator->addConfig($configDir . '/console.neon');
$configurator->addConfig(__DIR__ . '/Integration/integration.neon');

return $configurator->createContainer();
