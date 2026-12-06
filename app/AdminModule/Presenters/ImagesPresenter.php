<?php
declare(strict_types=1);

namespace App\AdminModule\Presenters;

use App\Model\GalleryRepository;
use App\Model\ResponsiveImageManager;
use App\Model\SiteContentRepository;
use InvalidArgumentException;
use Nette\Http\FileUpload;
use RuntimeException;

final class ImagesPresenter extends AuthenticatedPresenter
{
	private const IMAGES = [
		'hero_main' => ['key' => 'home.image.hero_main', 'label' => 'Hlavní fotografie úvodní sekce'],
		'hero_equipment' => ['key' => 'home.image.hero_equipment', 'label' => 'Druhá fotografie úvodní sekce'],
		'hero_room' => ['key' => 'home.image.hero_room', 'label' => 'Třetí fotografie úvodní sekce'],
		'about' => ['key' => 'home.image.about', 'label' => 'Fotografie společnosti'],
	];

	public function __construct(
		private readonly SiteContentRepository $content,
		private readonly ResponsiveImageManager $images,
		private readonly GalleryRepository $gallery,
	) {
		parent::__construct();
	}

	public function renderDefault(): void
	{
		if ($this->getHttpRequest()->isMethod('POST')) {
			$this->processPost();
		}

		$values = $this->content->all();
		$items = [];
		foreach (self::IMAGES as $slot => $image) {
			$path = $values[$image['key']];
			$items[] = [
				'slot' => $slot,
				'label' => $image['label'],
				'path' => $path,
				'srcset' => $this->images->sourceSet($path),
			];
		}

		$gallery = [];
		foreach ($this->gallery->all($values) as $photo) {
			$photo['srcset'] = $this->images->sourceSet($photo['path']);
			$gallery[] = $photo;
		}

		$this->template->pageTitle = 'Fotografie | TAWNY TRADING';
		$this->template->metaDescription = 'Správa fotografií webu.';
		$this->template->canonicalUrl = 'https://tawnytrading.cz/admin/fotografie/';
		$this->template->images = $items;
		$this->template->gallery = $gallery;
	}

	private function processPost(): void
	{
		$post = $this->getHttpRequest()->getPost();
		$operation = $post['operation'] ?? 'replace';
		if ($operation === 'delete_gallery') {
			$this->processDelete($post);
			return;
		}

		$this->processUpload($post, $operation === 'add_gallery');
	}

	/** @param array<string, mixed> $post */
	private function processUpload(array $post, bool $isGalleryUpload): void
	{
		$this->requireValidCsrf($post['csrf'] ?? null);
		$slot = $post['slot'] ?? null;
		if (!$isGalleryUpload && (!is_string($slot) || !isset(self::IMAGES[$slot]))) {
			$this->error('Neplatné označení obrázku.', 400);
		}

		$files = $this->getHttpRequest()->getFiles();
		$upload = $files['image'] ?? null;
		if (!$upload instanceof FileUpload || !$upload->hasFile()) {
			$this->flashMessage('Vyberte obrázek k nahrání.', 'error');
			$this->redirect(':Admin:Images:default');
		}

		try {
			$path = $this->images->store($upload, $isGalleryUpload ? 'gallery' : (string) $slot);
			$dimensions = $this->images->dimensions($path);
		} catch (InvalidArgumentException | RuntimeException $error) {
			$this->flashMessage($error->getMessage(), 'error');
			$this->redirect(':Admin:Images:default');
		}

		$values = $this->content->all();
		if ($isGalleryUpload) {
			$gallery = $this->gallery->all($values);
			$gallery[] = [
				'id' => bin2hex(random_bytes(8)),
				'path' => $path,
				'width' => $dimensions['width'],
				'height' => $dimensions['height'],
				'alt' => $this->galleryAlt($post['alt'] ?? null),
			];
			$this->content->saveMany([GalleryRepository::CONTENT_KEY => $this->gallery->encode($gallery)]);
			$this->flashMessage('Fotografie byla nahrána.', 'success');
			$this->redirect(':Admin:Images:default');
		}

		$key = self::IMAGES[(string) $slot]['key'];
		$this->content->saveMany([$key => $path]);
		$this->flashMessage('Fotografie byla nahrána.', 'success');
		$this->redirect(':Admin:Images:default');
	}

	/** @param array<string, mixed> $post */
	private function processDelete(array $post): void
	{
		$this->requireValidCsrf($post['csrf'] ?? null);
		$id = $post['id'] ?? null;
		if (!is_string($id) || $id === '') {
			$this->error('Neplatné označení fotografie.', 400);
		}

		$values = $this->content->all();
		$gallery = $this->gallery->all($values);
		$deleted = null;
		$remaining = [];
		foreach ($gallery as $photo) {
			if ($photo['id'] === $id && $deleted === null) {
				$deleted = $photo;
				continue;
			}
			$remaining[] = $photo;
		}

		if ($deleted === null) {
			$this->flashMessage('Fotografie nebyla nalezena.', 'error');
			$this->redirect(':Admin:Images:default');
		}

		$this->content->saveMany([GalleryRepository::CONTENT_KEY => $this->gallery->encode($remaining)]);
		$fixedPaths = array_map(
			fn(array $image): string => $values[$image['key']],
			array_values(self::IMAGES),
		);
		$stillUsed = in_array($deleted['path'], $fixedPaths, true)
			|| array_reduce($remaining, static fn(bool $used, array $photo): bool => $used || $photo['path'] === $deleted['path'], false);

		if (!$stillUsed && str_starts_with($deleted['path'], 'assets/uploads/')) {
			try {
				$this->images->delete($deleted['path']);
			} catch (InvalidArgumentException | RuntimeException $error) {
				$this->flashMessage($error->getMessage(), 'error');
				$this->redirect(':Admin:Images:default');
			}
		}

		$this->flashMessage('Fotografie byla smazána.', 'success');
		$this->redirect(':Admin:Images:default');
	}

	private function galleryAlt(mixed $value): string
	{
		if (!is_string($value) || trim($value) === '') {
			return 'Fotografie z měření';
		}

		return mb_substr(trim($value), 0, 255);
	}
}
