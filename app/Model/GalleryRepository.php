<?php
declare(strict_types=1);

namespace App\Model;

use JsonException;

final class GalleryRepository
{
	public const CONTENT_KEY = 'home.gallery';

	/**
	 * @param array<string, string> $content
	 * @return list<array{id: string, path: string, width: int, height: int, alt: string}>
	 */
	public function all(array $content): array
	{
		$raw = $content[self::CONTENT_KEY] ?? '';
		if (!is_string($raw) || trim($raw) === '') {
			return [];
		}

		try {
			$decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
		} catch (JsonException) {
			return [];
		}

		if (!is_array($decoded)) {
			return [];
		}

		$items = [];
		foreach ($decoded as $item) {
			if (!is_array($item)) {
				continue;
			}
			// Older versions stored the four fixed homepage photos in this list.
			// They are not carousel photos and must remain separate from the gallery.
			if (isset($item['slot'])) {
				continue;
			}

			$id = $item['id'] ?? null;
			$path = $item['path'] ?? null;
			$width = $item['width'] ?? null;
			$height = $item['height'] ?? null;
			$alt = $item['alt'] ?? null;
			if (
				!is_string($id)
				|| $id === ''
				|| !is_string($path)
				|| !str_starts_with($path, 'assets/')
				|| str_contains($path, '..')
				|| !is_int($width)
				|| $width < 1
				|| !is_int($height)
				|| $height < 1
				|| !is_string($alt)
			) {
				continue;
			}

			$items[] = [
				'id' => $id,
				'path' => $path,
				'width' => $width,
				'height' => $height,
				'alt' => $alt,
			];
		}

		return $items;
	}

	/**
	 * @param list<array{id: string, path: string, width: int, height: int, alt: string}> $items
	 */
	public function encode(array $items): string
	{
		return json_encode(array_values($items), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
	}
}
