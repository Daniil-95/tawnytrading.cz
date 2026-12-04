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

	public function renderDefault(): void
	{
		if ($this->getHttpRequest()->isMethod('POST')) {
			$this->processPost();
		}

		$content = $this->content->all();
		$legalContent = $content['legal.content_html'] !== ''
			? $content['legal.content_html']
			: $this->sections->legacyContentHtml();
		$this->template->pageTitle = 'Ochrana osobních údajů | TAWNY TRADING';
		$this->template->metaDescription = 'Úprava textu GDPR.';
		$this->template->canonicalUrl = 'https://tawnytrading.cz/admin/gdpr/';
		$this->template->pageHeading = $content['legal.title'];
		$this->template->legalContentHtml = $this->sections->sanitizeRichContent($legalContent);
	}

	private function processPost(): void
	{
		$post = $this->getHttpRequest()->getPost();
		$this->requireValidCsrf($post['csrf'] ?? null);
		$operation = $post['operation'] ?? null;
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

		if ($operation !== 'save-content') {
			$this->error('Požadavek nelze zpracovat.', 400);
		}

		$html = $post['content_html'] ?? null;
		if (!is_string($html) || mb_strlen($html, 'UTF-8') > 50000) {
			$this->flashMessage('Obsah stránky je příliš dlouhý nebo neplatný.', 'error');
			$this->redirect(':Admin:Gdpr:default');
		}

		$sanitizedHtml = $this->sections->sanitizeRichContent($html);
		$plainText = html_entity_decode(strip_tags($sanitizedHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		if (trim($plainText, " \t\n\r\0\x0B\xC2\xA0") === '') {
			$this->flashMessage('Text stránky nesmí být prázdný.', 'error');
			$this->redirect(':Admin:Gdpr:default');
		}

		$this->content->saveMany(['legal.content_html' => $sanitizedHtml]);
		$this->flashMessage('Text GDPR byl uložen.', 'success');
		$this->redirect(':Admin:Gdpr:default');
	}
}
