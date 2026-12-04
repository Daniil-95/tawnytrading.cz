<?php
declare(strict_types=1);

namespace App\Model;

use PDO;
use RuntimeException;

final class ReferenceRepository
{
	public function __construct(private readonly DatabaseConnectionFactory $connections)
	{
	}

	/** @return list<array{id: int|null, title: string, sort_order: int}> */
	public function all(): array
	{
		$connection = $this->connections->getConnection();
		if ($connection === null) {
			return $this->loadInitialList();
		}

		$statement = $connection->query('SELECT id, title, sort_order FROM `references` ORDER BY sort_order, id');
		return $statement->fetchAll();
	}

	public function countAll(): int
	{
		$connection = $this->connections->getConnection();
		if ($connection === null) {
			return count($this->loadInitialList());
		}

		return (int) $connection->query('SELECT COUNT(*) FROM `references`')->fetchColumn();
	}

	/** @return list<array{id: int|null, title: string, sort_order: int}> */
	public function page(int $page, int $perPage): array
	{
		if ($page < 1 || $perPage < 1) {
			throw new \InvalidArgumentException('Číslo stránky a počet položek musí být kladné.');
		}

		$connection = $this->connections->getConnection();
		if ($connection === null) {
			return array_slice($this->loadInitialList(), ($page - 1) * $perPage, $perPage);
		}

		$statement = $connection->prepare(
			'SELECT id, title, sort_order FROM `references` ORDER BY sort_order, id LIMIT :limit OFFSET :offset',
		);
		$statement->bindValue('limit', $perPage, PDO::PARAM_INT);
		$statement->bindValue('offset', ($page - 1) * $perPage, PDO::PARAM_INT);
		$statement->execute();
		return $statement->fetchAll();
	}

	/** @return array{id: int, title: string, sort_order: int}|null */
	public function find(int $id): ?array
	{
		$statement = $this->connection()->prepare('SELECT id, title, sort_order FROM `references` WHERE id = :id');
		$statement->execute(['id' => $id]);
		$reference = $statement->fetch();
		return is_array($reference) ? $reference : null;
	}

	public function add(string $title): void
	{
		$connection = $this->connection();
		$nextPosition = (int) $connection->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM `references`')->fetchColumn();
		$statement = $connection->prepare('INSERT INTO `references` (title, sort_order) VALUES (:title, :sort_order)');
		$statement->execute(['title' => $title, 'sort_order' => $nextPosition]);
	}

	public function update(int $id, string $title): void
	{
		$statement = $this->connection()->prepare('UPDATE `references` SET title = :title, updated_at = CURRENT_TIMESTAMP WHERE id = :id');
		$statement->execute(['title' => $title, 'id' => $id]);
	}

	public function delete(int $id): void
	{
		$statement = $this->connection()->prepare('DELETE FROM `references` WHERE id = :id');
		$statement->execute(['id' => $id]);
	}

	public function move(int $id, int $direction): void
	{
		$connection = $this->connection();
		$references = $this->all();
		$currentIndex = null;
		foreach ($references as $index => $reference) {
			if ((int) $reference['id'] === $id) {
				$currentIndex = $index;
				break;
			}
		}

		if ($currentIndex === null) {
			return;
		}

		$targetIndex = $currentIndex + $direction;
		if (!isset($references[$targetIndex])) {
			return;
		}

		[$references[$currentIndex], $references[$targetIndex]] = [$references[$targetIndex], $references[$currentIndex]];
		$update = $connection->prepare('UPDATE `references` SET sort_order = :sort_order WHERE id = :id');
		$connection->beginTransaction();
		try {
			foreach ($references as $index => $reference) {
				$update->execute(['sort_order' => $index + 1, 'id' => (int) $reference['id']]);
			}
			$connection->commit();
		} catch (\Throwable $error) {
			$connection->rollBack();
			throw $error;
		}
	}

	public function seedDefaults(): void
	{
		$connection = $this->connection();
		$connection->beginTransaction();
		try {
			if ((int) $connection->query('SELECT COUNT(*) FROM `references`')->fetchColumn() === 0) {
				$json = file_get_contents(dirname(__DIR__, 2) . '/data/references.json');
				if ($json === false) {
					throw new RuntimeException('Výchozí reference nelze přečíst.');
				}
				$titles = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
				if (!is_array($titles)) {
					throw new RuntimeException('Výchozí reference mají neplatný formát.');
				}

				$statement = $connection->prepare('INSERT INTO `references` (title, sort_order) VALUES (:title, :sort_order)');
				foreach (array_values($titles) as $index => $title) {
					if (!is_string($title) || trim($title) === '') {
						throw new RuntimeException('Výchozí reference obsahují neplatný název.');
					}
					$statement->execute(['title' => trim($title), 'sort_order' => $index + 1]);
				}
			}
			$connection->commit();
		} catch (\Throwable $error) {
			$connection->rollBack();
			throw $error;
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

	/** @return list<array{id: int, title: string, sort_order: int}> */
	private function loadInitialList(): array
	{
		$json = file_get_contents(dirname(__DIR__, 2) . '/data/references.json');
		if ($json === false) {
			return [];
		}

		$titles = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
		$references = [];
		foreach ($titles as $index => $title) {
			$references[] = ['id' => $index + 1, 'title' => $title, 'sort_order' => $index + 1];
		}
		return $references;
	}
}
