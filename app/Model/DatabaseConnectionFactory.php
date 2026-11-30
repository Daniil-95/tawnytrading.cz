<?php
declare(strict_types=1);

namespace App\Model;

use PDO;

final class DatabaseConnectionFactory
{
	private ?PDO $connection = null;
	private bool $initialized = false;

	public function __construct(
		private readonly string $dsn,
		private readonly string $username,
		private readonly string $password,
	) {
	}

	public function getConnection(): ?PDO
	{
		if ($this->dsn === '') {
			return null;
		}

		if (!$this->initialized) {
			$this->connection = new PDO($this->dsn, $this->username, $this->password, [
				PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
				PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
				PDO::ATTR_EMULATE_PREPARES => false,
			]);
			$this->initialized = true;
		}

		return $this->connection;
	}
}
