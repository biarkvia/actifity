<?php

namespace App\DI;

use Doctrine\DBAL\Configuration;
use Nette\DI\CompilerExtension;

final class DoctrineDbalConfigurator extends CompilerExtension
{
    public function loadConfiguration(): void
    {
        $builder = $this->getContainerBuilder();

        $builder->addDefinition('doctrine.configuration')
            ->setType(Configuration::class)
            ->setFactory(Configuration::class)
            ->addSetup('setMetadataCache', ['@doctrine.metadataCache'])
            ->addSetup('setResultCache', ['@doctrine.resultCache']);
    }
}
