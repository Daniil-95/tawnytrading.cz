<?php
declare(strict_types=1);

use Nette\Application\Application;

$container = require dirname(__DIR__) . '/bootstrap.php';
$application = $container->getByType(Application::class);
$application->run();
