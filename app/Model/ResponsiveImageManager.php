<?php
declare(strict_types=1);

namespace App\Model;

use InvalidArgumentException;
use Nette\Http\FileUpload;
use RuntimeException;
use Throwable;

final class ResponsiveImageManager
{
	private const MAX_UPLOAD_SIZE = 8 * 1024 * 1024;
	private const MAX_PIXELS = 20_000_000;
	private const WIDTHS = [480, 900, 1600];
	private const ACCEPTED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

	public function store(FileUpload $upload, string $slot): string
	{
		if (!$upload->hasFile()) {
			throw new InvalidArgumentException('Vyberte obrázek k nahrání.');
		}
		if (!$upload->isOk()) {
			throw new InvalidArgumentException($this->uploadErrorMessage($upload->getError()));
		}
		if ($upload->getSize() > self::MAX_UPLOAD_SIZE) {
			throw new InvalidArgumentException('Soubor je příliš velký. Maximální velikost fotografie je 8 MB.');
		}
		if (!function_exists('finfo_open')) {
			throw new RuntimeException('Na serveru není zapnuté rozšíření PHP Fileinfo potřebné pro kontrolu typu obrázku.');
		}
		if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
			throw new RuntimeException('Na serveru není zapnuté rozšíření PHP GD potřebné pro zpracování obrázků.');
		}
		if (!$upload->isImage()) {
			throw new InvalidArgumentException('Nahrajte platný obrázek JPG, PNG nebo WebP.');
		}

		$temporaryFile = $upload->getTemporaryFile();
		$information = @getimagesize($temporaryFile);
		$mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($temporaryFile);
		if (
			$information === false
			|| !is_string($mimeType)
			|| !in_array($mimeType, self::ACCEPTED_MIME_TYPES, true)
			|| $information[0] <= 0
			|| $information[1] <= 0
			|| $information[0] * $information[1] > self::MAX_PIXELS
		) {
			throw new InvalidArgumentException('Soubor není podporovaný obrázek nebo má příliš velké rozměry.');
		}

		$bytes = file_get_contents($temporaryFile);
		if ($bytes === false) {
			throw new RuntimeException('Nahraný obrázek nelze přečíst.');
		}

		$source = @imagecreatefromstring($bytes);
		if ($source === false) {
			throw new InvalidArgumentException('Nahraný soubor nelze zpracovat jako obrázek.');
		}

