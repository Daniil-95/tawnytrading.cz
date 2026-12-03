<?php
declare(strict_types=1);

namespace App\AdminModule\Presenters;

use App\Model\NavigationRepository;

final class NavigationPresenter extends AuthenticatedPresenter
{
	private const TARGETS = [
		'#sluzby' => 'Služby',
		'#o-spolecnosti' => 'O společnosti',
		'#reference' => 'Reference',
		'#kontakt' => 'Kontakt',
	];

	public function __construct(private readonly NavigationRepository $navigation)
	{
		parent::__construct();
	}

	public function renderDefault(?int $edit = null): void
	{
		if ($this->getHttpRequest()->isMethod('POST')) {
			$this->processPost();
		}

		$editing = $edit === null ? null : $this->navigation->find($edit);
		if ($edit !== null && $editing === null) {
			$this->error('Položka navigace nebyla nalezena.', 404);
		}
		$this->template->pageTitle = 'Navigace | TAWNY TRADING';
		$this->template->metaDescription = 'Úprava navigace webu.';
		$this->template->canonicalUrl = 'https://tawnytrading.cz/admin/navigace/';
		$this->template->items = $this->navigation->all();
		$this->template->editing = $editing;
		$this->template->targets = self::TARGETS;
	}

	private function processPost(): void
	{
		$post = $this->getHttpRequest()->getPost();
		$this->requireValidCsrf($post['csrf'] ?? null);
		$operation = $post['operation'] ?? null;
		$id = filter_var($post['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

		if ($operation === 'delete' && $id !== false) {
			$this->navigation->delete((int) $id);
			$this->flashMessage('Položka navigace byla odstraněna.', 'success');
			$this->redirect(':Admin:Navigation:default');
		}

		if ($operation !== 'save' || ($id === false && isset($post['id']))) {
			$this->error('Požadavek nelze zpracovat.', 400);
		}
		$label = $post['label'] ?? null;
		$target = $post['target'] ?? null;
		$order = filter_var($post['sort_order'] ?? null, FILTER_VALIDATE_INT);
		if (
			!is_string($label)
			|| trim($label) === ''
			|| mb_strlen(trim($label), 'UTF-8') > 100
			|| !is_string($target)
			|| !isset(self::TARGETS[$target])
			|| $order === false
			|| $order < -10000
			|| $order > 10000
		) {
			$this->flashMessage('Zkontrolujte název, cíl a pořadí položky.', 'error');
			$this->redirect(':Admin:Navigation:default');
		}

		$this->navigation->save(
			isset($post['id']) ? (int) $id : null,
			trim($label),
			$target,
			$order,
			($post['is_visible'] ?? null) === '1',
		);
		$this->flashMessage('Navigace byla uložena.', 'success');
		$this->redirect(':Admin:Navigation:default');
	}
}
