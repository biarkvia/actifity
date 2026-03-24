<?php

require __DIR__ . '/../vendor/autoload.php';

use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\DBAL\DriverManager;

$paths = [__DIR__ . '/../app/Models'];

$config = ORMSetup::createAttributeMetadataConfiguration(
    $paths,
    true,
);

$connectionParams = [
    'driver' => 'pdo_sqlite',
    'memory' => true,
];

$connection = DriverManager::getConnection($connectionParams, $config);

$entityManager = new EntityManager($connection, $config);

$GLOBALS['entityManager'] = $entityManager;
