<?php
declare(strict_types=1);

namespace App\FrontModule\Presenters;

use App\Common\BasePresenter;

final class GdprPresenter extends BasePresenter
{
	public function renderDefault(): void
	{
		$this->template->pageTitle = 'Ochrana osobních údajů | TAWNY TRADING';
		$this->template->metaDescription = 'Informace o zpracování osobních údajů společností TAWNY TRADING s.r.o.';
		$this->template->canonicalUrl = 'https://tawnytrading.cz/ochrana-osobnich-udaju/';
		$this->template->isAdmin = false;
		$this->template->legalSections = require APP_ROOT . '/data/legal.php';
	}
}
