<?php
declare(strict_types=1);

use Nette\Bootstrap\Configurator;
use Nette\Application\Application;

define('APP_ROOT', dirname(__DIR__));

if (PHP_SAPI !== 'cli') {
	ini_set('session.use_strict_mode', '1');
	ini_set('session.use_only_cookies', '1');
	$secureCookie = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
	session_set_cookie_params([
		'lifetime' => 0,
		'path' => '/',
		'domain' => '',
		'secure' => $secureCookie,
		'httponly' => true,
		'samesite' => 'Lax',
	]);
}

require APP_ROOT . '/vendor/autoload.php';

$configurator = new Configurator();
$configurator->setTimeZone('Europe/Prague');
$configurator->setTempDirectory(APP_ROOT . '/temp');
$configurator->addConfig(APP_ROOT . '/config/common.neon');

$localConfig = APP_ROOT . '/config/local.neon';
if (is_file($localConfig)) {
	$configurator->addConfig($localConfig);
}

$container = $configurator->createContainer();
$application = $container->getByType(Application::class);
$application->run();
