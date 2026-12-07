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
$hostingTempDirectory = APP_ROOT . '/tmp';
$tempDirectory = is_dir($hostingTempDirectory) && is_writable($hostingTempDirectory)
	? $hostingTempDirectory . '/tawnytrading'
	: APP_ROOT . '/temp';
$configurator->setTempDirectory($tempDirectory);
$configurator->addConfig(APP_ROOT . '/app/config/common.neon');

$localConfig = APP_ROOT . '/app/config/local.neon';
$productionConfig = APP_ROOT . '/app/config/production.neon';
$environment = getenv('APP_ENV');
if ($environment === false || $environment === '') {
	$hasLocalConfig = is_file($localConfig);
	$hasProductionConfig = is_file($productionConfig);
	if ($hasLocalConfig === $hasProductionConfig) {
		throw new RuntimeException(
			'Set APP_ENV or provide exactly one of app/config/local.neon and app/config/production.neon.',
		);
	}
	$environment = $hasProductionConfig ? 'production' : 'local';
}
if (!in_array($environment, ['local', 'production'], true)) {
	throw new RuntimeException('APP_ENV must be "local" or "production".');
}
$configurator->setDebugMode($environment === 'local');
if ($environment === 'local') {
	$tracyLogDirectory = APP_ROOT . '/temp/log';
	if (!is_dir($tracyLogDirectory) && !mkdir($tracyLogDirectory, 0775, true) && !is_dir($tracyLogDirectory)) {
		throw new RuntimeException('Cannot create the local Tracy log directory.');
	}
	$configurator->enableTracy($tracyLogDirectory);
}
if ($environment === 'production' && PHP_SAPI !== 'cli') {
	ini_set('display_errors', '0');
	ini_set('log_errors', '1');
}

$environmentConfig = $environment === 'local' ? $localConfig : $productionConfig;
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