		$directory = APP_ROOT . '/www/assets/uploads';
		if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
			imagedestroy($source);
			throw new RuntimeException('Adresář pro obrázky nelze vytvořit.');
		}

		$slotName = preg_replace('/[^a-z0-9-]/', '', strtolower($slot));
		if ($slotName === '') {
			imagedestroy($source);
			throw new InvalidArgumentException('Neplatné označení obrázku.');
		}

		$filename = $slotName . '-' . bin2hex(random_bytes(12));
		$sourceWidth = imagesx($source);
		$actualWidths = array_values(array_unique(array_map(
			static fn(int $width): int => min($width, $sourceWidth),
			self::WIDTHS,
		)));
		$writtenFiles = [];

		try {
			foreach ($actualWidths as $width) {
				$suffix = $width === max($actualWidths) ? '' : '--w' . $width;
				$path = $directory . '/' . $filename . $suffix . '.jpg';
				$this->saveJpegVariant($source, $path, $width);
				$writtenFiles[] = $path;
			}
		} catch (Throwable $error) {
			foreach ($writtenFiles as $path) {
				if (is_file($path) && !unlink($path)) {
					throw new RuntimeException('Částečně uložený obrázek nelze odstranit.', 0, $error);
				}
			}
			throw $error;
		} finally {
			imagedestroy($source);
		}

		return 'assets/uploads/' . $filename . '.jpg';
	}

	private function uploadErrorMessage(int $error): string
	{
		return match ($error) {
			UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Soubor je větší než limit nastavený na serveru. Aktuální limit PHP je nižší než 8 MB.',
			UPLOAD_ERR_PARTIAL => 'Nahrávání fotografie bylo přerušeno. Zkuste to znovu.',
			UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'Server nemůže dočasně uložit nahraný soubor.',
			UPLOAD_ERR_EXTENSION => 'Nahrávání fotografie zastavilo rozšíření PHP na serveru.',
			default => 'Nahrání fotografie se nepodařilo. Zkuste to znovu.',
		};
	}

	public function ensureResponsiveVariants(string $relativePath): void
	{
		if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
			throw new RuntimeException('Pro zpracování obrázků musí být v PHP zapnuté rozšíření GD.');
		}

		$relativePath = ltrim($relativePath, '/');
		if (!str_starts_with($relativePath, 'assets/images/') || str_contains($relativePath, '..')) {
			throw new InvalidArgumentException('Neplatná cesta ke zdrojové fotografii.');
		}

		$sourcePath = APP_ROOT . '/www/' . $relativePath;
		$information = is_file($sourcePath) ? @getimagesize($sourcePath) : false;
		$mimeType = $information === false ? false : (new \finfo(FILEINFO_MIME_TYPE))->file($sourcePath);
		if (
			$information === false
			|| !is_string($mimeType)
			|| !in_array($mimeType, self::ACCEPTED_MIME_TYPES, true)
			|| $information[0] <= 0
			|| $information[1] <= 0
			|| $information[0] * $information[1] > self::MAX_PIXELS
		) {
			throw new InvalidArgumentException('Zdrojová fotografie není podporovaná nebo má příliš velké rozměry.');
		}

		$bytes = file_get_contents($sourcePath);
		$source = $bytes === false ? false : @imagecreatefromstring($bytes);
		if ($source === false) {
			throw new RuntimeException('Zdrojovou fotografii nelze načíst.');
		}

		$directory = dirname($sourcePath);
		$filename = pathinfo($sourcePath, PATHINFO_FILENAME);
		$sourceWidth = imagesx($source);
		$writtenFiles = [];
		try {
			foreach ([480, 900] as $width) {
				if ($sourceWidth <= $width) {
					continue;
				}
				$path = $directory . '/' . $filename . '--w' . $width . '.jpg';
				if (is_file($path)) {
					continue;
				}
				$this->saveJpegVariant($source, $path, $width);
				$writtenFiles[] = $path;
			}
		} catch (Throwable $error) {
			foreach ($writtenFiles as $path) {
				if (is_file($path) && !unlink($path)) {
					throw new RuntimeException('Částečně uloženou fotografii nelze odstranit.', 0, $error);
				}
			}
			throw $error;
		} finally {
			imagedestroy($source);
		}
	}

	/** @return array{width: int, height: int} */
	public function dimensions(string $relativePath): array
	{
		$relativePath = ltrim($relativePath, '/');
		if (!str_starts_with($relativePath, 'assets/') || str_contains($relativePath, '..')) {
			throw new InvalidArgumentException('Neplatná cesta ke zdrojové fotografii.');
		}

		$information = @getimagesize(APP_ROOT . '/www/' . $relativePath);
		if ($information === false || $information[0] < 1 || $information[1] < 1) {
			throw new InvalidArgumentException('Uloženou fotografii nelze načíst.');
		}

		return ['width' => $information[0], 'height' => $information[1]];
	}

	public function delete(string $relativePath): void
	{
		$relativePath = ltrim($relativePath, '/');
		if (!str_starts_with($relativePath, 'assets/uploads/') || str_contains($relativePath, '..')) {
			throw new InvalidArgumentException('Lze odstranit pouze nahrané fotografie.');
		}

		$filename = pathinfo($relativePath, PATHINFO_FILENAME);
		if (!is_string($filename) || !preg_match('/^[a-z0-9-]+$/', $filename)) {
			throw new InvalidArgumentException('Neplatná cesta k nahrané fotografii.');
		}

		$directory = APP_ROOT . '/www/assets/uploads';
		foreach ([$filename . '.jpg', $filename . '--w480.jpg', $filename . '--w900.jpg'] as $variant) {
			$path = $directory . '/' . $variant;
			if (is_file($path) && !unlink($path)) {
				throw new RuntimeException('Nahranou fotografii nelze odstranit.');
			}
		}
	}

	public function sourceSet(string $relativePath): string
	{
		$relativePath = ltrim($relativePath, '/');
		if ($relativePath === '' || !str_starts_with($relativePath, 'assets/') || str_contains($relativePath, '..')) {
			return '';
		}

		$absolutePath = APP_ROOT . '/www/' . $relativePath;
		$directory = dirname($absolutePath);
		$filename = pathinfo($absolutePath, PATHINFO_FILENAME);
		$candidates = [
			$directory . '/' . $filename . '--w480.jpg',
			$directory . '/' . $filename . '--w900.jpg',
			$absolutePath,
		];
		$sources = [];
		foreach ($candidates as $candidate) {
			$size = is_file($candidate) ? @getimagesize($candidate) : false;
			if ($size !== false && $size[0] > 0) {
				$webPath = str_replace(APP_ROOT . '/www/', '', $candidate);
				$sources[$size[0]] = '/' . str_replace('\\', '/', $webPath) . ' ' . $size[0] . 'w';
			}
		}

		ksort($sources, SORT_NUMERIC);
		return implode(', ', $sources);
	}

	private function saveJpegVariant(\GdImage $source, string $path, int $width): void
	{
		$sourceWidth = imagesx($source);
		$sourceHeight = imagesy($source);
		$height = (int) round($sourceHeight * ($width / $sourceWidth));
		$image = imagecreatetruecolor($width, $height);
		if ($image === false) {
			throw new RuntimeException('Pro obrázek nelze alokovat paměť.');
		}

		try {
			$white = imagecolorallocate($image, 255, 255, 255);
			imagefill($image, 0, 0, $white);
			if (!imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, $sourceWidth, $sourceHeight)) {
				throw new RuntimeException('Obrázek nelze zmenšit.');
			}
			if (!imagejpeg($image, $path, 82)) {
				throw new RuntimeException('Optimalizovaný obrázek nelze uložit.');
			}
		} catch (Throwable $error) {
			if (is_file($path) && !unlink($path)) {
				throw new RuntimeException('Neúplný soubor obrázku nelze odstranit.', 0, $error);
			}
			throw $error;
		} finally {
			imagedestroy($image);
		}
	}
}
