<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
	fwrite(STDERR, "Tento nástroj lze spustit pouze z příkazové řádky.\n");
	exit(1);
}

fwrite(STDOUT, "Vytvoření počátečního administrátora\n");
fwrite(STDOUT, "Uživatelské jméno: ");
$username = trim((string) fgets(STDIN));
if ($username === '' || strlen($username) > 100 || preg_match('/[\r\n\x00]/', $username) === 1) {
	fwrite(STDERR, "Zadejte uživatelské jméno o délce 1 až 100 znaků.\n");
	exit(1);
}

fwrite(STDOUT, "Heslo (zadání se zobrazí v terminálu): ");
$password = rtrim((string) fgets(STDIN), "\r\n");
if (strlen($password) < 12 || strlen($password) > 1024) {
	fwrite(STDERR, "Heslo musí mít alespoň 12 znaků.\n");
	exit(1);
}

$usernameSql = str_replace("'", "''", $username);
$hashSql = str_replace("'", "''", password_hash($password, PASSWORD_DEFAULT));
fwrite(STDOUT, "\nVložte následující SQL do phpMyAdmin. Heslo se do něj neukládá v čitelné podobě:\n\n");
fwrite(STDOUT, "INSERT INTO admin_users (username, password_hash) VALUES ('{$usernameSql}', '{$hashSql}');\n");
fwrite(STDOUT, "\nPo vytvoření účtu soubor create-admin.php z FTP nasazení odstraňte.\n");
