<?php
declare(strict_types=1);

namespace App\AdminModule\Presenters;

use App\Model\ResponsiveImageManager;
use App\Model\SiteContentRepository;
use InvalidArgumentException;
use Nette\Http\FileUpload;

final class ImagesPresenter extends AuthenticatedPresenter
{
	private const IMAGES = [
		'hero_main' => ['key' => 'home.image.hero_main', 'label' => 'Hlavní fotografie úvodní sekce'],
		'hero_equipment' => ['key' => 'home.image.hero_equipment', 'label' => 'Fotografie měřicího vybavení'],
		'hero_room' => ['key' => 'home.image.hero_room', 'label' => 'Fotografie měření v interiéru'],
		'about' => ['key' => 'home.image.about', 'label' => 'Fotografie společnosti'],
	];

	public function __construct(
		private readonly SiteContentRepository $content,
		private readonly ResponsiveImageManager $images,
	) {
		parent::__construct();
	}

	public function renderDefault(): void
	{
		if ($this->getHttpRequest()->isMethod('POST')) {
			$this->processUpload();
		}

		$values = $this->content->all();
		$items = [];
		foreach (self::IMAGES as $slot => $image) {
			$items[] = [
				'slot' => $slot,
				'label' => $image['label'],
				'path' => $values[$image['key']],
				'srcset' => $this->images->sourceSet($values[$image['key']]),
			];
		}
		$this->template->pageTitle = 'Fotografie | TAWNY TRADING';
		$this->template->metaDescription = 'Správa fotografií webu.';
		$this->template->canonicalUrl = 'https://tawnytrading.cz/admin/fotografie/';
		$this->template->images = $items;
	}

	private function processUpload(): void
	{
		$post = $this->getHttpRequest()->getPost();
		$this->requireValidCsrf($post['csrf'] ?? null);
		$slot = $post['slot'] ?? null;
		if (!is_string($slot) || !isset(self::IMAGES[$slot])) {
			$this->error('Neplatné označení obrázku.', 400);
		}

		$files = $this->getHttpRequest()->getFiles();
		$upload = $files['image'] ?? null;
		if (!$upload instanceof FileUpload || !$upload->hasFile()) {
			$this->flashMessage('Vyberte obrázek k nahrání.', 'error');
			$this->redirect(':Admin:Images:default');
		}

		try {
			$path = $this->images->store($upload, $slot);
		} catch (InvalidArgumentException $error) {
			$this->flashMessage($error->getMessage(), 'error');
			$this->redirect(':Admin:Images:default');
		}

		$this->content->saveMany([self::IMAGES[$slot]['key'] => $path]);
		$this->flashMessage('Fotografie byla nahrána a optimalizována.', 'success');
		$this->redirect(':Admin:Images:default');
	}
}
