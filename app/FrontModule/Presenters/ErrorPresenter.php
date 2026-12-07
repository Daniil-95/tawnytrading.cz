<?php
declare(strict_types=1);

namespace App\FrontModule\Presenters;

use App\Common\BasePresenter;
use Nette\Application\BadRequestException;
use Throwable;

final class ErrorPresenter extends BasePresenter
{
	public function renderDefault(Throwable $exception): void
	{
		$this->getHttpResponse()->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');
		$statusCode = $exception instanceof BadRequestException ? $exception->getHttpCode() : 500;
		$isNotFound = $statusCode === 404;
		$this->getHttpResponse()->setCode($statusCode);
		$this->template->pageTitle = $isNotFound ? 'Stránka nebyla nalezena | TAWNY TRADING' : 'Chyba | TAWNY TRADING';
		$this->template->metaDescription = 'Požadovanou stránku se nepodařilo zobrazit.';
		$this->template->canonicalUrl = 'https://tawnytrading.cz/';
		$this->template->isAdmin = false;
		$this->template->noIndex = true;
		$this->template->isNotFound = $isNotFound;
		$this->template->isClientError = $exception instanceof BadRequestException && !$isNotFound;
	}
}
