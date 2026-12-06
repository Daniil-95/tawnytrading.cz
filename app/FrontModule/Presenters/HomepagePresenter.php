<?php
declare(strict_types=1);

namespace App\FrontModule\Presenters;

use App\Common\BasePresenter;
use App\Model\GalleryRepository;
use App\Model\NavigationRepository;
use App\Model\ReferenceRepository;
use App\Model\ResponsiveImageManager;
use App\Model\SiteContentRepository;

final class HomepagePresenter extends BasePresenter
{
	public function __construct(
		private readonly ReferenceRepository $references,
		private readonly SiteContentRepository $siteContent,
		private readonly NavigationRepository $navigation,
		private readonly ResponsiveImageManager $images,
		private readonly GalleryRepository $gallery,
	) {
		parent::__construct();
	}

	public function renderDefault(): void
	{
		$content = $this->siteContent->all();
		$imageKeys = ['hero_main', 'hero_equipment', 'hero_room', 'about'];

		$this->template->pageTitle = $content['seo.home.title'];
		$this->template->metaDescription = $content['seo.home.description'];
		$this->template->canonicalUrl = 'https://tawnytrading.cz/';
		$this->template->isAdmin = false;
		$this->template->content = $content;
		$this->template->navigation = $this->navigation->all(true);
		$references = $this->references->all();
		$this->template->featuredReferences = array_slice($references, 0, 9);
		$this->template->additionalReferences = array_slice($references, 9);
		$this->template->referenceTotalCount = count($references);
		$this->template->heroTitleLines = $this->splitLines($content['home.hero.title']);
		$this->template->services = [];
		for ($number = 1; $number <= 3; $number++) {
			$this->template->services[] = [
				'title' => $content["home.service.{$number}.title"],
				'intro' => $content["home.service.{$number}.intro"],
				'items' => $this->splitLines($content["home.service.{$number}.items"]),
			];
		}
		$this->template->imageSources = [];
		foreach ($imageKeys as $key) {
			$path = $content['home.image.' . $key];
			$this->template->imageSources[$key] = $this->images->sourceSet($path);
		}
		$this->template->workGalleryPhotos = [];
		foreach ($this->gallery->all($content) as $photo) {
			$photo['srcset'] = $this->images->sourceSet($photo['path']);
			$this->template->workGalleryPhotos[] = $photo;
		}
		$this->template->phoneHref = 'tel:' . preg_replace('/[^0-9+]/', '', $content['contact.phone']);
		$this->template->searchConsoleVerification = $content['seo.search_console_verification'];
	}

	/** @return list<string> */
	private function splitLines(string $text): array
	{
		$lines = preg_split('/\R/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
		return $lines === false ? [] : array_values(array_map('trim', $lines));
	}
}
