<?php
declare(strict_types=1);

namespace App\Security;

use RuntimeException;

final class LoginRateLimiter
{
	private const MAX_ATTEMPTS = 15;
	private const WINDOW_SECONDS = 900;

	public function isBlocked(string $remoteAddress): bool
	{
		return $this->withState($remoteAddress, static function (array &$state, int $now): bool {
			self::resetExpired($state, $now);
			return $state['attempts'] >= self::MAX_ATTEMPTS;
		});
	}

	public function recordFailure(string $remoteAddress): bool
	{
		return $this->withState($remoteAddress, static function (array &$state, int $now): bool {
			self::resetExpired($state, $now);
			$state['attempts']++;
			$state['started_at'] ??= $now;
			return $state['attempts'] >= self::MAX_ATTEMPTS;
		});
	}

	public function clear(string $remoteAddress): void
	{
		$this->withState($remoteAddress, static function (array &$state, int $now): void {
			$state = ['attempts' => 0, 'started_at' => $now];
		});
	}

	private function withState(string $remoteAddress, callable $callback): mixed
	{
		$directory = APP_ROOT . '/temp/login-rate-limits';
		if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
			throw new RuntimeException('Adresář pro ochranu přihlášení nelze vytvořit.');
		}
		$this->cleanupOldStateFiles($directory);

		$key = $this->getHashKey($directory);
		$filePath = $directory . '/' . hash_hmac('sha256', $remoteAddress, $key) . '.json';
		$file = fopen($filePath, 'c+b');
		if ($file === false) {
			throw new RuntimeException('Stav ochrany přihlášení nelze otevřít.');
		}

		try {
			if (!flock($file, LOCK_EX)) {
				throw new RuntimeException('Stav ochrany přihlášení nelze uzamknout.');
			}

			rewind($file);
			$json = stream_get_contents($file);
			if ($json === false) {
				throw new RuntimeException('Stav ochrany přihlášení nelze přečíst.');
			}
			$state = $json === '' ? ['attempts' => 0, 'started_at' => null] : json_decode($json, true, 512, JSON_THROW_ON_ERROR);
			if (
				!is_array($state)
				|| !isset($state['attempts'])
				|| !is_int($state['attempts'])
				|| !array_key_exists('started_at', $state)
				|| ($state['started_at'] !== null && !is_int($state['started_at']))
			) {
				throw new RuntimeException('Stav ochrany přihlášení má neplatný formát.');
			}

			$result = $callback($state, time());
			$encoded = json_encode($state, JSON_THROW_ON_ERROR);
			if (!ftruncate($file, 0) || rewind($file) === false || fwrite($file, $encoded) !== strlen($encoded) || !fflush($file)) {
				throw new RuntimeException('Stav ochrany přihlášení nelze uložit.');
			}
			return $result;
		} finally {
			flock($file, LOCK_UN);
			fclose($file);
		}
	}

	private function getHashKey(string $directory): string
	{
		$path = $directory . '/.key';
		$file = fopen($path, 'c+b');
		if ($file === false) {
			throw new RuntimeException('Klíč ochrany přihlášení nelze otevřít.');
		}

		try {
			if (!flock($file, LOCK_EX)) {
				throw new RuntimeException('Klíč ochrany přihlášení nelze uzamknout.');
			}
			rewind($file);
			$key = stream_get_contents($file);
			if ($key === false) {
				throw new RuntimeException('Klíč ochrany přihlášení nelze přečíst.');
			}
			if ($key === '') {
				$key = random_bytes(32);
				if (!ftruncate($file, 0) || rewind($file) === false || fwrite($file, $key) !== strlen($key) || !fflush($file)) {
					throw new RuntimeException('Klíč ochrany přihlášení nelze uložit.');
				}
				if (!chmod($path, 0600)) {
					throw new RuntimeException('Oprávnění klíče ochrany přihlášení nelze nastavit.');
				}
			}
			if (strlen($key) !== 32) {
				throw new RuntimeException('Klíč ochrany přihlášení má neplatnou délku.');
			}
			return $key;
		} finally {
			flock($file, LOCK_UN);
			fclose($file);
		}
	}

	private function cleanupOldStateFiles(string $directory): void
	{
		if (random_int(1, 25) !== 1) {
			return;
		}

		$files = glob($directory . '/*.json');
		if ($files === false) {
			throw new RuntimeException('Záznamy ochrany přihlášení nelze zkontrolovat.');
		}

		$cutoff = time() - self::WINDOW_SECONDS * 2;
		foreach ($files as $path) {
			if (!preg_match('/^[a-f0-9]{64}\.json$/', basename($path))) {
				continue;
			}
			$modifiedAt = filemtime($path);
			if ($modifiedAt !== false && $modifiedAt < $cutoff && !unlink($path)) {
				throw new RuntimeException('Zastaralý záznam ochrany přihlášení nelze odstranit.');
			}
		}
	}

	private static function resetExpired(array &$state, int $now): void
	{
		if ($state['started_at'] === null || $now - $state['started_at'] >= self::WINDOW_SECONDS) {
			$state = ['attempts' => 0, 'started_at' => $now];
		}
	}
}
