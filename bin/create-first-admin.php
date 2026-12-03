<?php
declare(strict_types=1);

use App\Model\AdminUserRepository;

if (PHP_SAPI !== 'cli') {
	fwrite(STDERR, "Tento nástroj lze spustit pouze z příkazové řádky.\n");
	exit(1);
}

$username = getenv('TAWNY_ADMIN_USERNAME');
$password = getenv('TAWNY_ADMIN_PASSWORD');
if (!is_string($username) || !is_string($password) || $username === '' || strlen($password) < 12 || strlen($password) > 72) {
	fwrite(STDERR, "Nastavte TAWNY_ADMIN_USERNAME a TAWNY_ADMIN_PASSWORD; heslo musí mít 12 až 72 bajtů.\n");
	exit(1);
}
if (!preg_match('/^[\pL\pN._@-]{3,100}$/u', $username)) {
	fwrite(STDERR, "Uživatelské jméno musí obsahovat 3 až 100 písmen, číslic nebo znaků . _ @ -.\n");
	exit(1);
}

$container = require dirname(__DIR__) . '/bootstrap.php';
$users = $container->getByType(AdminUserRepository::class);
if ($users->count() > 0) {
	fwrite(STDERR, "První účet již existuje. Další účet vytvořte po přihlášení v administraci.\n");
	exit(1);
}

$users->create($username, $password);
fwrite(STDOUT, "První administrátorský účet byl vytvořen.\n");
