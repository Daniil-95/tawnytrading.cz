<?php
declare(strict_types=1);

namespace App\AdminModule\Presenters;

use App\Common\BasePresenter;

abstract class AuthenticatedPresenter extends BasePresenter
{
	protected function startup(): void
	{
		parent::startup();
		$this->getHttpResponse()->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');
		$userId = $this->adminSession()->userId;
		if (
			(!is_int($userId) && !ctype_digit((string) ($userId ?? '')))
			|| (int) $userId < 1
		) {
			$this->redirect(':Admin:Login:default');
		}

		$this->template->isAdmin = true;
		$this->template->username = (string) ($this->adminSession()->username ?? '');

		if ($this->getHttpRequest()->isMethod('POST')) {
			$post = $this->getHttpRequest()->getPost();
			if (($post['operation'] ?? null) === 'logout') {
				$this->requireValidCsrf($post['csrf'] ?? null);
				$this->getSession()->start();
				$this->adminSession()->remove();
				session_regenerate_id(true);
				$this->redirect(':Admin:Login:default');
			}
		}
	}

	protected function beforeRender(): void
	{
		parent::beforeRender();
		$this->template->csrfToken = $this->getCsrfToken();
		$this->template->username = (string) ($this->adminSession()->username ?? '');
		$this->template->isAdmin = true;
	}
}
