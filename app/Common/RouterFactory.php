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
		$router->addRoute('admin/', 'Admin:Dashboard:default');
		$router->addRoute('admin/prihlaseni/', 'Admin:Login:default');
		$router->addRoute('admin/prvni-pristup/', 'Admin:Setup:default');
		$router->addRoute('admin/reference/', 'Admin:References:default');
		$router->addRoute('admin/obsah/', 'Admin:Content:default');
		$router->addRoute('admin/navigace/', 'Admin:Navigation:default');
		$router->addRoute('admin/fotografie/', 'Admin:Images:default');
		$router->addRoute('admin/gdpr/', 'Admin:Gdpr:default');
		$router->addRoute('admin/seo/', 'Admin:Seo:default');
		$router->addRoute('admin/uzivatele/', 'Admin:Users:default');
		return $router;
	}
}
