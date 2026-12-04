<?php
declare(strict_types=1);

use Nette\Bootstrap\Configurator;

define('APP_ROOT', __DIR__);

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
$configurator->addConfig(APP_ROOT . '/app/config/common.neon');

$environment = getenv('APP_ENV');
if ($environment === false || $environment === '') {
	$environment = 'local';
}
if (!in_array($environment, ['local', 'production'], true)) {
	throw new RuntimeException('APP_ENV must be "local" or "production".');
}

$environmentConfig = APP_ROOT . '/app/config/' . $environment . '.neon';
if (!is_file($environmentConfig)) {
	throw new RuntimeException(sprintf(
		'Missing %s configuration. Copy app/config/%s.neon.example to app/config/%s.neon.',
		$environment,
		$environment,
		$environment,
	));
}
$configurator->addConfig($environmentConfig);

return $configurator->createContainer();
