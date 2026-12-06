<?php
declare(strict_types=1);

namespace App\Model;

use PDO;
use RuntimeException;

final class NavigationRepository
{
	private const ALLOWED_TARGETS = ['#sluzby', '#o-spolecnosti', '#reference', '#fotogalerie', '#kontakt'];

	public function __construct(private readonly DatabaseConnectionFactory $connections)
	{
	}

	/** @return list<array{id: int, label: string, target: string, sort_order: int, is_visible: int}> */
	public function all(bool $visibleOnly = false): array
	{
		$connection = $this->connections->getConnection();
		if ($connection === null) {
			$items = require dirname(__DIR__, 2) . '/data/navigation.php';
			return $visibleOnly
				? array_values(array_filter($items, static fn(array $item): bool => $item['is_visible'] === 1))
				: $items;
		}

		$this->ensureDefaultItems($connection);
		$sql = 'SELECT id, label, target, sort_order, is_visible FROM navigation_items';
		if ($visibleOnly) {
			$sql .= ' WHERE is_visible = 1';
		}
		$sql .= ' ORDER BY sort_order, id';
		return $connection->query($sql)->fetchAll();
	}

	/** @return array{id: int, label: string, target: string, sort_order: int, is_visible: int}|null */
	public function find(int $id): ?array
	{
		$statement = $this->connection()->prepare(
			'SELECT id, label, target, sort_order, is_visible FROM navigation_items WHERE id = :id',
		);
		$statement->execute(['id' => $id]);
		$item = $statement->fetch();
		return is_array($item) ? $item : null;
	}

	public function save(int $id, string $label, string $target, int $sortOrder, bool $visible): void
	{
		if (!in_array($target, self::ALLOWED_TARGETS, true)) {
			throw new RuntimeException('Cíl navigace není povolen.');
		}

		$payload = [
			'label' => $label,
			'target' => $target,
			'sort_order' => $sortOrder,
			'is_visible' => $visible ? 1 : 0,
		];
		$payload['id'] = $id;
		$statement = $this->connection()->prepare(
			'UPDATE navigation_items SET label = :label, target = :target, sort_order = :sort_order,
			is_visible = :is_visible, updated_at = CURRENT_TIMESTAMP WHERE id = :id',
		);
		$statement->execute($payload);
	}

	public function seedDefaults(): void
	{
		$connection = $this->connection();
		$connection->beginTransaction();
		try {
			if ((int) $connection->query('SELECT COUNT(*) FROM navigation_items')->fetchColumn() === 0) {
				$statement = $connection->prepare(
					'INSERT INTO navigation_items (label, target, sort_order, is_visible)
					VALUES (:label, :target, :sort_order, :is_visible)',
				);
				foreach (require dirname(__DIR__, 2) . '/data/navigation.php' as $item) {
					$statement->execute([
						'label' => $item['label'],
						'target' => $item['target'],
						'sort_order' => $item['sort_order'],
						'is_visible' => $item['is_visible'],
					]);
				}
			}
			$connection->commit();
		} catch (\Throwable $error) {
			$connection->rollBack();
			throw $error;
		}
	}

	private function ensureDefaultItems(PDO $connection): void
	{
		$existingTargets = $connection->query('SELECT target FROM navigation_items')->fetchAll(PDO::FETCH_COLUMN);
		$existingTargets = array_map('strval', $existingTargets);
		$statement = $connection->prepare(
			'INSERT INTO navigation_items (label, target, sort_order, is_visible)
			VALUES (:label, :target, :sort_order, :is_visible)',
		);

		foreach (require dirname(__DIR__, 2) . '/data/navigation.php' as $item) {
			if (in_array($item['target'], $existingTargets, true)) {
				continue;
			}
			$statement->execute([
				'label' => $item['label'],
				'target' => $item['target'],
				'sort_order' => $item['sort_order'],
				'is_visible' => $item['is_visible'],
			]);
			$existingTargets[] = $item['target'];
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
