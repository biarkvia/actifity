<?php

declare(strict_types=1);

namespace App\Core;

use Doctrine\ORM\Configuration;
use Doctrine\ORM\Mapping\UnderscoreNamingStrategy;
use Nette\DI\CompilerExtension;
use Nette\DI\Definitions\ServiceDefinition;

final class DoctrineSnakeCaseExtension extends CompilerExtension
{
    public function beforeCompile(): void
    {
        $builder = $this->getContainerBuilder();

        foreach ($builder->findByType(Configuration::class) as $def) {
            if ($def instanceof ServiceDefinition) {
                $def->addSetup('setNamingStrategy', ['@' . $this->prefix('underscoreNamingStrategy')]);
                $builder->addDefinition($this->prefix('underscoreNamingStrategy'))->setFactory(UnderscoreNamingStrategy::class, [\CASE_LOWER]);
            }
        }
    }
}
