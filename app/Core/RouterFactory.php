<?php
declare(strict_types=1);

namespace App\Core;

use Nette\Application\Routers\Route;
use Nette\Application\Routers\RouteList;

final class RouterFactory
{
	public static function createRouter(): RouteList
	{
		$router = new RouteList();
		$router->addRoute('/', 'Home:default');
		$router->addRoute('ochrana-osobnich-udaju/', 'Gdpr:default');
		$router->addRoute('admin/prihlaseni/', 'Admin:Login:default');
		$router->addRoute('admin/reference/', 'Admin:References:default');
		return $router;
	}
}
