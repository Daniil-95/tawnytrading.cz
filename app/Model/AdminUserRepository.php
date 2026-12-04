<?php
declare(strict_types=1);

namespace App\Model;

use PDO;
use InvalidArgumentException;
use RuntimeException;

final class AdminUserRepository
{
	public function __construct(private readonly DatabaseConnectionFactory $connections)
	{
	}

	/** @return list<array{id: int, username: string, created_at: string}> */
	public function all(): array
	{
		$users = $this->connection()
			->query('SELECT id, username, created_at FROM admin_users ORDER BY username')
			->fetchAll();
		return array_map(static fn(array $user): array => [
			'id' => (int) $user['id'],
			'username' => (string) $user['username'],
			'created_at' => (string) $user['created_at'],
		], $users);
	}

	public function create(string $username, string $password): void
	{
		$this->validatePassword($password);
		$statement = $this->connection()->prepare(
			'INSERT INTO admin_users (username, password_hash) VALUES (:username, :password_hash)',
		);
		$statement->execute([
			'username' => $username,
			'password_hash' => password_hash($password, PASSWORD_DEFAULT),
		]);
	}

	public function createFirst(string $username, string $password): bool
	{
		$connection = $this->connection();
		$lockName = 'tawnytrading_admin_initial_setup';
		$lock = $connection->prepare('SELECT GET_LOCK(:lock_name, 5)');
		$lock->execute(['lock_name' => $lockName]);
		if ((int) $lock->fetchColumn() !== 1) {
			return false;
		}

		try {
			if ((int) $connection->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() !== 0) {
				return false;
			}
			$this->create($username, $password);
			return true;
		} finally {
			$release = $connection->prepare('SELECT RELEASE_LOCK(:lock_name)');
			$release->execute(['lock_name' => $lockName]);
			$release->fetchColumn();
		}
	}

	public function updatePassword(int $id, string $password): void
	{
		$this->validatePassword($password);
		$statement = $this->connection()->prepare(
			'UPDATE admin_users SET password_hash = :password_hash WHERE id = :id',
		);
		$statement->execute([
			'password_hash' => password_hash($password, PASSWORD_DEFAULT),
			'id' => $id,
		]);
		if ($statement->rowCount() === 0) {
			throw new RuntimeException('Administrátorský účet nebyl nalezen.');
		}
	}

	public function delete(int $id): void
	{
		$connection = $this->connection();
		$connection->beginTransaction();
		try {
			$users = $connection->query('SELECT id FROM admin_users FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
			if (count($users) <= 1) {
				throw new RuntimeException('Nelze odstranit poslední účet administrátora.');
			}
			$statement = $connection->prepare('DELETE FROM admin_users WHERE id = :id');
			$statement->execute(['id' => $id]);
			if ($statement->rowCount() === 0) {
				throw new RuntimeException('Administrátorský účet nebyl nalezen.');
			}
			$connection->commit();
		} catch (\Throwable $error) {
			$connection->rollBack();
			throw $error;
		}
	}

	public function count(): int
	{
		return (int) $this->connection()->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
	}

	private function connection(): PDO
	{
		$connection = $this->connections->getConnection();
		if ($connection === null) {
			throw new RuntimeException('Databáze není nakonfigurována.');
		}
		return $connection;
	}

	private function validatePassword(string $password): void
	{
		if (strlen($password) < 12 || strlen($password) > 72) {
			throw new InvalidArgumentException('Heslo musí mít 12 až 72 bajtů.');
		}
	}
}
