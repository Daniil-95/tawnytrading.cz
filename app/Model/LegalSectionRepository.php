<?php
declare(strict_types=1);

namespace App\Model;

use PDO;
use RuntimeException;

final class LegalSectionRepository
{
	private const RICH_TEXT_ELEMENTS = [
		'section' => true, 'div' => true, 'p' => true, 'br' => true,
		'strong' => true, 'b' => true, 'em' => true, 'i' => true, 'u' => true,
		's' => true, 'strike' => true, 'del' => true, 'ins' => true,
		'sub' => true, 'sup' => true, 'h2' => true, 'h3' => true, 'h4' => true,
		'h5' => true, 'h6' => true, 'ul' => true, 'ol' => true, 'li' => true,
		'blockquote' => true, 'pre' => true, 'code' => true, 'a' => true, 'img' => true,
		'table' => true, 'caption' => true, 'thead' => true, 'tbody' => true,
		'tfoot' => true, 'tr' => true, 'th' => true, 'td' => true, 'colgroup' => true,
		'col' => true, 'hr' => true, 'iframe' => true,
	];

	private const RICH_TEXT_ATTRIBUTES = [
		'a' => ['href', 'target', 'rel', 'title'],
		'img' => ['src', 'alt', 'width', 'height', 'loading'],
		'iframe' => ['src', 'title', 'width', 'height', 'frameborder', 'allowfullscreen'],
		'table' => ['border', 'cellpadding', 'cellspacing', 'width', 'align'],
		'th' => ['colspan', 'rowspan', 'scope', 'width', 'height', 'align'],
		'td' => ['colspan', 'rowspan', 'width', 'height', 'align'],
		'col' => ['span', 'width'],
		'ol' => ['start', 'type', 'reversed'],
		'ul' => ['type'],
	];

	private const DROP_CONTENT_ELEMENTS = ['script', 'style', 'svg', 'math', 'template', 'noscript'];

	public function __construct(private readonly DatabaseConnectionFactory $connections)
	{
	}

	public function legacyContentHtml(): string
	{
		$html = '';
		foreach ($this->all() as $section) {
			$html .= '<section>';
			if ($section['heading'] !== null) {
				$html .= '<h2>' . $this->escapeHtml($section['heading']) . '</h2>';
			}
			foreach ($section['paragraphs'] as $paragraph) {
				$html .= '<p>' . $this->escapeHtml($paragraph) . '</p>';
			}
			if ($section['list'] !== []) {
				$html .= '<ul>';
				foreach ($section['list'] as $item) {
					$html .= '<li>' . $this->escapeHtml($item) . '</li>';
				}
				$html .= '</ul>';
			}
			$html .= '</section>';
		}
		return $html;
	}

	public function sanitizeRichContent(string $html): string
	{
		if (!class_exists(\DOMDocument::class)) {
			throw new RuntimeException('Pro bezpečné zpracování obsahu GDPR musí být zapnuté rozšíření PHP DOM.');
		}

		$document = new \DOMDocument('1.0', 'UTF-8');
		$previousErrorMode = libxml_use_internal_errors(true);
		try {
			$markup = '<!doctype html><html><head><meta charset="UTF-8"></head><body>'
				. '<div id="rich-content">' . $html . '</div></body></html>';
			if (!$document->loadHTML($markup, LIBXML_NONET | LIBXML_HTML_NODEFDTD)) {
				throw new RuntimeException('Obsah GDPR nelze bezpečně zpracovat.');
			}
			$root = $document->getElementById('rich-content');
			if (!$root instanceof \DOMElement) {
				throw new RuntimeException('Obsah GDPR nelze bezpečně zpracovat.');
			}

			$this->sanitizeChildren($root);
			$sanitized = '';
			foreach ($root->childNodes as $child) {
				$serialized = $document->saveHTML($child);
				if ($serialized === false) {
					throw new RuntimeException('Obsah GDPR nelze bezpečně zpracovat.');
				}
				$sanitized .= $serialized;
			}
			return trim($sanitized);
		} finally {
			libxml_clear_errors();
			libxml_use_internal_errors($previousErrorMode);
		}
	}

