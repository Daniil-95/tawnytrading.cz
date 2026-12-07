# Деплой на WEDOS Webhosting

Инструкция рассчитана на обычный WEDOS Webhosting, где публичный каталог основного домена — `/www`. Если `tawnytrading.cz` настроен как алиас с каталогом `/www/domains/tawnytrading.cz`, сначала проверьте его mapping: проект ожидает, что `www/` — публичный каталог, а приватные файлы находятся в родительском FTP-каталоге.

## 1. Настройте PHP и Composer

В панели WEDOS откройте **Hostingové služby → Webhosting → tawnytrading.cz → Konfigurace PHP**. Выберите PHP 8.1 или новее и проверьте наличие `pdo_mysql`, `gd`, `fileinfo`, `dom` и `mbstring`. В production выключите `display_errors` и включите `log_errors`.

В локальном окружении из корня репозитория выполните `php --ini` и включите требуемые расширения в указанном там `php.ini`. В частности, проверьте строки `extension=fileinfo`, `extension=gd` и `extension=pdo_mysql`. Перезапустите терминал, затем выполните:

```powershell
composer install
composer assets:css
composer install --no-dev --optimize-autoloader
composer check-platform-reqs --no-dev
```

Не используйте `--ignore-platform-reqs`: эти расширения нужны сайту на сервере.

## 2. Создайте и заполните базу

Создайте MariaDB в панели WEDOS. Через phpMyAdmin импортируйте `database/schema.sql`, затем `database/seed.sql`. Для импорта используйте административную учётную запись базы; для подключения PHP задайте учётную запись `web`. Адрес БД, полное имя базы, логин и пароль возьмите из панели/письма WEDOS. Внешнее подключение к БД с компьютера заблокировано хостингом.

Создайте локально `app/config/production.neon` на основе `app/config/production.neon.example` и укажите параметры:

```neon
parameters:
	adminSetupKey: 'случайный ключ не короче 32 символов'
	database:
		dsn: "mysql:host=АДРЕС_БД;dbname=ИМЯ_БД;charset=utf8mb4"
		user: "ПОЛЬЗОВАТЕЛЬ_WEB"
		password: "ПАРОЛЬ_БД"
```

Не добавляйте `production.neon` в Git и не загружайте `local.neon`. Если на сервере присутствует только `production.neon`, приложение автоматически выберет production-режим и отключит показ PHP-ошибок посетителям.

## 3. Загрузите файлы по FTP

В FileZilla откройте локально корень `C:\\wamp64\\www\\tawnytrading.cz` и удалённый FTP-корень `/` — не `/tmp`. Оставьте существующие системные `session/` и `tmp/`.

Структура на FTP должна выглядеть так:

```text
/
├── app/                 # вместе с config/production.neon
├── data/
├── vendor/
├── bootstrap.php
├── session/             # системная папка WEDOS, оставить
├── tmp/                 # системная папка WEDOS, оставить
└── www/                 # сюда поместить СОДЕРЖИМОЕ репозиторной папки www/
    ├── index.php
    ├── .htaccess
    └── assets/
```

Не создавайте `www/www`. Не загружайте `.git/`, `local.neon`, локальные кэши `temp/`, `src/`, `source-assets/` и корневой `.htaccess` проекта. SQL-файлы используйте через phpMyAdmin, они сайту на FTP не нужны. Сохраните копию исходного WEDOS `.htaccess` перед заменой; в `www/.htaccess` проекта уже учтена маршрутизация WEDOS и убрана директива `Options -Indexes`, которая на этом хостинге может вызвать 500.

У каталога `www/assets/uploads/` должны быть права записи для PHP. Не выставляйте права `777`; при ошибке используйте инструмент WEDOS «Oprava práv souborů».

## 4. Включите HTTPS и создайте администратора

В панели откройте **Webhosting → HTTPS → Rychlé nastavení** и дождитесь выдачи сертификата Let’s Encrypt. После появления сертификата добавьте в `.htaccess` публичного каталога сразу после `RewriteEngine On`:

```apache
RewriteCond %{HTTPS} off
RewriteRule (.*) https://%{SERVER_NAME}/$1 [R=301,L]
```

Не включайте это перенаправление до активации сертификата.

Откройте `https://tawnytrading.cz/admin/prvni-pristup/`, создайте первый аккаунт администратора с ключом `adminSetupKey`, затем удалите значение ключа из `production.neon` и повторно загрузите конфигурацию. Резервную копию `.htaccess` можно восстановить из панели, если после правок появится 500.

Проверьте главную страницу, `/ochrana-osobnich-udaju/`, `/admin/prihlaseni/`, вход в админку и тестовую загрузку фотографии.
