<?php
declare(strict_types=1);

namespace App\AdminModule\Presenters;

use App\Model\ReferenceRepository;
use App\Model\SiteContentRepository;

final class ReferencesPresenter extends AuthenticatedPresenter
{
	public function __construct(
		private readonly ReferenceRepository $references,
		private readonly SiteContentRepository $content,
	) {
		parent::__construct();
	}

	public function renderDefault(?int $edit = null): void
	{
		if ($this->getHttpRequest()->isMethod('POST')) {
			$this->processPost();
		}

		$allReferences = $this->references->all();
		$editing = null;
		if ($edit !== null) {
			$editing = $this->references->find($edit);
			if ($editing === null) {
				$this->error('Reference nebyla nalezena.', 404);
			}
		}

		$this->template->pageTitle = 'Správa referencí | TAWNY TRADING';
		$this->template->metaDescription = 'Správa referencí společnosti TAWNY TRADING.';
		$this->template->canonicalUrl = 'https://tawnytrading.cz/admin/reference/';
		$this->template->isAdmin = true;
		$this->template->csrfToken = $this->getCsrfToken();
		$this->template->references = $allReferences;
		$this->template->editingReference = $editing;
		$this->template->referenceHeading = $this->content->all()['home.references.title'];
	}

	private function processPost(): void
	{
		$post = $this->getHttpRequest()->getPost();
		$this->requireValidCsrf($post['csrf'] ?? null);
		$operation = $post['operation'] ?? null;
		$id = filter_var($post['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

		if ($operation === 'save-heading') {
			$heading = $this->validateTitle($post['heading'] ?? null);
			if ($heading === null) {
				$this->flashMessage('Nadpis musí obsahovat 1 až 255 znaků.', 'error');
				$this->redirect(':Admin:References:default');
			}

			$this->content->saveMany(['home.references.title' => $heading]);
			$this->flashMessage('Nadpis sekce referencí byl uložen.', 'success');
			$this->redirect(':Admin:References:default');
		}

		if ($operation === 'add' || $operation === 'edit') {
			$title = $this->validateTitle($post['title'] ?? null);
			if ($title === null) {
				$this->flashMessage('Název reference musí obsahovat 1 až 255 znaků.', 'error');
				$this->redirect(':Admin:References:default');
			}

			if ($operation === 'add') {
				$this->references->add($title);
				$this->flashMessage('Reference byla přidána.', 'success');
			} elseif ($id !== false) {
				$this->references->update((int) $id, $title);
				$this->flashMessage('Reference byla uložena.', 'success');
			} else {
				$this->error('Neplatné ID reference.', 400);
			}

			$this->redirect(':Admin:References:default');
		}

		if ($operation === 'delete' && $id !== false) {
			$this->references->delete((int) $id);
			$this->flashMessage('Reference byla odstraněna.', 'success');
			$this->redirect(':Admin:References:default');
		}

		if (($operation === 'move-up' || $operation === 'move-down') && $id !== false) {
			$this->references->move((int) $id, $operation === 'move-up' ? -1 : 1);
			$this->flashMessage('Pořadí referencí bylo změněno.', 'success');
			$this->redirect(':Admin:References:default');
		}

		$this->error('Požadavek nelze zpracovat.', 400);
	}

	private function validateTitle(mixed $value): ?string
	{
		if (!is_string($value)) {
			return null;
		}

		$title = trim($value);
		if ($title === '' || mb_strlen($title, 'UTF-8') > 255) {
			return null;
		}
		return $title;
	}
}
