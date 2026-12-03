<?php
declare(strict_types=1);

namespace App\Model;

use InvalidArgumentException;
use PDO;
use RuntimeException;

final class SiteContentRepository
{
	private array $defaults;

	public function __construct(private readonly DatabaseConnectionFactory $connections)
	{
		$this->defaults = require dirname(__DIR__, 2) . '/data/site-content.php';
	}

	/** @return array<string, string> */
	public function all(): array
	{
		$connection = $this->connections->getConnection();
		if ($connection === null) {
			return $this->defaults;
		}

		$content = $this->defaults;
		foreach ($connection->query('SELECT content_key, value_text FROM site_content') as $row) {
			$content[(string) $row['content_key']] = (string) $row['value_text'];
		}

		return $content;
	}

	public function saveMany(array $values): void
	{
		$connection = $this->connection();
		$statement = $connection->prepare(
			'INSERT INTO site_content (content_key, value_text) VALUES (:content_key, :value_text)
			ON DUPLICATE KEY UPDATE value_text = VALUES(value_text), updated_at = CURRENT_TIMESTAMP',
		);

		$connection->beginTransaction();
		try {
			foreach ($values as $key => $value) {
				if (!is_string($key) || !array_key_exists($key, $this->defaults) || !is_string($value)) {
					throw new InvalidArgumentException('Neplatná položka obsahu webu.');
				}
				$statement->execute(['content_key' => $key, 'value_text' => $value]);
			}
			$connection->commit();
		} catch (\Throwable $error) {
			$connection->rollBack();
			throw $error;
		}
	}

	public function seedDefaults(): void
	{
		$statement = $this->connection()->prepare(
			'INSERT IGNORE INTO site_content (content_key, value_text) VALUES (:content_key, :value_text)',
		);
		foreach ($this->defaults as $key => $value) {
			$statement->execute(['content_key' => $key, 'value_text' => $value]);
		}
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
