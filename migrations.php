<?php
use Doctrine\DBAL\DriverManager;
use Doctrine\Migrations\Configuration\Configuration;
use Doctrine\Migrations\Tools\Console\Command\DiffCommand;
use Doctrine\Migrations\Tools\Console\Command\GenerateCommand;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\Tools\Console\Command\MigrateCommand;
use Doctrine\Migrations\Tools\Console\Command\StatusCommand;
use Doctrine\Migrations\Configuration\Migration\ConfigurationLoader;
use Doctrine\Migrations\Configuration\EntityManager\ExistingEntityManager;
use Symfony\Component\Console\Application;

class MyConfigurationLoader implements ConfigurationLoader
{
    private Configuration $config;

    public function __construct(Configuration $config)
    {
        $this->config = $config;
    }

    public function getConfiguration(): Configuration
    {
        return $this->config;
    }
}

require_once __DIR__ . '/vendor/autoload.php';

$connectionParams = [
    'driver' => 'pdo_mysql',
    'host' => 'localhost',
    'dbname' => 'actifity',
    'user' => 'root',
    'password' => '',
    'charset' => 'utf8',
];

$paths = [__DIR__ . '/app/'];

$ormConfig = ORMSetup::createAttributeMetadataConfiguration($paths, true);

try {
    $connection = DriverManager::getConnection($connectionParams);
} catch (\Doctrine\DBAL\Exception $e) {
    echo 'Connection error: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}

$entityManager = new EntityManager($connection, $ormConfig);

$migrationsConfig = new Configuration();
$migrationsConfig->addMigrationsDirectory('App\Migrations', __DIR__ . '/migrations');

try {
    $migrationsConfig->setMigrationsAreOrganizedByYear(true);
} catch (\Doctrine\Migrations\Exception\MigrationException $e) {
    echo 'Migration configuration error: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}

$migrationsConfig->setAllOrNothing(true);

$configurationLoader = new MyConfigurationLoader($migrationsConfig);

$dependencyFactory = DependencyFactory::fromEntityManager(
    $configurationLoader,
    new ExistingEntityManager($entityManager)
);

$application = new Application();
$application->add(new MigrateCommand($dependencyFactory));
$application->add(new StatusCommand($dependencyFactory));
$application->add(new GenerateCommand($dependencyFactory));
$application->add(new DiffCommand($dependencyFactory));

try {
    $application->run();
} catch (Exception $e) {
    echo 'Application error: ' . $e->getMessage() . PHP_EOL;
}
