# tawnytrading.cz

Webová prezentace společnosti **TAWNY TRADING s.r.o.** s vlastním administračním systémem postaveným na frameworku Nette.

## O projektu

Projekt tvoří veřejný web a administrace pro správu jeho obsahu. Web představuje služby společnosti, reference a kontaktní informace. Administrace umožňuje upravovat obsah bez zásahu do zdrojového kódu.

## Hlavní funkce

- Správa textů, navigace, referencí a fotografií
- Správa kontaktů, GDPR obsahu a SEO metadat
- Responzivní zobrazení pro počítače, tablety a telefony
- Přihlášení do administrace s ochranou uživatelských účtů

## Použité technologie

### Backend

- PHP 8.1+
- Nette Framework 3.2
- Latte 3
- MariaDB/MySQL přes PDO

### Frontend a nástroje

- HTML5, SCSS a JavaScript
- Composer a `scssphp`
- TinyMCE pro editaci obsahu GDPR

## Požadavky

- PHP 8.1+ s rozšířeními `pdo_mysql`, `dom`, `mbstring`, `fileinfo` a `gd`
- MariaDB/MySQL
- Composer
- Apache s `mod_rewrite` nebo lokální PHP server

## Instalace a spuštění

```powershell
composer install
Copy-Item app\config\local.neon.example app\config\local.neon
composer assets:css
```

Do `app/config/local.neon` doplňte údaje databáze. V prázdné databázi naimportujte `database/schema.sql` a jednou `database/seed.sql`, poté spusťte:

```powershell
php bin\initialize-site.php
.\bin\create-first-admin-local.ps1
php -S 127.0.0.1:8000 -t www
```

Web poběží na `http://127.0.0.1:8000`; přihlášení do administrace je na `/admin/prihlaseni/`.

## Konfigurace a nasazení

Lokální konfigurace `app/config/local.neon` a produkční konfigurace `app/config/production.neon` obsahují přihlašovací údaje a nepatří do Gitu. Příklady jsou v `app/config/*.neon.example`. Veřejný kořen webu je `www/`; produkční závislosti a soubory lze nasadit přes FTP.

Před nasazením nastavte `APP_ENV=production` (nebo zkopírujte příklad na `app/config/production.neon`) a spusťte:

```powershell
composer validate --no-check-publish
composer assets:css
Get-ChildItem -Recurse -File -Include *.php | ForEach-Object { php -l $_.FullName }
```

Postup pro WEDOS Webhosting včetně FTP struktury, databáze a PHP rozšíření je v [DEPLOY-WEDOS.md](DEPLOY-WEDOS.md).

## Struktura projektu

- `app/` — veřejná část, administrace, databázový model a konfigurace
- `data/` — výchozí textový obsah webu
- `database/` — SQL schéma a počáteční data
- `www/` — veřejný vstupní bod, styly, skripty a obrázky

## Autor

Daniil Andrushko
