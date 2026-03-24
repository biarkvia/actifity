<?php

declare(strict_types=1);

namespace App\Console;

use Contributte\ApiRouter\ApiRoute;
use Nette\Routing\Router;
use Nette\Routing\RouteList as CoreRouteList;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'router:dump', description: 'List API routes that have existing presenters')]
final class RouterDumpCommand extends Command
{
    public function __construct(private readonly Router $router)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var list<array{string,string,string}> $rows */
        $rows = [];
        $this->collect($this->router, $rows);

        $table = new Table($output);
        $table->setHeaders(['Path', 'Presenter:action', 'Methods']);
        $table->setRows($rows);
        $table->render();

        return Command::SUCCESS;
    }

    /**
     * @param list<array{string,string,string}> $rows
     */
    private function collect(object $router, array &$rows): void
    {
        if ($router instanceof CoreRouteList) {
            foreach ($router->getRouters() as $child) {
                $this->collect($child, $rows);
            }
            return;
        }

        if ($router instanceof ApiRoute) {
            $presenter = $router->getPresenter() ?? '';
            if ($presenter === '') {
                return;
            }

            $fqn = "App\\Modules\\ApiModule\\Presenters\\{$presenter}Presenter";
            if (!class_exists($fqn)) {
                return;
            }

            $path = $router->getMask();

            $order = ['GET','POST','PUT','DELETE','OPTIONS','PATCH','HEAD'];

            $allowed = array_values(array_intersect($order, $router->getMethods()));

            $methodsOut = [];
            $actionsSet = [];

            foreach ($allowed as $verb) {
                $action = $router->getAction($verb) ?? '-';
                $methodsOut[] = sprintf('%s -> %s', $verb, $action);
                if ($action !== '-') {
                    $actionsSet[$action] = true;
                }
            }

            $presenterCol = sprintf('%s:%s', $presenter, $actionsSet ? implode('|', array_keys($actionsSet)) : '-');
            $methodsCol = $methodsOut ? implode(', ', $methodsOut) : '-';

            $rows[] = [$path, $presenterCol, $methodsCol];
        }
    }
}