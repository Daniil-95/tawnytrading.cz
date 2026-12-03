<?php
declare(strict_types=1);

namespace App\AdminModule\Presenters;

use App\Common\BasePresenter;
use App\Security\AdminAuthenticator;

final class LoginPresenter extends BasePresenter
{
	public function __construct(private readonly AdminAuthenticator $authenticator)
	{
		parent::__construct();
	}

	public function renderDefault(): void
	{
		if (!empty($this->adminSession()->userId)) {
			$this->redirect(':Admin:References:default');
		}

		$this->template->pageTitle = 'Přihlášení do administrace | TAWNY TRADING';
		$this->template->metaDescription = 'Přihlášení do správy referencí společnosti TAWNY TRADING.';
		$this->template->canonicalUrl = 'https://tawnytrading.cz/admin/prihlaseni/';
		$this->template->isAdmin = true;
		$this->template->csrfToken = $this->getCsrfToken();
	}

	public function actionDefault(): void
	{
		if (!$this->getHttpRequest()->isMethod('POST')) {
			return;
		}

		$post = $this->getHttpRequest()->getPost();
		$this->requireValidCsrf($post['csrf'] ?? null);

		$username = trim((string) ($post['username'] ?? ''));
		$password = (string) ($post['password'] ?? '');
		if ($username === '' || strlen($username) > 100 || $password === '' || strlen($password) > 1024) {
			$this->flashMessage('Zadejte platné přihlašovací údaje.', 'error');
			return;
		}

		$session = $this->adminSession();
		$now = time();
		if (is_int($session->lockedUntil ?? null) && $session->lockedUntil > $now) {
			$this->flashMessage('Příliš mnoho pokusů. Zkuste to znovu za několik minut.', 'error');
			return;
		}

		$identity = $this->authenticator->authenticate($username, $password);
		if ($identity === null) {
			$attempts = (int) ($session->loginAttempts ?? 0) + 1;
			$session->loginAttempts = $attempts;
			if ($attempts >= 5) {
				$session->lockedUntil = $now + 900;
				$session->loginAttempts = 0;
			}
			$this->flashMessage('Přihlášení se nezdařilo. Zkontrolujte uživatelské jméno a heslo.', 'error');
			return;
		}

		$this->getSession()->start();
		session_regenerate_id(true);
		$session = $this->adminSession();
		$session->userId = $identity['id'];
		$session->username = $identity['username'];
		$session->loginAttempts = 0;
		$session->lockedUntil = 0;
		$session->csrfToken = bin2hex(random_bytes(32));
		$session->setExpiration('2 hours');

		$this->redirect(':Admin:References:default');
	}
}
