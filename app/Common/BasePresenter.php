<?php
declare(strict_types=1);

namespace App\Common;

use LogicException;
use Nette\Application\UI\Presenter;
use Nette\Http\SessionSection;
use RuntimeException;

abstract class BasePresenter extends Presenter
{
	private const MODULE_DIRECTORIES = [
		'Admin' => 'AdminModule',
		'Front' => 'FrontModule',
	];

	protected function startup(): void
	{
		parent::startup();
		$this->setLayout(APP_ROOT . '/app/Common/templates/@layout.latte');

		$response = $this->getHttpResponse();
		$response->setHeader('X-Content-Type-Options', 'nosniff');
		$response->setHeader('X-Frame-Options', 'SAMEORIGIN');
		$response->setHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
		$response->setHeader('Permissions-Policy', 'camera=(), geolocation=(), microphone=()');
		$requestPath = $this->getHttpRequest()->getUrl()->getPath();
		if ($requestPath === '/admin' || str_starts_with($requestPath, '/admin/')) {
			$response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');
		}
		if ($this->getHttpRequest()->isSecured()) {
			$response->setHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
		}
	}

	protected function beforeRender(): void
	{
		parent::beforeRender();
		$content = require APP_ROOT . '/data/site-content.php';
		$navigation = require APP_ROOT . '/data/navigation.php';
		$isAdmin = str_starts_with($this->getName(), 'Admin:');

		$this->template->content ??= $content;
		$this->template->navigation ??= $navigation;
		$assetVersions = [];
		foreach (['css' => 'site.css', 'js' => 'site.js'] as $type => $filename) {
			$modifiedAt = filemtime(APP_ROOT . '/www/assets/' . $type . '/' . $filename);
			if ($modifiedAt === false) {
				throw new RuntimeException(sprintf('The public %s asset is unavailable.', $type));
			}
			$assetVersions[$type] = $modifiedAt;
		}
		$this->template->assetVersions = $assetVersions;
		$this->template->phoneHref ??= 'tel:' . preg_replace('/[^0-9+]/', '', $content['contact.phone']);
		$this->template->searchConsoleVerification ??= '';
		$this->template->isAdmin ??= $isAdmin;
		$this->template->noIndex ??= false;
		$this->template->isAuthenticatedAdmin = !empty($this->adminSession()->userId);
		$this->template->username ??= (string) ($this->adminSession()->username ?? '');
		if ($this->template->isAuthenticatedAdmin) {
			$this->template->csrfToken ??= $this->getCsrfToken();
		}
	}

	public function formatTemplateFiles(): array
	{
		$presenterName = $this->getName();
		$separator = strpos($presenterName, ':');
		if ($separator === false) {
			throw new LogicException("Presenter name must include a module: {$presenterName}");
		}

		$module = substr($presenterName, 0, $separator);
		$moduleDirectory = self::MODULE_DIRECTORIES[$module] ?? null;
		if ($moduleDirectory === null) {
			throw new LogicException("Unsupported presenter module: {$module}");
		}

		$presenterPath = str_replace(':', '/', substr($presenterName, $separator + 1));
		return [APP_ROOT . '/app/' . $moduleDirectory . '/templates/' . $presenterPath . '/' . $this->getView() . '.latte'];
	}

	public function formatLayoutTemplateFiles(): array
	{
		return [APP_ROOT . '/app/Common/templates/@layout.latte'];
	}

	protected function getCsrfToken(): string
	{
		$session = $this->getSession('admin');
		if (!is_string($session->csrfToken ?? null) || strlen($session->csrfToken) !== 64) {
			$session->csrfToken = bin2hex(random_bytes(32));
		}
		return $session->csrfToken;
	}

	protected function requireValidCsrf(mixed $submittedToken): void
	{
		$expectedToken = $this->getCsrfToken();
		if (!is_string($submittedToken) || !hash_equals($expectedToken, $submittedToken)) {
			$this->error('Platnost formuláře vypršela. Obnovte stránku a zkuste to znovu.', 403);
		}
	}

	protected function adminSession(): SessionSection
	{
		return $this->getSession('admin');
	}
}
