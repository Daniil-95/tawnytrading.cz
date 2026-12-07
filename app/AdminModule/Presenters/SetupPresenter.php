<?php
declare(strict_types=1);

namespace App\AdminModule\Presenters;

use App\Common\BasePresenter;
use App\Model\AdminUserRepository;
use App\Model\LegalSectionRepository;
use App\Model\NavigationRepository;
use App\Model\ReferenceRepository;
use App\Model\SiteContentRepository;
use App\Security\AdminSetupToken;

final class SetupPresenter extends BasePresenter
{
	public function __construct(
		private readonly AdminUserRepository $users,
		private readonly AdminSetupToken $setupToken,
		private readonly SiteContentRepository $siteContent,
		private readonly NavigationRepository $navigation,
		private readonly LegalSectionRepository $legalSections,
		private readonly ReferenceRepository $references,
	) {
		parent::__construct();
	}

	protected function startup(): void
	{
		parent::startup();
		$this->getHttpResponse()->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');
		$this->requireSetupAvailable();
		$this->template->isAdmin = true;
		$this->template->noIndex = true;
	}

	public function renderDefault(): void
	{
		$this->template->pageTitle = 'První administrátorský účet | TAWNY TRADING';
		$this->template->metaDescription = '';
		$this->template->csrfToken = $this->getCsrfToken();
	}

	public function actionDefault(): void
	{
		if (!$this->getHttpRequest()->isMethod('POST')) {
			return;
		}

		$this->requireSetupAvailable();
		$post = $this->getHttpRequest()->getPost();
		$this->requireValidCsrf($post['csrf'] ?? null);

		$submittedToken = $post['setup_token'] ?? null;
		if (
			!is_string($submittedToken)
			|| strlen($submittedToken) > 256
			|| !hash_equals($this->setupToken->value, $submittedToken)
		) {
			$this->flashMessage('Ověřovací kód není platný.', 'error');
			return;
		}

		$username = $post['username'] ?? null;
		$password = $post['password'] ?? null;
		if (
			!is_string($username)
			|| !preg_match('/^[\pL\pN._@-]{3,100}$/u', $username)
			|| !is_string($password)
			|| strlen($password) < 12
			|| strlen($password) > 72
		) {
			$this->flashMessage('Zadejte platné uživatelské jméno a heslo v požadované délce.', 'error');
			return;
		}

		$this->siteContent->seedDefaults();
		$this->navigation->seedDefaults();
		$this->legalSections->seedDefaults();
		$this->references->seedDefaults();

		if (!$this->users->createFirst($username, $password)) {
			$this->error('Tato stránka již není dostupná.', 404);
		}

		$this->flashMessage('První účet administrátora byl vytvořen. Nyní se můžete přihlásit.', 'success');
		$this->redirect(':Admin:Login:default');
	}

	private function requireSetupAvailable(): void
	{
		$tokenLength = strlen($this->setupToken->value);
		if ($tokenLength < 32 || $tokenLength > 256 || $this->users->count() !== 0) {
			$this->error('Tato stránka není dostupná.', 404);
		}
	}
}
