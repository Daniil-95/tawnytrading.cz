<?php
declare(strict_types=1);

namespace App\AdminModule\Presenters;

use App\Model\AdminUserRepository;

final class UsersPresenter extends AuthenticatedPresenter
{
	public function __construct(private readonly AdminUserRepository $users)
	{
		parent::__construct();
	}

	public function renderDefault(): void
	{
		if ($this->getHttpRequest()->isMethod('POST')) {
			$this->processPost();
		}
		$this->template->pageTitle = 'Administrátoři | TAWNY TRADING';
		$this->template->metaDescription = 'Správa uživatelských účtů administrace.';
		$this->template->canonicalUrl = 'https://tawnytrading.cz/admin/uzivatele/';
		$this->template->users = $this->users->all();
		$this->template->currentUserId = (int) $this->adminSession()->userId;
	}

	private function processPost(): void
	{
		$post = $this->getHttpRequest()->getPost();
		$this->requireValidCsrf($post['csrf'] ?? null);
		$operation = $post['operation'] ?? null;
		$id = filter_var($post['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

		if ($operation === 'delete' && $id !== false) {
			if ((int) $this->adminSession()->userId === (int) $id) {
				$this->flashMessage('Účet, pod kterým jste přihlášeni, nelze odstranit.', 'error');
			} else {
				try {
					$this->users->delete((int) $id);
					$this->flashMessage('Administrátorský účet byl odstraněn.', 'success');
				} catch (\RuntimeException $error) {
					$this->flashMessage($error->getMessage(), 'error');
				}
			}
			$this->redirect(':Admin:Users:default');
		}

		if ($operation === 'password' && $id !== false) {
			$password = $post['password'] ?? null;
			if (!is_string($password) || strlen($password) < 12 || strlen($password) > 72) {
				$this->flashMessage('Nové heslo musí mít 12 až 72 bajtů.', 'error');
				$this->redirect(':Admin:Users:default');
			}
			try {
				$this->users->updatePassword((int) $id, $password);
			} catch (\RuntimeException $error) {
				$this->flashMessage($error->getMessage(), 'error');
				$this->redirect(':Admin:Users:default');
			}
			$this->flashMessage('Heslo administrátora bylo změněno.', 'success');
			$this->redirect(':Admin:Users:default');
		}

		if ($operation === 'create') {
			$username = $post['username'] ?? null;
			$password = $post['password'] ?? null;
			if (
				!is_string($username)
				|| !preg_match('/^[\pL\pN._@-]{3,100}$/u', $username)
				|| !is_string($password)
				|| strlen($password) < 12
				|| strlen($password) > 72
			) {
				$this->flashMessage('Zadejte uživatelské jméno (3–100 znaků) a heslo (12 až 72 bajtů).', 'error');
				$this->redirect(':Admin:Users:default');
			}
			try {
				$this->users->create($username, $password);
			} catch (\PDOException $error) {
				if ((string) $error->getCode() !== '23000') {
					throw $error;
				}
				$this->flashMessage('Toto uživatelské jméno se již používá.', 'error');
				$this->redirect(':Admin:Users:default');
			}
			$this->flashMessage('Nový administrátorský účet byl vytvořen.', 'success');
			$this->redirect(':Admin:Users:default');
		}

		$this->error('Požadavek nelze zpracovat.', 400);
	}
}
