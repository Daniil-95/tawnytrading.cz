<?php
declare(strict_types=1);

namespace App\AdminModule\Presenters;

use App\Model\LegalSectionRepository;
use App\Model\SiteContentRepository;

final class GdprPresenter extends AuthenticatedPresenter
{
	public function __construct(
		private readonly LegalSectionRepository $sections,
		private readonly SiteContentRepository $content,
	) {
		parent::__construct();
	}

	public function renderDefault(?int $edit = null): void
	{
		if ($this->getHttpRequest()->isMethod('POST')) {
			$this->processPost();
		}
		$editing = $edit === null ? null : $this->sections->find($edit);
		if ($edit !== null && $editing === null) {
			$this->error('Sekce GDPR nebyla nalezena.', 404);
		}
		$this->template->pageTitle = 'Ochrana osobních údajů | TAWNY TRADING';
		$this->template->metaDescription = 'Úprava textu GDPR.';
		$this->template->canonicalUrl = 'https://tawnytrading.cz/admin/gdpr/';
		$this->template->sections = $this->sections->all();
		$this->template->editing = $editing;
		$this->template->pageHeading = $this->content->all()['legal.title'];
	}

	private function processPost(): void
	{
		$post = $this->getHttpRequest()->getPost();
		$this->requireValidCsrf($post['csrf'] ?? null);
		$operation = $post['operation'] ?? null;
		$id = filter_var($post['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

		if ($operation === 'save-title') {
			$title = $post['title'] ?? null;
			if (!is_string($title) || trim($title) === '' || mb_strlen(trim($title), 'UTF-8') > 255) {
				$this->flashMessage('Název stránky musí obsahovat 1 až 255 znaků.', 'error');
				$this->redirect(':Admin:Gdpr:default');
			}

			$this->content->saveMany(['legal.title' => trim($title)]);
			$this->flashMessage('Název stránky GDPR byl uložen.', 'success');
			$this->redirect(':Admin:Gdpr:default');
		}

		if ($operation === 'delete' && $id !== false) {
			$this->sections->delete((int) $id);
			$this->flashMessage('Sekce GDPR byla odstraněna.', 'success');
			$this->redirect(':Admin:Gdpr:default');
		}
		if ($operation !== 'save' || ($id === false && isset($post['id']))) {
			$this->error('Požadavek nelze zpracovat.', 400);
		}

		$heading = $post['heading'] ?? null;
		$body = $post['body'] ?? null;
		$list = $post['list'] ?? null;
		$order = filter_var($post['sort_order'] ?? null, FILTER_VALIDATE_INT);
		if (
			!is_string($heading)
			|| mb_strlen(trim($heading), 'UTF-8') > 255
			|| !is_string($body)
			|| mb_strlen($body, 'UTF-8') > 10000
			|| !is_string($list)
			|| mb_strlen($list, 'UTF-8') > 10000
			|| (trim($body) === '' && trim($list) === '')
			|| $order === false
			|| $order < -10000
			|| $order > 10000
		) {
			$this->flashMessage('Vyplňte text nebo seznam a zkontrolujte ostatní hodnoty.', 'error');
			$this->redirect(':Admin:Gdpr:default');
		}

		$this->sections->save(
			isset($post['id']) ? (int) $id : null,
			trim($heading),
			$body,
			$list,
			$order,
		);
		$this->flashMessage('Text GDPR byl uložen.', 'success');
		$this->redirect(':Admin:Gdpr:default');
	}
}
