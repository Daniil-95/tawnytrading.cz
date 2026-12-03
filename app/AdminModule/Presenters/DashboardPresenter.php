<?php
declare(strict_types=1);

namespace App\AdminModule\Presenters;

final class DashboardPresenter extends AuthenticatedPresenter
{
	public function renderDefault(): void
	{
		$this->template->pageTitle = 'Administrace | TAWNY TRADING';
		$this->template->metaDescription = 'Správa obsahu webu TAWNY TRADING.';
		$this->template->canonicalUrl = 'https://tawnytrading.cz/admin/';
	}
}
