# TAWNY TRADING s.r.o.

Webová prezentace a redakční systém společnosti TAWNY TRADING s.r.o.

## Technologie

- PHP 8.1+, Nette 3.2 a Latte 3
- MariaDB/MySQL přes PDO
- HTML, SCSS (`scssphp`) a JavaScript bez frameworku
- Composer a PSR-4 autoloading `App\` → `app/`

PHP 8.1 je minimální kompatibilní verze, nikoli doporučení pro nasazení. Používejte podporovanou verzi PHP s aktuálními bezpečnostními opravami.

HTML sanitizace obsahu GDPR vyžaduje PHP rozšíření `dom` (Composer jeho dostupnost ověří při instalaci). Editor GDPR načítá TinyMCE 6.8.3, jeho runtime skripty a český překlad z jsDelivr s ověřením Subresource Integrity (SRI); pro jeho používání je nutný přístup administrátora k této CDN.

## Funkce

- Responzivní veřejná část, navigace, služby, reference a kontakty
- Administrace s plnými právy pro všechny založené administrátory; veřejná registrace není dostupná
- Úprava textů, navigace, referencí, kontaktů, GDPR, metadat a fotografií
- Nahrávání obrázků s kontrolou typu, velikosti a rozměrů a generováním optimalizovaných variant
- CSRF ochrana, hashovaná hesla, omezení pokusů o přihlášení a zabezpečené session cookies
- `robots.txt`, sitemap a vlastní stránka 404
- Google Analytics není zapnutý; zachováno oznámení o nezbytných technických cookies

## Struktura

- `app/FrontModule/` — veřejné presentery a šablony
- `app/AdminModule/` — administrační presentery a šablony
- `app/Common/` — společný presenter, layout a směrování
- `app/Model/`, `app/Security/` — databázový model a autentizace
- `app/config/` — společná konfigurace a příklad lokální konfigurace
- `bin/` — inicializace obsahu a bezpečné vytvoření prvního administrátora
- `data/`, `database/` — výchozí obsah a databázové schéma
- `src/scss/`, `www/assets/` — zdrojové styly a veřejné assety
- `bootstrap.php`, `www/` — inicializace aplikace a veřejný vstupní bod

## Lokální spuštění

Vyžaduje PHP s rozšířeními `pdo_mysql`, `mbstring`, `fileinfo`, `gd` a `json`, Composer a MariaDB/MySQL.

```powershell
composer install
Copy-Item app\config\local.neon.example app\config\local.neon
composer assets:css
php -S 127.0.0.1:8000 -t www
```

1. Doplňte připojení k databázi v lokálním souboru `app/config/local.neon`. Tento soubor je ignorován Gitem; do repozitáře patří pouze vzor `local.neon.example`. Pro WAMP použijte adresu `127.0.0.1`, která se vyhne pomalému překladu názvu `localhost` v některých místních konfiguracích.
2. Do prázdné databáze importujte `database/schema.sql`, poté jednou `database/seed.sql`. Seed obsahuje pouze 190 referencí; opakovaný import vytvoří jejich duplicity.
3. Spusťte `php bin\initialize-site.php`. Tento příkaz doplní výchozí texty, navigaci, sekce GDPR a připraví varianty fotografií. Nepřepisuje uložené texty; navigaci a GDPR vloží, pokud jsou jejich tabulky prázdné. Již vložené reference nepřidává znovu.
4. Pro lokální WAMP spusťte v PowerShellu `.\bin\create-first-admin-local.ps1`; heslo zadáte skrytě a skript sám vybere PHP s `pdo_mysql`. Na hostingu bez přístupu k příkazové řádce použijte jednorázovou webovou stránku popsanou níže.
5. Přihlaste se na `/admin/prihlaseni/`. Další administrátory lze vytvořit po přihlášení v sekci Administrátoři.

### Změny schématu databáze

`database/schema.sql` je výchozí schéma pro novou databázi, nikoli aktualizace existující databáze. Každou budoucí změnu schématu uložte jako nový, časově označený SQL soubor do `database/migrations/` (například `20261204_1200_add_example_column.sql`); již použitou migraci neupravujte. Migrace aplikujte v pořadí podle názvu, po záloze, jednou na každou databázi přes Adminer. Do Git se ukládají soubory migrací, ne exporty databáze. Aktuální projekt migrace nespouští automaticky ani nevede jejich historii v databázi — po aplikování si poznamenejte název migrace pro dané prostředí. Změny výchozích textů a navigace patří do `data/` a inicializují se příkazem `bin/initialize-site.php`, ne opakovaným importem `seed.sql`.

### Produkční prostředí

Na produkčním serveru zkopírujte `app/config/production.neon.example` do `app/config/production.neon` a vložte přístupové údaje databáze hostingu. Nastavte proměnnou prostředí `APP_ENV=production` pro PHP/webový proces. Produkční soubor je ignorován Gitem stejně jako lokální konfigurace; do repozitáře se nasazují pouze vzorové soubory. Pokud chybí konfigurace vybraného prostředí nebo má `APP_ENV` neplatnou hodnotu, aplikace skončí s chybou místo použití výchozích přihlašovacích údajů.

Pro vytvoření prvního administrátora bez přístupu k příkazové řádce nastavte v `production.neon` hodnotu `adminSetupKey` na vlastní náhodný tajný řetězec o délce 32 až 256 bajtů. Použijte správce hesel pro jeho vytvoření a stránku otevřete pouze přes HTTPS: `https://VAŠE-DOMÉNA/admin/prvni-pristup/`. Zadejte tento kód, zvolte uživatelské jméno a heslo (12 až 72 bajtů). Stránka vrátí 404, jakmile bude vytvořen jakýkoli administrátorský účet nebo nebude nastaven platný kód. Po úspěchu odstraňte `adminSetupKey` z produkční konfigurace. Nikdy nezveřejňujte kód ani přihlašovací údaje a nenechávejte inicializační kód nastavený déle, než je nutné.