	private function sanitizeChildren(\DOMNode $parent): void
	{
		for ($node = $parent->firstChild; $node !== null;) {
			$next = $node->nextSibling;
			if ($node instanceof \DOMComment || $node instanceof \DOMProcessingInstruction) {
				$parent->removeChild($node);
			} elseif ($node instanceof \DOMElement) {
				$tag = strtolower($node->tagName);
				if ($tag === 'iframe' && !$this->isSafeMediaUrl($node->getAttribute('src'))) {
					$parent->removeChild($node);
				} elseif (
					$tag === 'img'
					&& !$this->isSafeUrl($node->getAttribute('src'), ['http', 'https'], true, false)
				) {
					$alt = $node->getAttribute('alt');
					if ($alt === '') {
						$parent->removeChild($node);
					} else {
						$parent->replaceChild($node->ownerDocument->createTextNode($alt), $node);
					}
				} elseif (!isset(self::RICH_TEXT_ELEMENTS[$tag])) {
					if (in_array($tag, self::DROP_CONTENT_ELEMENTS, true)) {
						$parent->removeChild($node);
					} else {
						$this->sanitizeChildren($node);
						while ($node->firstChild !== null) {
							$parent->insertBefore($node->firstChild, $node);
						}
						$parent->removeChild($node);
					}
				} else {
					$this->sanitizeAttributes($node);
					$this->sanitizeChildren($node);
				}
			}
			$node = $next;
		}
	}

	private function sanitizeAttributes(\DOMElement $element): void
	{
		$tag = strtolower($element->tagName);
		$allowed = self::RICH_TEXT_ATTRIBUTES[$tag] ?? [];
		$attributes = [];
		foreach ($element->attributes as $attribute) {
			$attributes[] = strtolower($attribute->name);
		}

		foreach ($attributes as $name) {
			$value = $element->getAttribute($name);
			if ($name === 'style') {
				$value = $this->safeTextAlignment($tag, $value);
			} elseif (!in_array($name, $allowed, true)) {
				$value = null;
			} else {
				$value = $this->safeAttributeValue($tag, $name, $value);
			}

			if ($value === null) {
				$element->removeAttribute($name);
			} else {
				$element->setAttribute($name, $value);
			}
		}

		if ($tag === 'a' && $element->getAttribute('target') === '_blank') {
			$element->setAttribute('rel', 'noopener noreferrer');
		}
	}

	private function safeAttributeValue(string $tag, string $name, string $value): ?string
	{
		if ($name === 'href') {
			return $this->isSafeUrl($value, ['http', 'https', 'mailto', 'tel'], true, true) ? $value : null;
		}
		if ($name === 'src') {
			return $this->isSafeUrl($value, ['http', 'https'], true, false) ? $value : null;
		}
		if ($name === 'target') {
			return in_array($value, ['_blank', '_self'], true) ? $value : null;
		}
		if ($name === 'rel') {
			$tokens = preg_split('/\s+/', strtolower(trim($value)), -1, PREG_SPLIT_NO_EMPTY);
			$safeTokens = array_intersect($tokens ?: [], ['noopener', 'noreferrer', 'nofollow', 'ugc', 'sponsored']);
			$rel = implode(' ', array_unique($safeTokens));
			return $rel === '' ? null : $rel;
		}
		if (in_array($name, ['title', 'alt'], true)) {
			return mb_substr($value, 0, 500, 'UTF-8');
		}
		if (in_array($name, ['width', 'height'], true)) {
			return preg_match('/^\d{1,4}(?:px|%)?$/', trim($value)) === 1 ? trim($value) : null;
		}
		if (in_array($name, ['border', 'cellpadding', 'cellspacing', 'colspan', 'rowspan', 'start', 'span'], true)) {
			return preg_match('/^\d{1,3}$/', trim($value)) === 1 ? trim($value) : null;
		}
		if ($name === 'frameborder') {
			return in_array($value, ['0', '1'], true) ? $value : null;
		}
		if ($name === 'allowfullscreen' || $name === 'reversed') {
			return '';
		}
		if ($name === 'loading') {
			return in_array($value, ['lazy', 'eager'], true) ? $value : null;
		}
		if ($name === 'align') {
			return in_array(strtolower($value), ['left', 'center', 'right', 'justify'], true) ? strtolower($value) : null;
		}
		if ($name === 'scope') {
			return in_array(strtolower($value), ['row', 'col', 'rowgroup', 'colgroup'], true) ? strtolower($value) : null;
		}
		if ($name === 'type') {
			return in_array($value, ['1', 'a', 'A', 'i', 'I', 'disc', 'circle', 'square'], true) ? $value : null;
		}
		return null;
	}

