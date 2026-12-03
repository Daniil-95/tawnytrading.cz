<?php
declare(strict_types=1);

namespace App\AdminModule\Presenters;

use App\Common\BasePresenter;
use App\Model\ReferenceRepository;

final class ReferencesPresenter extends BasePresenter
{
	public function __construct(private readonly ReferenceRepository $references)
	{
		parent::__construct();
	}

	protected function startup(): void
	{
		parent::startup();
		if (empty($this->adminSession()->userId)) {
			$this->redirect(':Admin:Login:default');
		}

		if ($this->getHttpRequest()->isMethod('POST')) {
			$this->processPost();
		}
	}

	public function renderDefault(?int $edit = null): void
	{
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
		$this->template->username = (string) ($this->adminSession()->username ?? '');
		$this->template->references = $allReferences;
		$this->template->editingReference = $editing;
	}

	private function processPost(): void
	{
		$post = $this->getHttpRequest()->getPost();
		$this->requireValidCsrf($post['csrf'] ?? null);
		$operation = $post['operation'] ?? null;
		$id = filter_var($post['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

		if ($operation === 'logout') {
			$this->getSession()->start();
			$this->adminSession()->remove();
			session_regenerate_id(true);
			$this->redirect(':Admin:Login:default');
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
