<?php
declare(strict_types=1);

namespace App\Common;

use Nette\Application\Routers\RouteList;

final class RouterFactory
{
	public static function createRouter(): RouteList
	{
		$router = new RouteList();
		$router->addRoute('/', 'Front:Homepage:default');
		$router->addRoute('ochrana-osobnich-udaju/', 'Front:Gdpr:default');
		$router->addRoute('admin/prihlaseni/', 'Admin:Login:default');
		$router->addRoute('admin/reference/', 'Admin:References:default');
		return $router;
	}
}