	private function safeTextAlignment(string $tag, string $style): ?string
	{
		if (!in_array($tag, ['div', 'p', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote'], true)) {
			return null;
		}
		if (preg_match('/^\s*text-align\s*:\s*(left|center|right|justify)\s*;?\s*$/i', $style, $matches) !== 1) {
			return null;
		}
		return 'text-align: ' . strtolower($matches[1]) . ';';
	}

	private function isSafeUrl(string $url, array $schemes, bool $allowRelative, bool $allowFragment): bool
	{
		$url = trim($url);
		if ($url === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $url) === 1) {
			return false;
		}
		if ($allowFragment && str_starts_with($url, '#')) {
			return true;
		}

		$scheme = parse_url($url, PHP_URL_SCHEME);
		if (is_string($scheme)) {
			return in_array(strtolower($scheme), $schemes, true);
		}
		return $allowRelative && !str_starts_with($url, '//');
	}

	private function isSafeMediaUrl(string $url): bool
	{
		if (!$this->isSafeUrl($url, ['https'], false, false)) {
			return false;
		}

		$host = strtolower((string) parse_url($url, PHP_URL_HOST));
		$path = (string) parse_url($url, PHP_URL_PATH);
		return (
			in_array($host, ['youtube.com', 'www.youtube.com', 'www.youtube-nocookie.com'], true)
			&& preg_match('#^/embed/[A-Za-z0-9_-]+/?$#', $path) === 1
		) || (
			$host === 'player.vimeo.com'
			&& preg_match('#^/video/\d+/?$#', $path) === 1
		);
	}

	/** @return list<array{id: int, heading: ?string, paragraphs: list<string>, list: list<string>, sort_order: int}> */
	public function all(): array
	{
		$connection = $this->connections->getConnection();
		if ($connection === null) {
			return $this->normalizeDefaults();
		}

		$sections = [];
		$statement = $connection->query(
			'SELECT id, heading, body_text, list_text, sort_order FROM legal_sections ORDER BY sort_order, id',
		);
		foreach ($statement as $row) {
			$sections[] = [
				'id' => (int) $row['id'],
				'heading' => $row['heading'] === null ? null : (string) $row['heading'],
				'paragraphs' => $this->splitLines((string) $row['body_text']),
				'list' => $this->splitLines((string) $row['list_text']),
				'sort_order' => (int) $row['sort_order'],
			];
		}
		return $sections;
	}

	public function find(int $id): ?array
	{
		foreach ($this->all() as $section) {
			if ($section['id'] === $id) {
				return $section;
			}
		}
		return null;
	}

	public function save(?int $id, ?string $heading, string $body, string $list, int $sortOrder): void
	{
		$payload = [
			'heading' => $heading === '' ? null : $heading,
			'body_text' => trim($body),
			'list_text' => trim($list),
			'sort_order' => $sortOrder,
		];
		if ($id === null) {
			$statement = $this->connection()->prepare(
				'INSERT INTO legal_sections (heading, body_text, list_text, sort_order)
				VALUES (:heading, :body_text, :list_text, :sort_order)',
			);
			$statement->execute($payload);
			return;
		}

		$payload['id'] = $id;
		$statement = $this->connection()->prepare(
			'UPDATE legal_sections SET heading = :heading, body_text = :body_text,
			list_text = :list_text, sort_order = :sort_order,
			updated_at = CURRENT_TIMESTAMP WHERE id = :id',
		);
		$statement->execute($payload);
	}

	public function delete(int $id): void
	{
		$statement = $this->connection()->prepare('DELETE FROM legal_sections WHERE id = :id');
		$statement->execute(['id' => $id]);
	}

	public function seedDefaults(): void
	{
		$connection = $this->connection();
		$connection->beginTransaction();
		try {
			if ((int) $connection->query('SELECT COUNT(*) FROM legal_sections')->fetchColumn() === 0) {
				$statement = $connection->prepare(
					'INSERT INTO legal_sections (heading, body_text, list_text, sort_order)
					VALUES (:heading, :body_text, :list_text, :sort_order)',
				);
				foreach ($this->normalizeDefaults() as $section) {
					$statement->execute([
						'heading' => $section['heading'],
						'body_text' => implode("\n", $section['paragraphs']),
						'list_text' => implode("\n", $section['list']),
						'sort_order' => $section['sort_order'],
					]);
				}
			}
			$connection->commit();
		} catch (\Throwable $error) {
			$connection->rollBack();
			throw $error;
		}
	}

	/** @return list<array{id: int, heading: ?string, paragraphs: list<string>, list: list<string>, sort_order: int}> */
	private function normalizeDefaults(): array
	{
		$sections = [];
		foreach (require dirname(__DIR__, 2) . '/data/legal.php' as $index => $section) {
			$sections[] = [
				'id' => $index + 1,
				'heading' => $section['heading'],
				'paragraphs' => $section['paragraphs'],
				'list' => $section['list'] ?? [],
				'sort_order' => ($index + 1) * 10,
			];
		}
		return $sections;
	}

	/** @return list<string> */
	private function splitLines(string $text): array
	{
		$lines = preg_split('/\R/u', $text, -1, PREG_SPLIT_NO_EMPTY);
		return $lines === false ? [] : array_values(array_map('trim', $lines));
	}

	private function escapeHtml(string $text): string
	{
		return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}

	private function connection(): PDO
	{
		$connection = $this->connections->getConnection();
		if ($connection === null) {
			throw new RuntimeException('Databáze není nakonfigurována.');
		}
		return $connection;
	}
}
