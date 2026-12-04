<?php
declare(strict_types=1);

namespace App\FrontModule\Presenters;

use App\Common\BasePresenter;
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
		$this->template->workGalleryPhotos = [
			[
				'path' => $content['home.image.hero_main'],
				'srcset' => $this->template->imageSources['hero_main'],
				'width' => 1800,
				'height' => 810,
				'alt' => 'Venkovní měření hluku v terénu',
			],
			[
				'path' => $content['home.image.hero_equipment'],
				'srcset' => $this->template->imageSources['hero_equipment'],
				'width' => 1800,
				'height' => 811,
				'alt' => 'Měřicí přístroj připravený k práci',
			],
			[
				'path' => $content['home.image.hero_room'],
				'srcset' => $this->template->imageSources['hero_room'],
				'width' => 1800,
				'height' => 1350,
				'alt' => 'Akustické měření v interiéru',
			],
			[
				'path' => $content['home.image.about'],
				'srcset' => $this->template->imageSources['about'],
				'width' => 1800,
				'height' => 811,
				'alt' => 'Měření hluku v okolí budovy',
			],
		];
		$this->template->stockImagePaths = [
			'hero_main' => 'assets/images/stock-office-facade-mono.jpg',
			'hero_equipment' => 'assets/images/stock-cooling-towers.jpg',
			'hero_room' => 'assets/images/stock-glass-facade-clouds.jpg',
			'about' => 'assets/images/stock-building-facade.jpg',
		];
		$this->template->stockImageSources = [];
		foreach ($this->template->stockImagePaths as $key => $path) {
			$this->template->stockImageSources[$key] = $this->images->sourceSet($path);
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
