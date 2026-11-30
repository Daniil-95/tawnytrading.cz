# Databáze

Databáze používá MariaDB/MySQL a `utf8mb4`. V phpMyAdmin vyberte novou databázi a importujte soubory v tomto pořadí:

1. `schema.sql` — vytvoří `admin_users` a `references`.
2. `seed.sql` — vloží všech 190 referencí podle `Údaje o firmě.docx` v původním pořadí. Opakované názvy jsou záměrné.

Poté nastavte soukromý soubor `config/local.neon` podle `config/local.neon.example`. V produkci nesmí zůstat vzorové údaje `YOUR_DATABASE_*`.

První administrátorský účet připravte lokálně pomocí `php bin/create-admin.php`; vygenerovaný INSERT vložte v phpMyAdmin. Heslo se ukládá výhradně jako výsledek `password_hash()`.
