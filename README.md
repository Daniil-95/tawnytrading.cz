# TAWNY TRADING s.r.o.

Webová prezentace a redakční systém společnosti TAWNY TRADING s.r.o.

## Technologie

- PHP 8.1+, Nette 3.2 a Latte 3
- MariaDB/MySQL přes PDO
- HTML, SCSS (`scssphp`) a JavaScript bez frameworku
- Composer a PSR-4 autoloading `App\` → `app/`

PHP 8.1 je minimální kompatibilní verze, nikoli doporučení pro nasazení. Používejte podporovanou verzi PHP s aktuálními bezpečnostními opravami.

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

1. Doplňte připojení k databázi v lokálním souboru `app/config/local.neon`.
2. Importujte `database/schema.sql` do prázdné databáze.
3. Spusťte `php bin\initialize-site.php`, který vloží výchozí texty, navigaci, sekce GDPR a reference a připraví menší varianty výchozích fotografií. Již upravené záznamy nepřepisuje.
4. V důvěryhodném terminálu nastavte dočasné proměnné prostředí `TAWNY_ADMIN_USERNAME` a `TAWNY_ADMIN_PASSWORD` (12 až 72 bajtů) a spusťte `php bin\create-first-admin.php`. Poté proměnné prostředí odstraňte. Nikdy nedávejte heslo do Git, URL ani webového formuláře pro veřejné vytvoření účtu.
5. Přihlaste se na `/admin/prihlaseni/`. Další administrátory lze vytvořit po přihlášení v sekci Administrátoři.

## Nasazení

Nastavte kořen webu (document root) výhradně na `www/`. Lokální konfiguraci, přístupové údaje a databázové zálohy uchovávejte mimo Git. Před nasazením nastavte databázi a PHP runtime s aktuálními bezpečnostními opravami. Aktualizaci verze PHP ověřte proti požadavkům hostingu.

## Autor

Daniil Andrushko
