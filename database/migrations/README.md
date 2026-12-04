# Databázové migrace

Každou změnu schématu přidejte jako nový SQL soubor ve formátu `YYYYMMDD_HHMM_popis.sql`. Soubory po aplikování neupravujte; další změny patří do nové migrace.

Před aplikováním zálohujte databázi, spusťte migraci přes Adminer nejprve na lokální databázi a poté ji aplikujte jednou na každé další prostředí. Zachovejte pořadí podle názvu souboru a evidujte si, které migrace byly na daném prostředí spuštěny. Automatický runner ani tabulka historie v databázi zatím nejsou nastaveny.

`database/schema.sql` zůstává výchozím schématem pro novou databázi. Výchozí obsah webu udržujte v `data/` a doplňujte přes `php bin/initialize-site.php`; `database/seed.sql` obsahuje pouze výchozí reference a spouští se jen jednou při vytvoření databáze.