### Databáze ve WAMPu

1. Spusťte Wampserver a v jeho nabídce otevřete phpMyAdmin (obvykle také `http://localhost/phpmyadmin/`).
2. Vytvořte prázdnou databázi, vyberte ji a na kartě **Import** naimportujte `database/schema.sql`. Databáze se nekompiluje: schéma vytvoří tabulky a MariaDB/MySQL uchovává jejich data ve svém datovém adresáři. Jeho skutečné umístění zjistíte v položce `datadir` v `my.ini` právě aktivní verze MariaDB/MySQL; databáze není soubor v tomto projektu.
3. Zkopírujte `app/config/local.neon.example` do `app/config/local.neon` a vyplňte název databáze, databázového uživatele a jeho heslo. Tyto údaje nejsou přihlašovací údaje administrátora webu.
4. Prohlížení a úpravy tabulek provádějte v phpMyAdmin po výběru databáze. Před změnami vytvořte export/zálohu. Výchozí texty a další obsah aplikace vloží `php bin\initialize-site.php`.

Počet administrátorských účtů zjistíte v phpMyAdmin spuštěním:

```sql
SELECT COUNT(*) AS administrator_count FROM admin_users;
```

Výchozí přihlašovací jméno ani heslo aplikace nemá; hesla se ukládají pouze jako hash a nelze je zobrazit. Počet účtů i jejich správu najdete také v administraci v sekci **Administrátoři**. Pokud účet ještě neexistuje, vytvořte první pomocí `bin\create-first-admin.php` podle postupu výše. Pokud účet již existuje a nemáte k němu přístup, požádejte současného správce o vytvoření účtu nebo změnu hesla; nespouštějte inicializaci znovu kvůli resetu hesla.

## Nasazení

Nastavte kořen webu (document root) výhradně na `www/`. Lokální konfiguraci, přístupové údaje a databázové zálohy uchovávejte mimo Git. Před nasazením nastavte databázi a PHP runtime s aktuálními bezpečnostními opravami. Aktualizaci verze PHP ověřte proti požadavkům hostingu.

Veřejné CSS a JavaScript mají verzi odvozenou od času změny souboru a mohou se proto bezpečně dlouhodobě cachovat. Apache komprimuje textové odpovědi a cachuje obrázky, pokud hosting povoluje moduly `mod_deflate`, `mod_expires` a `mod_headers`; HTML zůstává dynamické, aby se změny obsahu projevily ihned.

## Autor

Daniil Andrushko
