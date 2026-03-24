<?php

namespace App;

use Nette;
use Nette\Application\Application;
use Nette\Application\Request;
use Nette\Bootstrap\Configurator;
use Throwable;

class Bootstrap
{
	private Configurator $configurator;
	private string $rootDir;


	public function __construct()
	{
		$this->rootDir = dirname(__DIR__);
		$this->configurator = new Configurator;
		$this->configurator->setTempDirectory($this->rootDir . '/temp');
	}


    public function bootWebApplication(): Nette\DI\Container
    {
        $this->initializeEnvironment();
        $this->setupContainer();

        $container = $this->configurator->createContainer();

        $application = $container->getByType(Application::class);

        $application->onError[] = function (Application $app, Throwable $e): void {
            $uri = $_SERVER['REQUEST_URI'] ?? '';

            $request = str_starts_with($uri, '/api') ? new Request('Api:ErrorApi', 'GET', ['exception' => $e]) : new Request('Error:Error', 'GET', ['exception' => $e]);

            $app->processRequest($request);
            exit;
        };

        return $container;
    }

	public function initializeEnvironment(): void
	{
        $this->configurator->setDebugMode(true);
		$this->configurator->enableTracy($this->rootDir . '/log');

		$this->configurator->createRobotLoader()
			->addDirectory(__DIR__)
			->register();
	}

	private function setupContainer(): void
	{
		$configDir = $this->rootDir . '/config';
        $this->configurator->addConfig($configDir . '/extensions.neon');
		$this->configurator->addConfig($configDir . '/common.neon');
		$this->configurator->addConfig($configDir . '/services.neon');

        if (PHP_SAPI === 'cli') {
            $this->configurator->addConfig($configDir . '/console.neon');
        }
	}
}
