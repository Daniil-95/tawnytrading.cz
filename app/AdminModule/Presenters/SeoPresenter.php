<?php
declare(strict_types=1);

namespace App\AdminModule\Presenters;

use App\Model\SiteContentRepository;

final class SeoPresenter extends AuthenticatedPresenter
{
	private const FIELDS = [
		'seo.home.title' => ['label' => 'Titulek hlavní stránky', 'rows' => 1],
		'seo.home.description' => ['label' => 'Popis hlavní stránky', 'rows' => 3],
		'seo.gdpr.title' => ['label' => 'Titulek stránky GDPR', 'rows' => 1],
		'seo.gdpr.description' => ['label' => 'Popis stránky GDPR', 'rows' => 3],
		'seo.search_console_verification' => ['label' => 'Google Search Console ověřovací kód (volitelné)', 'rows' => 1],
	];

	public function __construct(private readonly SiteContentRepository $content)
	{
		parent::__construct();
	}

	public function renderDefault(): void
	{
		if ($this->getHttpRequest()->isMethod('POST')) {
			$post = $this->getHttpRequest()->getPost();
			$this->requireValidCsrf($post['csrf'] ?? null);
			$submitted = $post['content'] ?? null;
			if (!is_array($submitted)) {
				$this->error('Neplatný obsah formuláře.', 400);
			}

			$values = [];
			foreach (self::FIELDS as $key => $_field) {
				$value = $submitted[$key] ?? null;
				if (!is_string($value) || mb_strlen($value, 'UTF-8') > 1000) {
					$this->flashMessage('Zkontrolujte zadané hodnoty.', 'error');
					$this->redirect(':Admin:Seo:default');
				}
				$values[$key] = trim($value);
			}
			$this->content->saveMany($values);
			$this->flashMessage('Nastavení SEO bylo uloženo.', 'success');
			$this->redirect(':Admin:Seo:default');
		}

		$this->template->pageTitle = 'SEO | TAWNY TRADING';
		$this->template->metaDescription = 'Správa metadat a ověření Google Search Console.';
		$this->template->canonicalUrl = 'https://tawnytrading.cz/admin/seo/';
		$this->template->fields = self::FIELDS;
		$this->template->values = $this->content->all();
	}
}
