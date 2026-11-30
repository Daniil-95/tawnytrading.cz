# TAWNY TRADING s.r.o. — web a správa referencí

Web je připravený jako samostatná Nette aplikace vedle původního statického webu. Původní soubory v kořeni projektu zůstávají beze změny. Nový veřejný web je v `www/`; soubory aplikace, konfigurace, databáze a závislosti jsou mimo veřejný adresář.

## Struktura

- `app/` — Nette presentery, databázový model a přihlášení administrace.
- `app/templates/` — Latte šablony veřejné stránky, GDPR a administrace.
- `config/` — společná konfigurace a příklad soukromé databázové konfigurace.
- `data/references.json` — původní seznam 190 referencí z dokumentu klienta pro zobrazení před nastavením DB.
- `data/legal.php` — text GDPR podle dokumentu klienta.
- `database/schema.sql` a `database/seed.sql` — databázová struktura a úplný počáteční seznam referencí.
- `bin/create-admin.php` — lokální CLI nástroj pro vygenerování SQL s hashovaným heslem; po založení účtu ho z FTP odstraňte.
- `source-assets/originals/` — původní klientské fotografie (není součást veřejných souborů ani FTP nasazení).
- `src/scss/` — zdrojové SCSS rozdělené podle částí webu.
- `www/` — veřejný document root: Nette front controller, CSS, JavaScript, fotografie, favicon, `robots.txt` a sitemap.
- `vendor/` — Composer závislosti; při FTP nasazení musí být přítomný celý adresář.
- `temp/` — cache Nette; PHP ji musí mít možnost zapisovat.

Kořenový `index.html` a původní adresáře zůstávají zachované pro bezpečný vývoj vedle stávající verze.

## Závislosti a lokální vývoj

- PHP 8.1+; aplikace používá pouze syntaxi kompatibilní s PHP 8.1 a je určena pro PHP 8.2 na hostingu.
- Nette Application 3.2, Nette Bootstrap 3.2 a Latte 3.0.
- Composer pro instalaci závislostí.
- SCSS se kompiluje lokálně pomocí `scssphp/scssphp`; server žádný SCSS kompilátor ani Node.js nepotřebuje.
- Pro databázi je nutné PDO s ovladačem `pdo_mysql`, dále `mbstring` a `json`.

Aktuální vývojový počítač hlásí PHP 8.1.29 a Composer 2.7.9. Lokální `pdo_mysql` není dostupné. WEDOS zatím nebyl připojen, proto jeho verze PHP ani rozšíření nejsou ověřené. Před nasazením ověřte v administraci WEDOS PHP 8.2 a rozšíření `PDO`, `pdo_mysql`, `mbstring` a `json`.

```sh
composer install
composer assets:css
php -S 127.0.0.1:8000 -t www
```

Prohlížeč otevře lokální Nette aplikaci na `http://127.0.0.1:8000/`. Bez `config/local.neon` se veřejná stránka vykreslí z přesného počátečního seznamu referencí; administrace vyžaduje databázi.

## Databáze

1. V administraci WEDOS vytvořte MariaDB databázi a uživatele.
2. V phpMyAdmin vyberte databázi a importujte nejdříve `database/schema.sql`, potom `database/seed.sql`.
3. Zkopírujte `config/local.neon.example` na `config/local.neon` a vyplňte host, název databáze, uživatele a heslo z WEDOS. Tento soubor uchovávejte vedle `app/`, nikdy v `www/`.
4. Ověřte, že připojení používá `charset=utf8mb4`.

Databáze obsahuje `admin_users` a `references`; reference mají jedno textové pole, pozici, čas vytvoření a úpravy. Seed obsahuje všech 190 položek ze zdrojového dokumentu v původním pořadí včetně opakování.

## První administrátorský účet

Na důvěryhodném počítači spusťte `php bin/create-admin.php`. Zadejte uživatelské jméno a heslo alespoň 12 znaků. Nástroj vytiskne SQL s výsledkem `password_hash()`; heslo do zdrojových souborů ani SQL nevkládá. Tento příkaz vložte do phpMyAdmin. Nástroj může při zadávání hesla zobrazovat vstup v terminálu; spusťte ho v soukromí. Po vložení účtu soubor `bin/create-admin.php` z FTP nasazení odstraňte.

Přihlášení: `/admin/prihlaseni/`. Správa: `/admin/reference/`. Veřejný web nemá registraci uživatelů. Změny referencí se ukládají do databáze a při dalším načtení se objeví na titulní stránce.

## WEDOS FTP nasazení

1. Nejdříve ověřte PHP 8.2 a požadovaná rozšíření v administraci WEDOS; databázové přihlašovací údaje zatím v projektu nejsou.
2. Na lokálním počítači spusťte `composer install`, potom `composer assets:css` a nakonec `composer install --no-dev --classmap-authoritative`. Poslední příkaz připraví produkční `vendor/` bez vývojového SCSS kompilátoru; CSS už je zkompilované. Celý výsledný adresář `vendor/` musí být součástí FTP uploadu, i když Composer ani Node.js na serveru nejsou.
3. Připravte `config/local.neon` s reálnými přihlašovacími údaji. Uploadujte `app/`, `config/`, `data/`, `vendor/`, `www/` a `temp/` do domovského adresáře účtu. Neposílejte `source-assets/`, `bin/create-admin.php` ani soukromý obsah klientských konverzací.
4. Ve WEDOS nastavte webový kořen na adresář `www/`. Aplikační soubory a databázové údaje tak zůstanou mimo veřejný document root. Pokud aktuální tarif toto rozložení neumožní, nejdříve ověřte s podporou WEDOS možnost změny webového kořene; nepřesouvejte `config/` ani `vendor/` do veřejného prostoru bez odpovídající ochrany.
5. Nastavte adresář `temp/` jako zapisovatelný pro PHP. Nepovolujte výpis adresářů.
6. Před výměnou produkčního webu ponechte současné soubory na hostingu nedotčené. Novou verzi nejprve nasaďte na testovací subdoménu nebo adresář; původní web nahraďte až po schválení klientem.
7. Po nahrání ověřte titulní stránku, GDPR, přihlášení, odhlášení, přidání, změnu, smazání a přesun reference, HTTPS, log PHP a mobilní zobrazení. Ujistěte se, že `config/local.neon` ani `bin/create-admin.php` nejsou veřejně dostupné.

## Obsah a potvrzení před zveřejněním

Kontaktní údaje, adresa kanceláře, GDPR text a reference vycházejí z dodaného dokumentu. Popisy služeb zachovávají klientem uvedený rozsah. Nebyly doplněny neověřené statistiky ani tvrzení o akreditaci. Před zveřejněním si klient musí potvrdit oprávnění používat dodané fotografie na webu.

## Funkční a bezpečnostní kontroly

Po dokončení implementace byly ověřeny PHP syntaxe, sestavení Latte šablon, směrování a základní HTTP odpovědi bez databáze. Plný běh CRUD, databázového připojení, PHP 8.2 a WEDOS FTP uploadu nelze potvrdit, dokud nebudou k dispozici databázové údaje, PHP 8.2 hosting a přístup k testovacímu prostředí. Nasazení produkčního webu nebylo provedeno.
