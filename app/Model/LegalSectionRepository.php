<?php
declare(strict_types=1);

namespace App\Model;

use PDO;
use RuntimeException;

final class LegalSectionRepository
{
	public function __construct(private readonly DatabaseConnectionFactory $connections)
	{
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

	private function connection(): PDO
	{
		$connection = $this->connections->getConnection();
		if ($connection === null) {
			throw new RuntimeException('Databáze není nakonfigurována.');
		}
		return $connection;
	}
}
