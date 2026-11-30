<?php
declare(strict_types=1);

namespace App\Security;

use App\Model\DatabaseConnectionFactory;
use PDO;

final class AdminAuthenticator
{
	private string $dummyHash;

	public function __construct(private readonly DatabaseConnectionFactory $connections)
	{
		$this->dummyHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
	}

	/** @return array{id: int, username: string}|null */
	public function authenticate(string $username, string $password): ?array
	{
		$connection = $this->connections->getConnection();
		if ($connection === null) {
			password_verify($password, $this->dummyHash);
			return null;
		}

		$statement = $connection->prepare('SELECT id, username, password_hash FROM admin_users WHERE username = :username LIMIT 1');
		$statement->execute(['username' => $username]);
		$user = $statement->fetch(PDO::FETCH_ASSOC);
		$hash = is_array($user) ? (string) $user['password_hash'] : $this->dummyHash;
		if (!password_verify($password, $hash) || !is_array($user)) {
			return null;
		}

		return ['id' => (int) $user['id'], 'username' => (string) $user['username']];
	}
}
