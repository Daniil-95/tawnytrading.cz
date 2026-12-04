<?php
declare(strict_types=1);

namespace App\FrontModule\Presenters;

use App\Common\BasePresenter;
use App\Model\LegalSectionRepository;
use App\Model\NavigationRepository;
use App\Model\SiteContentRepository;

final class GdprPresenter extends BasePresenter
{
	public function __construct(
		private readonly LegalSectionRepository $legalSections,
		private readonly SiteContentRepository $siteContent,
		private readonly NavigationRepository $navigation,
	) {
		parent::__construct();
	}

	public function renderDefault(): void
	{
		$content = $this->siteContent->all();
		$legalContent = $content['legal.content_html'] !== ''
			? $content['legal.content_html']
			: $this->legalSections->legacyContentHtml();
		$this->template->pageTitle = $content['seo.gdpr.title'];
		$this->template->metaDescription = $content['seo.gdpr.description'];
		$this->template->pageHeading = $content['legal.title'];
		$this->template->canonicalUrl = 'https://tawnytrading.cz/ochrana-osobnich-udaju/';
		$this->template->isAdmin = false;
		$this->template->legalContentHtml = $this->legalSections->sanitizeRichContent($legalContent);
		$this->template->navigation = $this->navigation->all(true);
		$this->template->phoneHref = 'tel:' . preg_replace('/[^0-9+]/', '', $content['contact.phone']);
		$this->template->content = $content;
		$this->template->searchConsoleVerification = $content['seo.search_console_verification'];
	}
}
