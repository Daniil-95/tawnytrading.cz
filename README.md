# TAWNY TRADING s.r.o.

Webová prezentace a redakční systém pro správu referencí společnosti TAWNY TRADING s.r.o.

## Technologie

- PHP 8.1+, Nette 3.2 a Latte 3
- MariaDB/MySQL přes PDO
- HTML, SCSS (`scssphp`) a JavaScript bez frameworku
- Composer, PSR-4 autoloading `App\` → `app/`

## Funkce

- Responzivní prezentace služeb, společnosti, referencí a kontaktů
- Administrace s přihlášením pro správu a řazení referencí; veřejná registrace není dostupná
- CSRF ochrana, hashovaná hesla, omezení neúspěšných přihlášení a zabezpečené session cookies
- Veřejná stránka může zobrazit počáteční seznam referencí i bez databázového připojení

## Struktura

- `app/FrontModule/` — veřejné presentery a šablony
- `app/AdminModule/` — administrační presentery a šablony
- `app/Common/` — sdílený presenter, layout a směrování
- `app/Model/`, `app/Security/` — databázový model a autentizace
- `app/config/` — společná konfigurace a vzor lokální konfigurace
- `data/`, `database/` — texty webu, schéma a počáteční data
- `src/scss/`, `www/assets/` — zdrojové styly a veřejné assety
- `bootstrap.php`, `www/` — inicializace aplikace a veřejný vstupní bod
- `bin/create-admin.php` — lokální nástroj pro přípravu prvního administrátorského účtu

## Lokální spuštění

Vyžaduje PHP s rozšířeními `pdo_mysql`, `mbstring` a `json`, Composer a MariaDB/MySQL pro administraci.

```powershell
composer install
Copy-Item app\config\local.neon.example app\config\local.neon
composer assets:css
php -S 127.0.0.1:8000 -t www
```

Vyplňte připojení k databázi v `app/config/local.neon`. Importujte `database/schema.sql` a poté `database/seed.sql`. První účet vytvořte na důvěryhodném počítači pomocí `php bin/create-admin.php`; veřejné vytvoření účtu není možné. Přihlášení je na `/admin/prihlaseni/`.

## Nasazení

Nastavte kořen webu (document root) výhradně na `www/`. Soukromý soubor `app/config/local.neon`, skutečné databázové soubory a lokální původní fotografie do Git ani veřejného webového adresáře nepřidávejte. Vzorová konfigurace je určena pouze pro lokální kopírování; před nasazením nastavte skutečné údaje mimo verzování.

## Autor

Daniil Andrushko
